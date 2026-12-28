<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/ImagemLocal.php';
require_once __DIR__ . '/Estoque.php';
require_once __DIR__ . '/ProductMapper.php';
require_once __DIR__ . '/Seo.php';

/**
 * Imagens das matérias do blog, sempre tiradas do catálogo.
 *
 * Para cada matéria gera, em /assets/uploads/blog/ (pasta que o deploy não apaga):
 *   1. a foto de cada produto linkado no texto, em WebP 640x640, sem a sobra de
 *      branco da XBZ e com nome descritivo:
 *      garrafa-termica-inox-500ml-com-capa-personalizada-01116.webp
 *   2. a capa 1200x675 com até 4 produtos lado a lado, com o slug da matéria no nome:
 *      brindes-para-escritorio.webp
 *
 * Quem gera é a SeoRotina, depois que a página já foi entregue ao visitante.
 * A página nunca baixa nada: enquanto o arquivo não existe, usa a foto que já
 * estava no ar (local ou da XBZ).
 */
final class BlogImagem
{
    public const DIR_REL     = '/assets/uploads/blog';
    public const LADO        = 640;
    public const CAPA_L      = 1200;
    public const CAPA_A      = 675;
    public const POR_SECAO   = 4;
    private const QUALIDADE  = 82;
    private const BRANCO     = 243;     // acima disso é fundo da foto, não produto
    private const VERSAO     = 1;       // mudar refaz todos os arquivos
    public const TENTAR_ERRO_APOS = 21600; // 6 horas

    /** @var array<string,array<string,mixed>>|null arquivo => [origem, alt, erro] */
    private static ?array $registro = null;

    // ============================================================
    // Nomes e textos
    // ============================================================

    /** Nome do produto por extenso: "Garrafa Inox 500ML C/ Capa" -> "garrafa inox 500 ml com capa". */
    public static function nomePorExtenso(string $nome): string
    {
        $n = mb_strtolower(Seo::nomeLegivel($nome), 'UTF-8');
        $n = (string) preg_replace(
            ['#\bc/\s*#u', '#\bp/\s*#u', '#\bs/\s*#u', '#\bpcs\b\.?#u', '#\bdet\b\.?#u', '#(\d)\s*(ml|mah|cm|mm|gb)\b#u', '#(\d)\s*l\b#u'],
            ['com ', 'para ', 'sem ', 'peças', 'detalhe', '$1 $2', '$1 litros'],
            $n
        );
        $n = str_replace([' mah', ' gb'], [' mAh', ' GB'], $n);
        $n = (string) preg_replace_callback('/\b(usb|led|pu|pvc|eva|rpet|a4|a5|bt)\b/u', static fn ($m) => strtoupper($m[1]), $n);
        return trim((string) preg_replace('/\s+/u', ' ', $n));
    }

    /** Arquivo da foto do produto. O SKU no fim evita que dois modelos de mesmo nome disputem o arquivo. */
    public static function arquivoProduto(array $p): string
    {
        $base = str_replace('litros', 'l', self::nomePorExtenso((string) $p['nome']));
        $base = (string) preg_replace(['#(\d)\.(?=\d{3}\b)#', '#(\d) (ml|mah|cm|mm|gb|l)\b#iu'], ['$1', '$1$2'], $base);
        $slug = Seo::slugify($base);
        if (strlen($slug) > 70) {
            $slug = rtrim(substr($slug, 0, (int) strrpos(substr($slug, 0, 71), '-')), '-');
        }
        return $slug . '-' . Seo::personalizado((string) $p['nome'], false) . '-' . Seo::slugify((string) $p['sku_pai']) . '.webp';
    }

    public static function arquivoCapa(string $slugMateria): string
    {
        return Seo::slugify($slugMateria) . '.webp';
    }

    /** A foto do catálogo costuma vir sem gravação: o texto diz o que a imagem mostra, sem prometer logo na foto. */
    public static function alt(array $p): string
    {
        return self::inicialMaiuscula(self::nomePorExtenso((string) $p['nome'])) . ', brinde para personalizar com a logo da empresa';
    }

