<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/Settings.php';

/**
 * Tradução automática para o inglês do que muda no banco: descrição de produto,
 * texto novo do painel e matéria sem arquivo em conteudo/ingles/blog.
 *
 * Usa o Gemini que o site já tem (GEMINI_API_KEY no .env). Roda dentro da SeoRotina,
 * depois que a página foi entregue: o visitante nunca espera a tradução. O resultado
 * fica na tabela traducoes, pela impressão digital do texto em português; se o texto
 * mudar, a versão nova é traduzida de novo. Tudo de uma vez: php scripts/traduzir.php
 */
final class TraducaoAuto
{
    private const POR_CHAMADA = 20;      // textos por pedido
    private const LETRAS      = 7000;    // e no máximo este tamanho somado
    private const TENTATIVAS  = 3;
    private const DESCANSO    = 21600;   // tudo traduzido (ou sem chave): confere de novo em 6 horas

    private const INSTRUCAO = <<<'TXT'
You translate the website of a Brazilian B2B promotional products company from Brazilian Portuguese to natural American English.
Input: a JSON array of strings. Output: only JSON in the form {"t": [...]} with the same number of strings, in the same order.
Rules: keep HTML tags, attributes and links exactly as they are; keep numbers, sizes, SKUs and the brand "Novare Brindes"; "brinde" = promotional product or corporate gift; "squeeze" = sports bottle; "logo" stays logo; do not add or drop information; do not use dashes to join sentences.
TXT;

    private static bool $tabelaOk = false;

    /** @param string[] $textos já normalizados @return array<string,string> só os que têm tradução */
    public static function buscar(array $textos): array
    {
        if (!$textos) {
            return [];
        }
        $por = [];
        foreach ($textos as $t) {
            $por[md5($t)] = $t;
        }
        $r = [];
        try {
            foreach (array_chunk(array_keys($por), 400) as $lote) {
                $st = Database::connection()->prepare('SELECT hash, texto FROM traducoes WHERE texto IS NOT NULL AND hash IN (' . implode(',', array_fill(0, count($lote), '?')) . ')');
                $st->execute($lote);
                foreach ($st->fetchAll() as $l) {
                    $r[$por[$l['hash']]] = (string) $l['texto'];
                }
            }
        } catch (Throwable $e) {
            return []; // tabela ainda não criada: segue sem tradução automática
        }
        return $r;
    }

    /** Corpo de matéria: troca os blocos (parágrafo, título, lista, tabela) já traduzidos. */
    public static function html(string $html): string
    {
        $blocos = self::blocos($html);
        $en = self::buscar(array_map(Idioma::normalizar(...), $blocos));
        return implode("\n", array_map(static fn (string $b): string => $en[Idioma::normalizar($b)] ?? $b, $blocos));
    }

    /** @return string[] */
    private static function blocos(string $html): array
    {
        return array_values(array_filter(array_map('trim', preg_split('#(?<=</p>|</h2>|</h3>|</ul>|</ol>|</table>|</blockquote>)\s*#i', $html) ?: [$html]), static fn ($b) => $b !== ''));
    }

