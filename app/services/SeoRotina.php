<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/Settings.php';
require_once __DIR__ . '/Cache.php';
require_once __DIR__ . '/Seo.php';
require_once __DIR__ . '/SeoGate.php';
require_once __DIR__ . '/IndexNow.php';
require_once __DIR__ . '/ImagemLocal.php';
require_once __DIR__ . '/BlogImagem.php';
require_once __DIR__ . '/ConteudoImport.php';
require_once __DIR__ . '/Colecoes.php';
require_once __DIR__ . '/TraducaoAuto.php';

/**
 * Rotina de SEO que roda sozinha, sem cron e sem clique.
 *
 * Pega carona numa visita: DEPOIS que a página já foi entregue ao visitante, a
 * cada 10 minutos no máximo, faz um pedaço pequeno do trabalho.
 *
 *   sempre      importa /conteudo (quando mudou), avisa o IndexNow das matérias
 *               que acabaram de entrar no ar, gera as imagens das matérias
 *               novas ou editadas, converte 8 fotos do catálogo e traz da XBZ os
 *               produtos das coleções que ainda não estão no site; traduz para o
 *               inglês um lote do que ainda falta (TraducaoAuto)
 *   semanal     preenche o pedido mínimo que falta, reavalia o portão, envia ao
 *               IndexNow o que mudou, tenta de novo as fotos com erro e monta
 *               a lista de alertas que aparece no topo do painel
 *
 * Também roda pela linha de comando: php scripts/seo_rotina.php
 */
final class SeoRotina
{
    private const INTERVALO     = 600;     // segundos entre execuções
    private const SEMANA        = 604800;
    private const FOTOS_POR_VEZ = 8;

    /** Chamada no fim do front controller. Custa uma leitura de Settings, que já está em memória. */
    public static function agendar(): void
    {
        if (PHP_SAPI === 'cli' || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return;
        }
        if (str_starts_with((string) ($_SERVER['REQUEST_URI'] ?? ''), '/settings-admin')) {
            return;
        }
        // sem estas funções o visitante ficaria esperando: nesse caso, só pelo botão ou CLI
        if (!function_exists('litespeed_finish_request') && !function_exists('fastcgi_finish_request')) {
            return;
        }
        $e = self::estado();
        if ((int) ($e['proxima'] ?? 0) > time()) {
            return;
        }
        register_shutdown_function(static function (): void {
            if (http_response_code() >= 500) {
                return; // servidor com problema não é hora de dar mais trabalho
            }
            ignore_user_abort(true);
            function_exists('litespeed_finish_request') ? litespeed_finish_request() : fastcgi_finish_request();
            self::executar();
        });
    }

    /** @return array<string,mixed> */
    public static function estado(): array
    {
        $e = Settings::get('seo_rotina', []);
        return is_array($e) ? $e : [];
    }

    /** O painel chama ao salvar matéria: a próxima visita ao site já dispara a rotina. */
    public static function antecipar(): void
    {
        $e = self::estado();
        $e['proxima'] = 0;
        Settings::set('seo_rotina', $e);
    }

