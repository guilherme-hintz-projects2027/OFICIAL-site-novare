<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/Settings.php';
require_once __DIR__ . '/Cache.php';
require_once __DIR__ . '/Seo.php';
require_once __DIR__ . '/Estoque.php';

/**
 * Traz para o banco o conteúdo versionado na pasta /conteudo do repositório.
 *
 * É por aqui que a tarefa programada do Claude publica: ela escreve um JSON,
 * faz commit na main, o deploy envia o arquivo e a SeoRotina chama este
 * importador. Ninguém precisa colar nada no painel nem guardar senha na tarefa.
 *
 *   conteudo/blog/AAAA-MM-DD-slug.json    1 matéria por arquivo
 *   conteudo/produtos/*.json              lista de descrições próprias
 *   conteudo/facetas.json                 h1/title/description/intro de faceta
 *
 * O PAINEL MANDA: matéria com slug já cadastrado e produto que já tem descrição
 * própria não são sobrescritos, a não ser que o JSON traga "atualizar": true.
 * Cada versão de arquivo entra uma vez só (hash), então editar no painel depois
 * da importação é seguro.
 */
final class ConteudoImport
{
    public const PALAVRAS_MIN_POST    = 700;
    public const PALAVRAS_MIN_PRODUTO = 60;

    private static function dir(): string
    {
        return dirname(__DIR__, 2) . '/conteudo';
    }

    /** @return string[] caminhos relativos a /conteudo */
    private static function arquivos(): array
    {
        $lista = array_merge(
            glob(self::dir() . '/blog/*.json') ?: [],
            glob(self::dir() . '/produtos/*.json') ?: [],
            glob(self::dir() . '/facetas.json') ?: []
        );
        sort($lista);
        return array_map(static fn ($f) => substr($f, strlen(self::dir()) + 1), $lista);
    }

    /** Assinatura barata da pasta (nome, tamanho e data): diz se vale abrir os arquivos. */
    public static function assinatura(): string
    {
        $s = '';
        foreach (self::arquivos() as $f) {
            $abs = self::dir() . '/' . $f;
            $s .= $f . '|' . (int) @filesize($abs) . '|' . (int) @filemtime($abs) . "\n";
        }
        return md5($s);
    }

    /** @return array{importados:string[],pulados:string[],erros:string[]} */
    public static function executar(PDO $pdo): array
    {
        $r = ['importados' => [], 'pulados' => [], 'erros' => []];
        $hashes = Settings::get('conteudo_hashes', []);
        $hashes = is_array($hashes) ? $hashes : [];

        foreach (self::arquivos() as $f) {
            $bruto = (string) @file_get_contents(self::dir() . '/' . $f);
            $hash  = md5($bruto);
            if (($hashes[$f] ?? '') === $hash) {
                continue;
            }
            $dados = json_decode($bruto, true);
            if (!is_array($dados)) {
                $r['erros'][] = "{$f}: JSON inválido"; // pode ser upload pela metade: tenta de novo na próxima
                continue;
            }
            try {
                if (str_starts_with($f, 'blog/')) {
                    self::post($pdo, $f, $dados, $r);
                } elseif (str_starts_with($f, 'produtos/')) {
                    self::produtos($pdo, $f, $dados, $r);
                } else {
                    self::facetas($pdo, $dados, $r);
                }
                $hashes[$f] = $hash;
            } catch (Throwable $e) {
                $r['erros'][] = "{$f}: " . $e->getMessage();
            }
        }
        Settings::set('conteudo_hashes', $hashes);
        if ($r['importados']) {
            Cache::flush();
            Seo::limparCacheCategorias();
        }
        return $r;
    }

    // ------------------------------------------------------------

