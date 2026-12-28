<?php

declare(strict_types=1);

/**
 * Idioma do site público: português (padrão) ou inglês. O painel não passa por aqui.
 *
 * O site é escrito em português e nada muda para quem não escolhe inglês, inclusive o
 * Google, que não guarda cookie. A bandeira dos Estados Unidos grava um cookie que vale
 * só enquanto o navegador está aberto: toda visita nova começa em português. Com ele, a
 * página pronta passa por traduzirPagina(), que troca cada texto nesta ordem:
 *
 *   1. app/config/idiomas/en.php      textos fixos e frases com parte variável
 *   2. conteudo/ingles/*.json         categorias, perguntas e coleções ("português": "inglês")
 *   3. NomeIngles                     nome de produto, por regra
 *   4. TraducaoAuto                   o que a tradução automática já gravou no banco
 *
 * Matéria do blog: conteudo/ingles/blog/{slug}.json (ver post()).
 * Para um futuro endereço próprio em inglês (/en ou .com), basta atual() olhar o endereço.
 */
final class Idioma
{
    public const COOKIE = 'novare_idioma';
    /** código => [atributo lang do HTML, nome mostrado no botão] */
    public const LISTA = [
        'pt' => ['pt-BR', 'Português'],
        'en' => ['en', 'English'],
    ];
    private const META = '/^<meta (?:name|property)="(?:description|og:title|og:description|twitter:title|twitter:description)"/';

    /** @var array{textos:array<string,string>,padroes:array<string,string>}|null */
    private static ?array $dic = null;
    /** @var array<string,string> traduções do banco usadas nesta página */
    private static array $auto = [];
    /** @var array<string,true>|null textos sem tradução, quando se quer saber quais são */
    private static ?array $faltam = null;

    public static function atual(): string
    {
        $v = $_COOKIE[self::COOKIE] ?? '';
        return is_string($v) && isset(self::LISTA[$v]) ? $v : 'pt';
    }

    public static function ingles(): bool
    {
        return self::atual() === 'en';
    }

    public static function html(): string
    {
        return self::LISTA[self::atual()][0];
    }