    /** Um pedaço do trabalho. null = nada a fazer agora. @return array<string,mixed>|null */
    public static function executar(PDO $pdo, int $segundos = 40, bool $forcar = false): ?array
    {
        $estado = (array) Settings::get('ingles_estado', []);
        if (!$forcar && (int) ($estado['proxima'] ?? 0) > time()) {
            return null;
        }
        self::tabela($pdo);
        $r = ['em' => date('Y-m-d H:i:s'), 'traduzidos' => 0, 'faltam' => 0, 'erro' => '', 'proxima' => 0];
        $gemini = GeminiService::fromEnv();
        $fila = self::pendentes($pdo);
        if (!$fila) {
            $r['proxima'] = time() + self::DESCANSO;
        } elseif (!$gemini->disponivel()) {
            $r['erro'] = 'falta a GEMINI_API_KEY no .env';
            $r['proxima'] = time() + self::DESCANSO;
        } else {
            $fim = time() + $segundos;
            while ($fila && time() < $fim) {
                $lote = [];
                $tam  = 0;
                while ($fila && count($lote) < self::POR_CHAMADA && ($lote === [] || $tam + strlen($fila[0]) <= self::LETRAS)) {
                    $tam += strlen($fila[0]);
                    $lote[] = array_shift($fila);
                }
                // a resposta pode levar dezenas de segundos: devolve a conexão agora e abre outra depois,
                // porque o MySQL da hospedagem derruba conexão parada ("server has gone away")
                $ok = $mal = $pdo = null;
                Database::reset();
                $resp = $gemini->json(self::INSTRUCAO, (string) json_encode($lote, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 16384, 60);
                if ($resp['http'] !== 200) {
                    // chave recusada, cota ou rede: não é culpa do texto. Guarda o motivo e tenta mais tarde
                    $r['erro'] = 'o Gemini respondeu HTTP ' . $resp['http'];
                    $r['proxima'] = time() + (in_array($resp['http'], [400, 401, 403, 404], true) ? self::DESCANSO : 1800);
                    array_unshift($fila, ...$lote);
                    break;
                }
                $pdo = Database::connection();
                $ok  = $pdo->prepare('INSERT INTO traducoes (hash, texto, tentativas) VALUES (?, ?, 0) ON DUPLICATE KEY UPDATE texto = VALUES(texto), tentativas = 0');
                $mal = $pdo->prepare('INSERT INTO traducoes (hash, texto, tentativas) VALUES (?, NULL, 1) ON DUPLICATE KEY UPDATE tentativas = tentativas + 1');
                $en = $resp['json']['t'] ?? null;
                $certo = is_array($en) && count($en) === count($lote);
                foreach ($lote as $i => $pt) {
                    $t = $certo && is_string($en[$i] ?? null) ? trim($en[$i]) : '';
                    if ($t !== '' && self::mesmasTags($pt, $t)) {
                        $ok->execute([md5($pt), $t]);
                        $r['traduzidos']++;
                    } else {
                        $mal->execute([md5($pt)]);
                    }
                }
            }
        }
        $r['faltam'] = count($fila);
        Settings::set('ingles_estado', $r);
        return $r;
    }

    /** A tradução não pode perder nem inventar tag ou link. */
    private static function mesmasTags(string $a, string $b): bool
    {
        $tags = static function (string $h): array {
            preg_match_all('#</?[a-z][^>]*>#i', $h, $m);
            sort($m[0]);
            return $m[0];
        };
        return $tags($a) === $tags($b);
    }

    /** Tudo que aparece no site, ainda não tem tradução e não falhou demais. @return string[] */
    private static function pendentes(PDO $pdo): array
    {
        $feito = [];
        foreach ($pdo->query('SELECT hash FROM traducoes WHERE texto IS NOT NULL OR tentativas >= ' . self::TENTATIVAS)->fetchAll(PDO::FETCH_COLUMN) as $h) {
            $feito[$h] = true;
        }
        $fila = [];
        $junta = static function (array $textos) use (&$fila, $feito): void {
            foreach ($textos as $t) {
                if (!isset($feito[md5($t)])) {
                    $fila[$t] = true;
                }
            }
        };
        // do mesmo jeito que as páginas escrevem: uma linha por vez
        $texto = static fn (?string $t) => $junta(Idioma::semTraducao(nl2br(e(strip_tags((string) $t)))));
        $linhas = static function (string $sql) use ($pdo): array {
            try {
                return $pdo->query($sql)->fetchAll(PDO::FETCH_NUM);
            } catch (Throwable $e) {
                return []; // tabela opcional
            }
        };

        // o que mais gente vê vem primeiro; as descrições dos milhares de produtos, por último
        foreach ([
            'SELECT rotulo_seo, seo_title, seo_description, intro_seo FROM categorias',
            'SELECT h1, seo_title, seo_description, intro_seo FROM seo_facetas WHERE seo_indexavel = 1',
            'SELECT pergunta, resposta FROM seo_faq',
            'SELECT nome FROM colecoes',
        ] as $sql) {
            foreach ($linhas($sql) as $l) {
                array_map($texto, $l);
            }
        }
        foreach ($linhas('SELECT titulo, h1, seo_title, seo_description, intro, corpo FROM seo_ocasioes WHERE seo_indexavel = 1') as $l) {
            $corpo = array_pop($l);
            array_map($texto, $l);
            $junta(Idioma::semTraducao((string) $corpo));
        }
        foreach (SiteContent::banners() as $b) {
            $texto($b['alt']);
        }
        foreach ($linhas("SELECT slug, titulo, resumo, seo_title, seo_description, faq, corpo FROM blog_posts WHERE status = 'publicado'") as $l) {
            if (is_file(dirname(__DIR__, 2) . '/conteudo/ingles/blog/' . $l[0] . '.json')) {
                continue;
            }
            $junta(array_filter(array_map(static fn ($t) => Idioma::normalizar((string) $t), array_slice($l, 1, 4))));
            $texto($l[5]);
            $junta(array_map(Idioma::normalizar(...), self::blocos((string) $l[6])));
        }
        foreach ($linhas('SELECT nome, descricao_propria, descricao FROM produtos WHERE ativo = 1 ORDER BY (descricao_propria IS NULL), id') as $l) {
            $texto(Seo::nomeLegivel((string) $l[0]));
            $texto($l[1]);
            $junta(Idioma::semTraducao(e((string) $l[2]))); // a descrição do fornecedor sai inteira, num parágrafo só
        }
        return array_map('strval', array_keys($fila));
    }

    private static function tabela(PDO $pdo): void
    {
        if (self::$tabelaOk) {
            return;
        }
        $pdo->exec('CREATE TABLE IF NOT EXISTS traducoes (
            hash       CHAR(32) NOT NULL,             -- md5 do texto em português
            texto      MEDIUMTEXT NULL,               -- em inglês; NULL = ainda não deu certo
            tentativas TINYINT UNSIGNED NOT NULL DEFAULT 0,
            criado_em  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (hash)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        self::$tabelaOk = true;
    }
}