    /** @param array<string,mixed> $d */
    private static function post(PDO $pdo, string $arquivo, array $d, array &$r): void
    {
        $txt = static fn (string $k, int $max): ?string => (($v = trim((string) ($d[$k] ?? ''))) === '') ? null : mb_substr($v, 0, $max);

        $slug   = Seo::slugify((string) ($d['slug'] ?? ''));
        $titulo = $txt('titulo', 190);
        $resumo = $txt('resumo', 5000);
        $corpo  = $txt('corpo', 500000);
        if ($slug === 'item' || !$titulo || !$resumo || !$corpo) {
            throw new RuntimeException('faltam slug, titulo, resumo ou corpo');
        }

        $st = $pdo->prepare('SELECT id FROM blog_posts WHERE slug = :s LIMIT 1');
        $st->execute([':s' => $slug]);
        $id = (int) $st->fetchColumn();
        if ($id > 0 && empty($d['atualizar'])) {
            $r['pulados'][] = "{$arquivo}: já existe no painel";
            return;
        }

        // Publica só o que passa na conferência. O que falhar entra como rascunho, com o motivo no painel.
        $avisos   = self::conferirPost($pdo, $corpo, (string) ($d['seo_title'] ?? ''));
        $status   = $avisos ? 'rascunho' : 'publicado';
        $quando   = self::dataDeSaoPaulo((string) ($d['publicado_em'] ?? ''));
        $campos = [
            'slug' => $slug, 'titulo' => $titulo, 'seo_title' => $txt('seo_title', 70), 'seo_description' => $txt('seo_description', 180),
            'palavra_chave' => $txt('palavra_chave', 120), 'resumo' => $resumo, 'corpo' => $corpo, 'faq' => $txt('faq', 60000),
            'produtos_skus' => $txt('produtos_skus', 5000), 'categorias' => $txt('categorias', 500), 'imagem_capa' => $txt('imagem_capa', 512),
            'imagem_alt' => $txt('imagem_alt', 190), 'status' => $status, 'publicado_em' => $quando, 'updated_at' => date('Y-m-d H:i:s'),
        ];
        $params = [];
        foreach ($campos as $k => $v) {
            $params[':' . $k] = $v;
        }
        if ($id > 0) {
            $sets = implode(', ', array_map(static fn ($k) => "{$k} = :{$k}", array_keys($campos)));
            $pdo->prepare("UPDATE blog_posts SET {$sets} WHERE id = :id")->execute($params + [':id' => $id]);
        } else {
            $pdo->prepare('INSERT INTO blog_posts (' . implode(', ', array_keys($campos)) . ') VALUES (' . implode(', ', array_keys($params)) . ')')->execute($params);
        }
        $r['importados'][] = "blog/{$slug} ({$status}, " . date('d/m/Y H:i', strtotime($quando)) . ')';
        foreach ($avisos as $a) {
            $r['erros'][] = "blog/{$slug} ficou em rascunho: {$a}";
        }
    }

    /** @return string[] motivos para NÃO publicar */
    public static function conferirPost(PDO $pdo, string $corpo, string $seoTitle): array
    {
        $avisos = [];
        $palavras = count(preg_split('/\s+/u', trim(strip_tags($corpo)), -1, PREG_SPLIT_NO_EMPTY) ?: []);
        if ($palavras < self::PALAVRAS_MIN_POST) {
            $avisos[] = "texto curto ({$palavras} palavras, mínimo " . self::PALAVRAS_MIN_POST . ')';
        }
        if (mb_strlen(trim($seoTitle)) > Seo::LIMITE_TITLE) {
            $avisos[] = 'title com mais de ' . Seo::LIMITE_TITLE . ' caracteres';
        }
        foreach (self::produtosForaDoAr($pdo, $corpo) as $slug) {
            $avisos[] = "linka para produto fora do ar: {$slug}";
        }
        return $avisos;
    }

    /** Slugs de /brindes/produto/{slug} citados no HTML que não estão no ar hoje. @return string[] */
    public static function produtosForaDoAr(PDO $pdo, string $html): array
    {
        if (!preg_match_all('#/brindes/produto/([a-z0-9][a-z0-9-]*)#', $html, $m)) {
            return [];
        }
        $st = $pdo->prepare("SELECT 1 FROM produtos WHERE slug = :s AND ativo = 1 AND imagem_principal IS NOT NULL AND imagem_principal <> ''" . Estoque::sqlProduto() . ' LIMIT 1');
        $fora = [];
        foreach (array_unique($m[1]) as $slug) {
            $st->execute([':s' => $slug]);
            if (!$st->fetchColumn()) {
                $fora[] = $slug;
            }
            $st->closeCursor();
        }
        return $fora;
    }