    /** POST /idioma (lang, voltar): grava a escolha e volta para a mesma página. */
    public static function trocar(): void
    {
        $lang = $_POST['lang'] ?? '';
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && is_string($lang) && isset(self::LISTA[$lang])) {
            setcookie(self::COOKIE, $lang, [
                'expires'  => 0, // some ao fechar o navegador: a próxima visita começa em português
                'path'     => '/',
                'secure'   => ($_SERVER['HTTPS'] ?? 'off') !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        $volta = $_POST['voltar'] ?? '/';
        // só caminho do próprio site: nunca manda o visitante para outro endereço
        $volta = is_string($volta) && preg_match('#^/(?![/\\\\])[^\s\\\\\x00-\x1f]*$#', $volta) ? $volta : '/';
        header('Cache-Control: no-store');
        header('Location: ' . $volta, true, 303);
    }

    /** A página em inglês. Se algo falhar, devolve a página em português. */
    public static function pagina(string $html): string
    {
        if (!headers_sent()) {
            header('Cache-Control: private, no-cache');
            header('Vary: Cookie');
        }
        try {
            return self::traduzirPagina($html);
        } catch (Throwable $e) {
            error_log('[Idioma] ' . $e->getMessage());
            return $html;
        }
    }

    public static function traduzirPagina(string $html): string
    {
        self::$faltam = [];
        $pronta = self::percorrer($html);
        $faltam = array_keys(self::$faltam);
        self::$faltam = null;
        $novas = $faltam ? TraducaoAuto::buscar($faltam) : [];
        if (!$novas) {
            return $pronta;
        }
        self::$auto = $novas + self::$auto;
        return self::percorrer($html);
    }

    /** Textos de um trecho de HTML que ainda não têm tradução. @return string[] */
    public static function semTraducao(string $html): array
    {
        self::$faltam = [];
        self::percorrer($html);
        $r = array_keys(self::$faltam);
        self::$faltam = null;
        return $r;
    }

    /** O texto traduzido, ou o próprio texto (em português ele sai sempre como veio). */
    public static function rotulo(?string $t): string
    {
        $t = (string) $t;
        return self::ingles() ? (self::texto($t) ?? $t) : $t;
    }

    /** Em inglês, texto longo sem tradução é melhor não aparecer do que aparecer em português. */
    public static function mostra(string $t): bool
    {
        $faltam = self::ingles() ? self::semTraducao(e($t)) : [];
        return count(TraducaoAuto::buscar($faltam)) === count($faltam);
    }

    /**
     * Matéria na língua do visitante. Em inglês usa conteudo/ingles/blog/{slug}.json
     * (titulo, resumo, corpo, faq, seo_title, seo_description, imagem_alt); sem o
     * arquivo, usa a tradução automática do corpo, bloco a bloco.
     */
    public static function post(array $post): array
    {
        if (!self::ingles()) {
            return $post;
        }
        $slug = (string) ($post['slug'] ?? '');
        $arq  = dirname(__DIR__, 2) . '/conteudo/ingles/blog/' . $slug . '.json';
        if (preg_match('/^[a-z0-9-]+$/', $slug) && is_file($arq)) {
            $en = json_decode((string) file_get_contents($arq), true);
            if (is_array($en) && !empty($en['titulo'])) {
                foreach (['titulo', 'resumo', 'corpo', 'faq', 'seo_title', 'seo_description', 'imagem_alt'] as $k) {
                    if (array_key_exists($k, $post) && isset($en[$k]) && is_string($en[$k])) {
                        $post[$k] = $en[$k];
                    }
                }
                return $post;
            }
        }
        foreach (['titulo', 'resumo', 'seo_title', 'seo_description'] as $k) {
            if (!empty($post[$k])) {
                $post[$k] = TraducaoAuto::buscar([self::normalizar((string) $post[$k])])[self::normalizar((string) $post[$k])] ?? $post[$k];
            }
        }
        if (!empty($post['corpo'])) {
            $post['corpo'] = TraducaoAuto::html((string) $post['corpo']);
        }
        return $post;
    }

    public static function normalizar(string $t): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $t));
    }

    /** Tradução de um texto, ou null quando não há. */
    public static function texto(string $t): ?string
    {
        self::$dic ??= self::carregar();
        $textos = self::$dic['textos'];
        $r = $textos[$t] ?? null;
        if ($r !== null) {
            return $r;
        }
        // mesma frase em outra caixa: "GARRAFAS E SQUEEZES" e "garrafas e squeezes" seguem "Garrafas e Squeezes"
        $r = $textos["\0" . mb_strtolower($t, 'UTF-8')] ?? null;
        if ($r !== null) {
            return self::caixa($t, $r);
        }
        if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $t, $d) && checkdate((int) $d[2], (int) $d[1], (int) $d[3])) {
            return date('M j, Y', (int) mktime(12, 0, 0, (int) $d[2], (int) $d[1], (int) $d[3]));
        }
        foreach (self::$dic['padroes'] as $regex => $modelo) {
            if (preg_match($regex, $t, $m)) {
                // {1} = grupo traduzido, {=1} = grupo como veio, {#1} = número com vírgula de milhar
                return (string) preg_replace_callback('/\{([=#]?)(\d)\}/', static function (array $x) use ($m): string {
                    $g = $m[(int) $x[2]] ?? '';
                    return match ($x[1]) {
                        '=' => $g,
                        '#' => str_replace('.', ',', $g),
                        default => self::texto($g) ?? $g,
                    };
                }, $modelo);
            }
        }
        // listas curtas, como "Prata, Dourado, Preto"
        if (str_contains($t, ', ') && mb_strlen($t) < 400) {
            $itens = array_map(static fn (string $i): ?string => self::$dic['textos'][$i] ?? self::$dic['textos']["\0" . mb_strtolower($i, 'UTF-8')] ?? null, explode(', ', $t));
            if (!in_array(null, $itens, true)) {
                return implode(', ', $itens);
            }
        }
        // nome de produto é curto e não termina como frase
        if (mb_strlen($t) <= 90 && !preg_match('/[.!?:]$/u', $t) && ($r = NomeIngles::traduzir($t)) !== null) {
            return self::caixa($t, $r);
        }
        if (isset(self::$auto[$t])) {
            return self::$auto[$t];
        }
        if (self::$faltam !== null) {
            self::$faltam[$t] = true;
        }
        return null;
    }

    // ------------------------------------------------------------

    /** Troca textos visíveis, atributos lidos em voz alta e a mensagem dos links do WhatsApp. */
    private static function percorrer(string $html): string
    {
        $partes = preg_split(
            '#(<script\b.*?</script>|<style\b.*?</style>|<!--.*?-->|<(?:[^<>"\']++|"[^"]*+"|\'[^\']*+\')++>)#is',
            $html, -1, PREG_SPLIT_DELIM_CAPTURE
        );
        if (!is_array($partes)) {
            return $html;
        }
        foreach ($partes as $i => $p) {
            if ($i % 2 === 0) {
                $partes[$i] = self::no($p);
            } elseif (!preg_match('/^<(?:script|style|!)/i', $p)) {
                $partes[$i] = self::atributos($p);
            }
        }
        return implode('', $partes);
    }

    private static function atributos(string $tag): string
    {
        $nomes = 'placeholder|title|alt|aria-label' . (preg_match(self::META, $tag) ? '|content' : '');
        $tag = (string) preg_replace_callback(
            '/(\s(?:' . $nomes . ')=")([^"]+)"/',
            static fn (array $m): string => $m[1] . self::no($m[2]) . '"',
            $tag
        );
        return (string) preg_replace_callback(
            '#(\shref="https://wa\.me/\d*\?text=)([^"&]+)"#',
            static function (array $m): string {
                $msg = rawurldecode($m[2]);
                return $m[1] . rawurlencode(self::texto(trim($msg)) ?? $msg) . '"';
            },
            $tag
        );
    }

    /** Um trecho de texto do HTML: mantém os espaços das pontas e devolve escapado. */
    private static function no(string $bruto): string
    {
        $limpo = self::normalizar(html_entity_decode($bruto, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if (!preg_match('/\p{L}{2}|\d\d\/\d\d\/\d{4}/u', $limpo) || ($t = self::texto($limpo)) === null) {
            return $bruto;
        }
        preg_match('/^\s*/u', $bruto, $ini);
        preg_match('/\s*$/u', $bruto, $fim);
        return $ini[0] . e($t) . $fim[0];
    }

    private static function caixa(string $como, string $t): string
    {
        return match (true) {
            $como === mb_strtoupper($como, 'UTF-8') => mb_strtoupper($t, 'UTF-8'),
            $como === mb_strtolower($como, 'UTF-8') => mb_strtolower($t, 'UTF-8'),
            default => $t,
        };
    }

    private static function carregar(): array
    {
        $d = require dirname(__DIR__) . '/config/idiomas/en.php';
        foreach (glob(dirname(__DIR__, 2) . '/conteudo/ingles/*.json') ?: [] as $arq) {
            foreach ((array) json_decode((string) file_get_contents($arq), true) as $pt => $en) {
                if (is_string($en) && $en !== '') {
                    $d['textos'][self::normalizar((string) $pt)] = $en;
                }
            }
        }
        foreach ($d['textos'] as $pt => $en) {
            $d['textos']["\0" . mb_strtolower((string) $pt, 'UTF-8')] ??= $en;
        }
        return $d;
    }
}