    /** @return array<string,mixed> o estado gravado, ou ['ocupada' => true] se já houver uma execução em andamento */
    public static function executar(bool $forcarSemanal = false, int $fotos = self::FOTOS_POR_VEZ): array
    {
        $fp = @fopen(dirname(__DIR__, 2) . '/storage/cache/.seo-rotina.lock', 'c');
        if ($fp === false || !flock($fp, LOCK_EX | LOCK_NB)) {
            return ['ocupada' => true];
        }
        try {
            $e = self::estado();
            $e['proxima'] = time() + self::INTERVALO;
            Settings::set('seo_rotina', $e); // grava antes: se algo travar, não repete em toda visita
            @set_time_limit(90);
            $pdo = Database::connection();

            self::passo($e, 'conteudo', static function () use (&$e, $pdo): ?array {
                $ass = ConteudoImport::assinatura();
                if (($e['conteudo_assinatura'] ?? '') === $ass) {
                    return null;
                }
                $r = ConteudoImport::executar($pdo);
                // com erro de leitura, deixa a assinatura velha para tentar de novo
                if (!preg_grep('/JSON inválido/', $r['erros'])) {
                    $e['conteudo_assinatura'] = $ass;
                }
                return $r + ['em' => date('Y-m-d H:i:s')];
            });

            self::passo($e, 'blog', static function () use (&$e, $pdo): ?array {
                $desde = (string) ($e['blog_ate'] ?? date('Y-m-d H:i:s', time() - self::SEMANA));
                $ate   = date('Y-m-d H:i:s');
                $st = $pdo->prepare("SELECT slug FROM blog_posts WHERE status = 'publicado' AND publicado_em > :d AND publicado_em <= :a");
                $st->execute([':d' => $desde, ':a' => $ate]);
                $slugs = $st->fetchAll(PDO::FETCH_COLUMN);
                $e['blog_ate'] = $ate;
                if (!$slugs) {
                    return null;
                }
                $urls = array_map(static fn ($s) => Seo::canonical(Seo::urlPost((string) $s)), $slugs);
                $urls[] = Seo::canonical(Seo::urlBlog());
                return ['em' => $ate, 'publicadas' => $slugs, 'indexnow' => IndexNow::enviar($urls)];
            });

            self::passo($e, 'blog_imagens', static function () use (&$e, $pdo, $forcarSemanal): ?array {
                // só trabalha quando alguma matéria mudou, ficou coisa para trás ou passou uma semana (a XBZ pode ter trocado foto)
                $ass = (string) $pdo->query("SELECT CONCAT(COUNT(*), '|', COALESCE(MAX(updated_at), '')) FROM blog_posts WHERE status = 'publicado'")->fetchColumn();
                if (!$forcarSemanal && ($e['blog_imagens_assinatura'] ?? '') === $ass && (int) ($e['blog_imagens_em'] ?? 0) > time() - self::SEMANA) {
                    return null;
                }
                $r = BlogImagem::gerar($pdo, 25);
                if (!$r['faltam']) {
                    $e['blog_imagens_assinatura'] = $ass;
                    // com foto que não baixou, volta em 6 horas em vez de esperar a semana
                    $e['blog_imagens_em'] = $r['erros'] > 0 ? time() - self::SEMANA + BlogImagem::TENTAR_ERRO_APOS : time();
                }
                return $r + ['em' => date('Y-m-d H:i:s')];
            });

            if ($forcarSemanal || (int) ($e['semanal_em'] ?? 0) < time() - self::SEMANA) {
                self::passo($e, 'semanal', static function () use (&$e, $pdo): array {
                    $desde = (int) ($e['semanal_em'] ?? 0) ?: time() - self::SEMANA;
                    $r = [
                        'em'       => date('Y-m-d H:i:s'),
                        'minimos'  => self::preencherMinimos($pdo),
                        'fotos_de_novo' => ImagemLocal::tentarErrosDeNovo($pdo),
                        'portao'   => array_intersect_key(SeoGate::reavaliarCatalogo($pdo), ['avaliados' => 1, 'indexaveis' => 1]),
                        'indexnow' => IndexNow::enviarAlteracoes($pdo, date('Y-m-d H:i:s', $desde)),
                    ];
                    $e['semanal_em'] = time();
                    return $r;
                });
            }

            self::passo($e, 'midias', static function (): ?array {
                $n = Midia::conferir();
                return $n ? ['refeitas' => $n, 'em' => date('Y-m-d H:i:s')] : null;
            });

            self::passo($e, 'alertas', static fn (): array => self::alertas($pdo));

            self::passo($e, 'imagens', static function () use ($pdo, $fotos): ?array {
                if ($fotos < 1 || ImagemLocal::status($pdo)['pendentes'] === 0) {
                    return null;
                }
                // sem limpar o cache do site: a foto nova aparece quando o cache da página vencer (1h)
                return ImagemLocal::processar($pdo, $fotos, 20, false) + ['em' => date('Y-m-d H:i:s')];
            });

            // por último e com o estado já salvo: a lista da XBZ é grande e pode demorar
            Settings::set('seo_rotina', $e);
            self::passo($e, 'colecoes', static function (): ?array {
                $r = Colecoes::importar();
                return $r === null ? null : array_intersect_key($r, ['ok' => 1, 'em' => 1, 'novos' => 1, 'atualizados' => 1]);
            });

            // também no fim: conversa com um serviço de fora e pode levar dezenas de segundos
            Settings::set('seo_rotina', $e);
            $pdo = null; // o passo anterior pode ter trocado a conexão; esta já não serve
            self::passo($e, 'ingles', static fn (): ?array => TraducaoAuto::executar(Database::connection()));

            $e['ultima'] = date('Y-m-d H:i:s');
            Settings::set('seo_rotina', $e);
            return $e;
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    /** Um passo que falha não derruba os outros; o erro fica visível no painel. */
    private static function passo(array &$e, string $nome, callable $fn): void
    {
        try {
            $r = $fn();
            if ($r !== null) {
                $e[$nome] = $r;
            }
            unset($e['falhas'][$nome]);
        } catch (Throwable $t) {
            error_log("[SeoRotina] {$nome}: " . $t->getMessage());
            $e['falhas'][$nome] = date('d/m H:i') . ' ' . mb_substr($t->getMessage(), 0, 200);
        }
    }

    /** Coluna de mínimo vazia: preenche pela mesma faixa de preço que a página já mostra. */
    private static function preencherMinimos(PDO $pdo): int
    {
        $upd = $pdo->prepare('UPDATE produtos SET quantidade_minima = :q WHERE id = :id');
        $n = 0;
        foreach ($pdo->query('SELECT id, preco_base FROM produtos WHERE quantidade_minima IS NULL AND preco_base > 0 LIMIT 5000')->fetchAll() as $p) {
            $q = ProductMapper::quantidadeMinima($p['preco_base']);
            if ($q) {
                $upd->execute([':q' => $q, ':id' => $p['id']]);
                $n++;
            }
        }
        return $n;
    }

    /** O que precisa de gente. @return string[] */
    public static function alertas(PDO $pdo): array
    {
        $a = [];

        $sync = $pdo->query("SELECT MAX(iniciado_em) FROM sync_runs WHERE status = 'sucesso'")->fetchColumn();
        $dias = $sync ? (int) floor((time() - strtotime((string) $sync)) / 86400) : null;
        if ($dias === null || $dias > 10) {
            $a[] = 'Catálogo sem sincronizar com a XBZ ' . ($dias === null ? '(nenhuma sincronização registrada)' : "há {$dias} dias") . '. O cron semanal não está rodando.';
        }

        foreach ($pdo->query("SELECT slug, corpo FROM blog_posts WHERE status = 'publicado'")->fetchAll() as $b) {
            $fora = ConteudoImport::produtosForaDoAr($pdo, (string) $b['corpo']);
            if ($fora) {
                $a[] = "Matéria /blog/{$b['slug']} linka para produto fora do ar: " . implode(', ', $fora);
            }
        }

        $st = $pdo->prepare("SELECT MAX(publicado_em) FROM blog_posts WHERE status = 'publicado'");
        $st->execute();
        $ultima = $st->fetchColumn();
        if (!$ultima || strtotime((string) $ultima) < time() + 2 * 86400) {
            $a[] = 'Blog sem matéria agendada para os próximos 2 dias' . ($ultima ? ' (última: ' . date('d/m/Y', strtotime((string) $ultima)) . ')' : '') . '.';
        }

        $ano = (int) date('Y');
        $st = $pdo->prepare("SELECT COUNT(*) FROM produtos WHERE ativo = 1 AND (nome LIKE :n1 OR nome LIKE :n2)" . Estoque::sqlProduto());
        $st->execute([':n1' => '% ' . ($ano - 1) . '%', ':n2' => '% ' . ($ano - 2) . '%']);
        $velhos = (int) $st->fetchColumn();
        if ($velhos > 0) {
            $a[] = "{$velhos} produtos no ar com ano vencido no nome (agendas de " . ($ano - 2) . ' ou ' . ($ano - 1) . ').';
        }

        $en = (array) Settings::get('ingles_estado', []);
        if (!empty($en['erro'])) {
            $a[] = "Tradução automática para o inglês parada: {$en['erro']}. Faltam " . (int) ($en['faltam'] ?? 0) . ' textos.';
        }

        $ult = Settings::get('indexnow_ultimo', null);
        foreach ((array) ($ult['lotes'] ?? []) as $l) {
            if ((int) ($l['status'] ?? 0) >= 400) {
                $a[] = "IndexNow recusou o último envio (HTTP {$l['status']}" . (!empty($l['resposta']) ? ': ' . $l['resposta'] : '') . ').';
                break;
            }
        }
        return $a;
    }
}