    /** @param array<int,array<string,mixed>> $lista */
    private static function produtos(PDO $pdo, string $arquivo, array $lista, array &$r): void
    {
        $sel = $pdo->prepare('SELECT * FROM produtos WHERE sku_pai = :s LIMIT 1');
        $upd = $pdo->prepare(
            'UPDATE produtos SET descricao_propria = :d, seo_title = COALESCE(:t, seo_title), seo_description = COALESCE(:m, seo_description),
                conteudo_alterado_em = :agora, seo_indexavel = :i, seo_motivo = :mo, seo_avaliado_em = :agora2 WHERE id = :id'
        );
        $ok = 0;
        foreach ($lista as $d) {
            $sku   = trim((string) ($d['sku'] ?? ''));
            $texto = trim((string) ($d['descricao_propria'] ?? ''));
            $sel->execute([':s' => $sku]);
            $p = $sel->fetch();
            $sel->closeCursor();
            if (!$p) {
                $r['erros'][] = "{$arquivo}: SKU {$sku} não existe";
                continue;
            }
            if (trim((string) $p['descricao_propria']) !== '' && empty($d['atualizar'])) {
                $r['pulados'][] = "{$arquivo}: {$sku} já tem descrição própria";
                continue;
            }
            $a = SeoGate::avaliarProduto(['descricao_propria' => $texto] + $p);
            if (preg_match('/descricao_propria/', $a['motivo'])) {
                $r['erros'][] = "{$arquivo}: {$sku} recusado ({$a['motivo']})";
                continue;
            }
            $agora = date('Y-m-d H:i:s');
            $upd->execute([
                ':d' => $texto, ':t' => trim((string) ($d['seo_title'] ?? '')) ?: null, ':m' => trim((string) ($d['seo_description'] ?? '')) ?: null,
                ':agora' => $agora, ':agora2' => $agora, ':i' => (int) $a['indexavel'], ':mo' => $a['motivo'] ?: null, ':id' => $p['id'],
            ]);
            $ok++;
        }
        if ($ok > 0) {
            $r['importados'][] = "{$arquivo}: {$ok} produtos com descrição própria";
        }
    }

    /** @param array<int,array<string,mixed>> $lista */
    private static function facetas(PDO $pdo, array $lista, array &$r): void
    {
        $sel = $pdo->prepare('SELECT * FROM seo_facetas WHERE categoria_slug = :c AND atributo = "material" AND valor_slug = :v LIMIT 1');
        $ins = $pdo->prepare('INSERT INTO seo_facetas (categoria_slug, atributo, valor, valor_slug, valor_label, h1, seo_title, seo_description, intro_seo, volume_busca, seo_indexavel) VALUES (:c, "material", :va, :vs, :vl, :h, :t, :d, :i, :vb, :x)');
        $upd = $pdo->prepare('UPDATE seo_facetas SET h1 = :h, seo_title = :t, seo_description = :d, intro_seo = :i, volume_busca = :vb WHERE id = :id');
        $n = 0;
        foreach ($lista as $d) {
            $cat   = (string) ($d['categoria_slug'] ?? '');
            $valor = trim((string) ($d['valor'] ?? ''));
            if ($valor === '' || !Seo::categoriaPorSlug($cat)) {
                $r['erros'][] = "facetas.json: categoria ou material inválido ({$cat} / {$valor})";
                continue;
            }
            $sel->execute([':c' => $cat, ':v' => Seo::slugify($valor)]);
            $atual = $sel->fetch() ?: [];
            $sel->closeCursor();
            // painel manda: só preenche o que está vazio, salvo "atualizar": true
            $pega = static function (string $k) use ($d, $atual): ?string {
                $novo = trim((string) ($d[$k] ?? ''));
                $tem  = trim((string) ($atual[$k] ?? ''));
                return (($tem !== '' && empty($d['atualizar'])) ? $tem : ($novo !== '' ? $novo : $tem)) ?: null;
            };
            $base = [':h' => $pega('h1'), ':t' => $pega('seo_title'), ':d' => $pega('seo_description'), ':i' => $pega('intro_seo'), ':vb' => (int) $pega('volume_busca') ?: null];
            if ($atual) {
                $upd->execute($base + [':id' => $atual['id']]);
            } else {
                $ins->execute($base + [':c' => $cat, ':va' => $valor, ':vs' => Seo::slugify($valor), ':vl' => (string) ($d['valor_label'] ?? $valor), ':x' => empty($d['seo_indexavel']) ? 0 : 1]);
            }
            $n++;
        }
        if ($n > 0) {
            $r['importados'][] = "facetas.json: {$n} facetas";
        }
    }

    /** "2027-01-09 09:00" é horário de São Paulo; o banco guarda no relógio do servidor (UTC na Hostinger). */
    public static function dataDeSaoPaulo(string $texto): string
    {
        try {
            $ts = $texto !== '' ? (new DateTimeImmutable($texto, new DateTimeZone('America/Sao_Paulo')))->getTimestamp() : time();
        } catch (Throwable $e) {
            throw new RuntimeException("publicado_em inválido: {$texto}");
        }
        return date('Y-m-d H:i:s', $ts);
    }
}