    private static function inicialMaiuscula(string $t): string
    {
        return mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1);
    }

    // ============================================================
    // Uso nas páginas (só leitura)
    // ============================================================

    /** URL da foto do produto: a do blog se já foi gerada, senão a que o site já usa. */
    public static function urlProduto(array $p): string
    {
        $arq = self::arquivoProduto($p);
        return self::existe($arq) ? self::endereco($arq) : ImagemLocal::url($p);
    }

    /** @return array{url:string,alt:string}|null capa montada com os produtos da matéria */
    public static function capa(string $slugMateria): ?array
    {
        $arq = self::arquivoCapa($slugMateria);
        return self::existe($arq) ? ['url' => self::endereco($arq), 'alt' => (string) (self::registro()[$arq]['alt'] ?? '')] : null;
    }

    /** O .htaccess guarda imagem por 1 ano no navegador: o ?v muda só quando a foto muda. */
    private static function endereco(string $arq): string
    {
        return self::DIR_REL . '/' . $arq . '?v=' . substr((string) self::registro()[$arq]['origem'], 0, 6);
    }

    /**
     * Coloca, logo depois de cada título, as fotos dos produtos citados naquela
     * parte do texto. No computador elas ficam na lateral direita; no celular,
     * entram no fluxo. Cada produto aparece uma vez só.
     *
     * Parte do texto que não cita produto recebe, na ordem, os SKUs da matéria que
     * não estão linkados no corpo: é assim que quem escreve preenche a lateral
     * das partes de introdução e de critério de escolha. Essas só aparecem no
     * computador: no celular alongariam a leitura sem acrescentar nada.
     */
    public static function comLaterais(PDO $pdo, string $corpo, array $skus = []): string
    {
        $slugs = self::slugsNoTexto($corpo);
        try {
            $produtos = self::produtos($pdo, $slugs);
            $extras   = self::extras($pdo, $skus, $slugs);
        } catch (Throwable $e) {
            return $corpo; // sem as fotos a matéria continua inteira
        }
        $secoes = preg_split('#(?=<h[23][\s>])#iu', $corpo) ?: [$corpo];
        $porSecao = [];
        $vazias = 0;
        $vistos = [];
        foreach ($secoes as $i => $secao) {
            $porSecao[$i] = [];
            foreach (self::slugsNoTexto($secao) as $s) {
                if (isset($produtos[$s]) && !isset($vistos[$s]) && count($porSecao[$i]) < self::POR_SECAO) {
                    $vistos[$s] = true;
                    $porSecao[$i][] = $produtos[$s];
                }
            }
            $vazias += (int) self::aceitaExtra($secao, $porSecao[$i]);
        }
        $cada = $vazias > 0 ? min(2, (int) ceil(count($extras) / $vazias)) : 0;

        $html = '';
        foreach ($secoes as $i => $secao) {
            $fotos = $porSecao[$i];
            $extra = false;
            if ($cada > 0 && $extras && self::aceitaExtra($secao, $fotos)) {
                $fotos = array_splice($extras, 0, $cada);
                $extra = true;
            }
            if ($fotos) {
                $bloco = self::bloco($fotos, $extra);
                $secao = preg_match('#^<h([23])\b[^>]*>.*?</h\1>#isu', $secao, $m)
                    ? $m[0] . $bloco . substr($secao, strlen($m[0]))
                    : $bloco . $secao;
            }
            $html .= $secao;
        }
        return $html;
    }

    /** Parte com título, sem produto citado e com texto que dê altura para a foto. */
    private static function aceitaExtra(string $secao, array $fotos): bool
    {
        return !$fotos && preg_match('#^<h[23]\b#i', $secao) && mb_strlen(strip_tags($secao)) > 260;
    }

    /** SKUs da matéria que o texto não linka, na ordem em que foram digitados. @return array<int,array<string,mixed>> */
    private static function extras(PDO $pdo, array $skus, array $slugsNoTexto): array
    {
        $achados = self::produtos($pdo, array_values(array_unique($skus)), 'sku_pai');
        return array_values(array_filter(
            array_map(static fn ($s) => $achados[strtolower($s)] ?? null, array_values(array_unique($skus))),
            static fn ($p) => $p !== null && !in_array($p['slug'], $slugsNoTexto, true)
        ));
    }

    /** @param array<int,array<string,mixed>> $fotos */
    private static function bloco(array $fotos, bool $extra): string
    {
        $h = '<div class="blog-lateral' . (count($fotos) === 1 ? ' blog-lateral-1' : '') . ($extra ? ' blog-lateral-extra' : '') . '">';
        foreach ($fotos as $p) {
            $min  = (int) ($p['quantidade_minima'] ?? 0) ?: (int) ProductMapper::quantidadeMinima($p['preco_base'] ?? null);
            $foto = self::urlProduto($p);
            $h .= '<figure><a href="' . e(Seo::urlProduto($p)) . '">'
                . '<img src="' . e($foto) . '" alt="' . e(self::alt($p)) . '" width="' . self::LADO . '" height="' . self::LADO . '" loading="lazy" decoding="async"' . ImagemLocal::reserva($p, $foto) . '>'
                . '<figcaption>' . e(self::inicialMaiuscula(self::nomePorExtenso((string) $p['nome']))) . ($min ? '<span>a partir de ' . $min . ' un.</span>' : '') . '</figcaption>'
                . '</a></figure>';
        }
        return $h . '</div>';
    }

    /** @return string[] */
    public static function slugsNoTexto(string $html): array
    {
        preg_match_all('#/brindes/produto/([a-z0-9][a-z0-9-]*)#', $html, $m);
        return array_values(array_unique($m[1]));
    }

    /** @return array<string,array<string,mixed>> slug (ou SKU, em minúscula) => produto no ar */
    private static function produtos(PDO $pdo, array $valores, string $coluna = 'slug'): array
    {
        if (!$valores) {
            return [];
        }
        $st = $pdo->prepare(
            'SELECT slug, sku_pai, nome, imagem_principal, imagem_local, quantidade_minima, preco_base FROM produtos WHERE ' . $coluna . ' IN ('
            . implode(',', array_fill(0, count($valores), '?')) . ") AND ativo = 1 AND slug IS NOT NULL AND imagem_principal IS NOT NULL AND imagem_principal <> ''" . Estoque::sqlProduto()
        );
        $st->execute(array_values($valores));
        $r = [];
        foreach ($st->fetchAll() as $p) {
            $r[strtolower((string) $p[$coluna])] = $p; // SKU digitado em minúscula também vale
        }
        return $r;
    }

    // ============================================================
    // Geração (SeoRotina e linha de comando)
    // ============================================================

    /**
     * Gera o que falta para as matérias publicadas e agendadas, da mais nova para a mais velha.
     * @return array{feitas:int,erros:int,faltam:bool}
     */
    public static function gerar(PDO $pdo, int $tempoMaxSeg = 25): array
    {
        $r = ['feitas' => 0, 'erros' => 0, 'faltam' => false];
        $dir = self::dirAbs();
        if (!ImagemLocal::disponivel() || (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir))) {
            return $r;
        }
        $fim = time() + $tempoMaxSeg;
        self::$registro = null;
        foreach ($pdo->query("SELECT slug, corpo, produtos_skus, imagem_capa FROM blog_posts WHERE status = 'publicado' ORDER BY publicado_em DESC")->fetchAll() as $post) {
            $skus   = array_slice(array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $post['produtos_skus']))))), 0, 20);
            $slugs  = self::slugsNoTexto((string) $post['corpo']);
            foreach (array_merge(array_values(self::produtos($pdo, $slugs)), self::extras($pdo, $skus, $slugs)) as $p) {
                $arq = self::arquivoProduto($p);
                if (!self::precisa($arq, (string) $p['imagem_principal'])) {
                    continue;
                }
                if (time() >= $fim) {
                    return ['faltam' => true] + $r;
                }
                $ok = self::fotoProduto($p, $dir . '/' . $arq);
                self::anotar($arq, (string) $p['imagem_principal'], self::alt($p), $ok);
                $r[$ok ? 'feitas' : 'erros']++;
            }

            if (trim((string) $post['imagem_capa']) !== '') {
                continue; // capa escolhida no painel manda
            }
            $achados = self::produtos($pdo, $skus, 'sku_pai');
            $lista = array_slice(array_values(array_filter(array_map(static fn ($s) => $achados[strtolower($s)] ?? null, $skus))), 0, 4);
            if (!$lista) {
                continue;
            }
            $arq    = self::arquivoCapa((string) $post['slug']);
            $origem = implode('|', array_column($lista, 'imagem_principal'));
            if (!self::precisa($arq, $origem)) {
                continue;
            }
            if (time() >= $fim) {
                return ['faltam' => true] + $r;
            }
            $ok = self::montarCapa($lista, $dir . '/' . $arq);
            $nomes = array_map(static fn ($p) => self::nomePorExtenso((string) $p['nome']), $lista);
            $ult = array_pop($nomes);
            $alt = ($nomes ? implode(', ', $nomes) . ' e ' : '') . $ult;
            self::anotar($arq, $origem, self::inicialMaiuscula($alt), $ok);
            $r[$ok ? 'feitas' : 'erros']++;
        }
        return $r;
    }

    /** Falta o arquivo, a XBZ trocou a foto ou o erro já tem algumas horas. */
    private static function precisa(string $arq, string $origem): bool
    {
        $a = self::registro()[$arq] ?? null;
        if ($a === null || ($a['origem'] ?? '') !== md5(self::VERSAO . $origem)) {
            return true;
        }
        return !empty($a['erro']) ? (int) $a['erro'] < time() - self::TENTAR_ERRO_APOS : !is_file(self::dirAbs() . '/' . $arq);
    }

    private static function fotoProduto(array $p, string $destino): bool
    {
        $src = self::abrir($p);
        if (!$src) {
            return false;
        }
        [$x, $y, $w, $h] = self::recorte($src);
        $util = self::LADO * 0.88;
        $esc  = min($util / $w, $util / $h, 1.6);
        $dw = max(1, (int) round($w * $esc));
        $dh = max(1, (int) round($h * $esc));
        $dst = imagecreatetruecolor(self::LADO, self::LADO);
        imagefill($dst, 0, 0, (int) imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, intdiv(self::LADO - $dw, 2), intdiv(self::LADO - $dh, 2), $x, $y, $dw, $dh, $w, $h);
        imagefilter($dst, IMG_FILTER_BRIGHTNESS, 255 - self::BRANCO); // apaga a borda da sombra cortada
        return self::salvar($dst, $destino);
    }

    /** Produtos lado a lado sobre fundo claro, apoiados na mesma linha. */
    private static function montarCapa(array $produtos, string $destino): bool
    {
        $fontes = array_values(array_filter(array_map(static fn ($p) => self::abrir($p), $produtos)));
        if (!$fontes) {
            return false;
        }
        $L = self::CAPA_L;
        $A = self::CAPA_A;
        $dst = imagecreatetruecolor($L, $A);
        for ($i = 0; $i < $A; $i++) { // degradê claro, no tom do site
            $t = $i / $A;
            imageline($dst, 0, $i, $L, $i, (int) imagecolorallocate($dst, (int) (246 - 22 * $t), (int) (250 - 14 * $t), (int) (253 - 9 * $t)));
        }
        $margem = 60;
        $vao    = 36;
        $n      = count($fontes);
        $maxH   = $A - 2 * 70;
        // Altura de cada peça = K x proporção^-0,35: a garrafa fica mais alta que a caneca, sem virar um poste
        // ao lado da mochila. K é o maior valor em que todas cabem na largura.
        $cortes = array_map(static fn ($src) => self::recorte($src), $fontes);
        $larguras = array_sum(array_map(static fn ($c) => ($c[2] / $c[3]) ** 0.65, $cortes));
        $k = min(($L - 2 * $margem - ($n + 1) * $vao) / $larguras, $maxH);
        $pecas  = [];
        foreach ($fontes as $i => $src) {
            [$x, $y, $w, $h] = $cortes[$i];
            $esc = min($k * ($w / $h) ** -0.35 / $h, $maxH / $h, 620 / $w, 1.6);
            $pecas[] = [$src, $x, $y, $w, $h, max(1, (int) round($w * $esc)), max(1, (int) round($h * $esc))];
        }
        // a sobra vira espaço igual entre todas
        $soma = array_sum(array_column($pecas, 5));
        $vao  = (int) (($L - 2 * $margem - $soma) / ($n + 1));
        $maior = max(array_column($pecas, 6));
        $chao  = (int) (($A + $maior) / 2);
        $cx = $margem + $vao;
        foreach ($pecas as [$src, $x, $y, $w, $h, $dw, $dh]) {
            $red = imagecreatetruecolor($dw, $dh);
            imagefill($red, 0, 0, (int) imagecolorallocate($red, 255, 255, 255));
            imagecopyresampled($red, $src, 0, 0, $x, $y, $dw, $dh, $w, $h);
            imagefilter($red, IMG_FILTER_BRIGHTNESS, 255 - self::BRANCO);
            imagelayereffect($dst, IMG_EFFECT_MULTIPLY); // o branco da foto some no fundo
            imagecopy($dst, $red, $cx, $chao - $dh, 0, 0, $dw, $dh);
            imagelayereffect($dst, IMG_EFFECT_NORMAL);
            $cx += $dw + $vao;
        }
        return self::salvar($dst, $destino);
    }

    /** Área da foto que tem produto, sem a sobra de branco. @return array{0:int,1:int,2:int,3:int} x, y, largura, altura */
    private static function recorte(GdImage $src): array
    {
        $ow = imagesx($src);
        $oh = imagesy($src);
        $w  = min(240, $ow);
        $h  = max(1, (int) round($oh * $w / $ow));
        $mini = imagecreatetruecolor($w, $h);
        imagefill($mini, 0, 0, 0xFFFFFF);
        imagecopyresampled($mini, $src, 0, 0, 0, 0, $w, $h, $ow, $oh);
        $x1 = $w;
        $y1 = $h;
        $x2 = $y2 = -1;
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($mini, $x, $y);
                if (min(($c >> 16) & 255, ($c >> 8) & 255, $c & 255) < self::BRANCO) {
                    $x1 = min($x1, $x);
                    $x2 = max($x2, $x);
                    $y1 = min($y1, $y);
                    $y2 = max($y2, $y);
                }
            }
        }
        if ($x2 < 0 || ($x2 - $x1) < 3 || ($y2 - $y1) < 3) {
            return [0, 0, $ow, $oh];
        }
        $e  = $ow / $w;
        $rx = max(0, (int) floor(($x1 - 1) * $e));
        $ry = max(0, (int) floor(($y1 - 1) * $e));
        return [$rx, $ry, min($ow - $rx, (int) ceil(($x2 - $x1 + 3) * $e)), min($oh - $ry, (int) ceil(($y2 - $y1 + 3) * $e))];
    }

    private static function abrir(array $p): ?GdImage
    {
        return ImagemLocal::abrir((string) $p['imagem_principal'])
            ?? (!empty($p['imagem_local']) ? ImagemLocal::abrir((string) $p['imagem_local']) : null);
    }

    /** Grava num temporário e troca: ninguém recebe imagem pela metade. */
    private static function salvar(GdImage $img, string $destino): bool
    {
        $tmp = $destino . '.tmp';
        $ok  = imagewebp($img, $tmp, self::QUALIDADE) && (int) @filesize($tmp) > 0 && @rename($tmp, $destino);
        if (!$ok) {
            @unlink($tmp);
        }
        return $ok;
    }

    // ============================================================
    // Registro do que já foi gerado
    // ============================================================

    private static function dirAbs(): string
    {
        return APP_ROOT_PATH() . '/public' . self::DIR_REL;
    }

    private static function existe(string $arq): bool
    {
        return isset(self::registro()[$arq]) && empty(self::registro()[$arq]['erro']) && is_file(self::dirAbs() . '/' . $arq);
    }

    /** @return array<string,array<string,mixed>> */
    private static function registro(): array
    {
        if (self::$registro === null) {
            $j = json_decode((string) @file_get_contents(self::dirAbs() . '/registro.json'), true);
            self::$registro = is_array($j) ? $j : [];
        }
        return self::$registro;
    }

    private static function anotar(string $arq, string $origem, string $alt, bool $ok): void
    {
        self::registro();
        self::$registro[$arq] = ['origem' => md5(self::VERSAO . $origem), 'alt' => $alt] + ($ok ? [] : ['erro' => time()]);
        @file_put_contents(self::dirAbs() . '/registro.json', json_encode(self::$registro, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }
}
