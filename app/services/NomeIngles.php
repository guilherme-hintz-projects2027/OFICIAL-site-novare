<?php

declare(strict_types=1);

/**
 * Nome de produto em inglês, por regra e vocabulário (app/config/idiomas/en-produtos.php).
 *
 * Os nomes da XBZ seguem sempre a mesma forma: núcleo + qualidades + medida + "c/ algo".
 * "Garrafa Térmica Inox 500ml C/ Capa" vira "Stainless Steel Insulated Bottle 500ml with Cover".
 * Não depende de serviço externo e cobre produto novo na hora. Se sobrar uma palavra
 * desconhecida devolve null, e aí vale a tradução automática ou o nome em português.
 */
final class NomeIngles
{
    private const LIGACOES = ['com' => 'with', 'sem' => 'without', 'para' => 'for', 'e' => 'and', 'ou' => 'or', 'na' => 'in a', 'no' => 'in a', '+' => '+'];
    private const MUDAS    = ['de', 'do', 'da', 'dos', 'das', 'em', 'a', 'o', 'via', 'por'];
    private const TAMANHOS = ['pp' => 'XS', 'p' => 'S', 'm' => 'M', 'g' => 'L', 'gg' => 'XL'];

    /** @var array<string,array{0:string,1:string}>|null termo => [tipo K|N|A, inglês] */
    private static ?array $voc = null;
    private static int $maior = 1;

    public static function traduzir(string $nome): ?string
    {
        $t = self::fichas($nome);
        if (!$t) {
            return null;
        }
        // separa nas ligações: [ligação, fichas]
        $blocos = [['', []]];
        foreach ($t as $w) {
            if (isset(self::LIGACOES[$w]) && !($w === 'para' && !$blocos[count($blocos) - 1][1])) {
                $blocos[] = [$w, []];
            } else {
                $blocos[count($blocos) - 1][1][] = $w;
            }
        }
        $saida = '';
        $kit   = '';
        foreach ($blocos as $i => [$lig, $fichas]) {
            if (!$fichas) {
                continue;
            }
            $r = self::bloco($fichas, $lig !== '' && $lig !== 'e');
            if ($r === null) {
                return null;
            }
            // "Kit caneta e lapiseira": o "Set" espera a lista acabar
            $segue = ($blocos[$i + 1][0] ?? '') === 'e';
            if ($r['kit'] !== '' && $segue && $r['antes'] !== '') {
                $kit = $r['kit'] . $r['depois'];
                $texto = $r['antes'];
            } else {
                $texto = trim($r['antes'] . ' ' . $r['nucleo'] . $r['depois']);
            }
            $saida .= ($saida === '' ? '' : ' ' . ($lig === '' ? '' : self::LIGACOES[$lig] . ' ')) . $texto;
            if ($kit !== '' && !$segue) {
                $saida .= ' ' . $kit;
                $kit = '';
            }
        }
        $saida = trim((string) preg_replace(['/\s+/', '/\b(\w[\w-]*) \1\b/i', '/in a (\d)/'], [' ', '$1', 'in $1'], $saida));
        return $saida === '' ? null : $saida;
    }

    /** Busca digitada em inglês vira os termos do catálogo: "metal pen" → "metal caneta". */
    public static function paraPortugues(string $busca): string
    {
        static $mapa = null;
        if ($mapa === null) {
            $mapa = ['bottle' => 'garrafa', 'tumbler' => 'copo termico', 'cup' => 'copo', 'glass' => 'copo vidro', 'notebook' => 'caderno', 'journal' => 'caderneta', 'planner' => 'planner',
                'bag' => 'bolsa', 'tote' => 'sacola', 'kit' => 'kit', 'set' => 'kit', 'cap' => 'bone', 'hat' => 'chapeu', 'charger' => 'carregador', 'speaker' => 'caixa som', 'steel' => 'inox', 'insulated' => 'termica'];
            foreach (self::vocabulario() as $pt => [, $en]) {
                $mapa[mb_strtolower($en, 'UTF-8')] ??= strtr($pt, ['semfio' => 'sem fio', '-' => ' ']);
            }
        }
        $p = preg_split('/[^\p{L}\d.\-]+/u', mb_strtolower($busca, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $r = [];
        for ($i = 0, $n = count($p); $i < $n;) {
            for ($k = min(4, $n - $i); $k > 0; $k--) {
                $t = implode(' ', array_slice($p, $i, $k));
                $achou = $mapa[$t] ?? $mapa[(string) preg_replace('/(?<=[a-z])s$/', '', $t)] ?? $mapa[(string) preg_replace('/(?<=ch|sh|ss|x)es$/', '', $t)] ?? null;
                if ($achou !== null) {
                    break;
                }
            }
            if ($achou === null && $i === $n - 1 && strlen($p[$i]) > 2) {
                // última palavra ainda incompleta: "backp" → "backpack"
                $comeca = array_filter(array_keys($mapa), static fn ($k): bool => str_starts_with((string) $k, $p[$i]));
                usort($comeca, static fn ($a, $b): int => strlen((string) $a) <=> strlen((string) $b));
                $r[] = $comeca ? $mapa[$comeca[0]] : $p[$i];
                break;
            }
            $r[] = $achou ?? $p[$i];
            $i += $achou !== null ? $k : 1;
        }
        return implode(' ', $r);
    }

    /** @return string[] palavras normalizadas */
    private static function fichas(string $nome): array
    {
        $n = mb_strtolower(ProductMapper::normalizar($nome), 'UTF-8');
        $n = strtr((string) preg_replace('~(\d)\s*\*\s*(\d)~', '$1x$2', $n), ['"' => ' ', '“' => ' ', '”' => ' ', '*' => ' ', '×' => 'x', '´' => "'", '`' => "'", '(' => ' ', ')' => ' ', '/pasta' => ' ']);
        $n = (string) preg_replace(
            ['~\bc/\s*~', '~\bp/\s*~', '~\bs/\s*~', '~\bcx\b~', '~\banot\.?(?=\s|$)~', '~\btam\.?\s*(?=(?:pp|p|m|g|gg)\b)~', "~pet's~", "~d'agua~", '~\+\s*\d+d\b~', '~(?<=[a-z])\s*-\s*(?=[a-z])~', '~(\d)\s*[- ]?em\s*[- ]?(\d)~', '~(?<=[a-z])/(?=[a-z])~', '~\bp\. ~', '~(\d)(c|p)/~', '~(\d)\+(?=\s|$)~', '~\bimitacao\b~'],
            ['com ', 'para ', 'sem ', 'caixa', 'anotacoes', 'tamanho ', 'pet', 'd agua', '', ' ', '$1in$2', ' e ', 'para ', '$1 com ', '$1', 'imitacao'],
            $n
        );
        $n = trim((string) preg_replace(['~n/\s*inclusa~', '~\s+~'], ['', ' '], $n));
        // ligação que faz parte do termo não separa a frase
        $n = strtr($n, ['expansivel e dobravel' => 'expansivel-dobravel', 'pvc e pu' => 'pvc-pu', 'algodao e juta' => 'algodao-juta', 'copo ou garrafa' => 'copo-garrafa',
            'sem fio' => 'semfio', 'com fio' => 'comfio', 'para colorir' => 'de colorir', 'pra ' => 'para ', 'suporte para celular' => 'suporte celular',
            'suporte para caneta' => 'porta caneta', 'protetor para camera webcam cover' => 'webcam cover', 'solar de para brisa' => 'solar de parabrisa', 'para anotacoes' => 'anotacoes',
            'para golfe' => 'golfe', 'ninja que gruda na parede' => 'ninja', 'n inclusa' => '', ' c detalhes' => ' com detalhes', 'uma caneta' => 'caneta', 'duas pecas' => '2 pecas', 'confec.' => '', 'para presente' => 'presente']);
        $n = (string) preg_replace(
            ['~^(kit|conjunto) para ~', '~^pacote com (\d+) pecas (\w+)~', '~^(kit .*?) (na|no) (\w+) (\d+) pecas$~'],
            ['$1 ', 'pacote $2 $1 pecas', '$1 $4 pecas $2 $3'],
            (string) preg_replace('~(\d)\s*(pecas?|pcs?)\b~', '$1 pecas', $n)
        );
        // medidas: junta número e unidade, vírgula vira ponto
        $n = (string) preg_replace('~(\d)[.,](\d)~', '$1.$2', $n);
        $n = (string) preg_replace('~(\d)\s*(ml|litros?|lt|l|cm|mm|gb|mah|kg|w|v|oz|m)\b~', '$1$2', $n);
        $n = (string) preg_replace('~(\d)(?:litros?|lt)\b~', '$1l', $n);
        $n = (string) preg_replace('~(\d(?:cm|m|mm)?)\s*x\s*(?=\d)~', '$1x', $n);
        $n = (string) preg_replace('~(\d)(pecas?|pcs?|cores|cor|canetas?|folhas|funcoes|pecas)\b~', '$1 $2', $n);
        $n = (string) preg_replace('~(cm|ml)(com|sem|bambu|poliester|cortica|feltro|couche|plastico)\b~', '$1 $2', $n);
        $n = (string) preg_replace('~^(.*\ba\d)(bambu|cortica|feltro|couche|plastico|poliester)~', '$1 $2', $n);
        $n = (string) preg_replace('~[^a-z0-9.+\' -]|(?<![a-z])-|-(?![a-z])~', ' ', $n);
        $n = (string) preg_replace('~\.(?!\d)~', ' ', $n);
        return array_values(array_filter(explode(' ', $n), static fn ($w) => $w !== '' && $w !== "'"));
    }

    /**
     * Um pedaço sem ligações: núcleo no fim, qualidades antes (a última dita vem primeiro), medida depois.
     * @param string[] $f
     * @return array{antes:string,nucleo:string,depois:string,kit:string}|null
     */
    private static function bloco(array $f, bool $complemento): ?array
    {
        $voc = self::vocabulario();
        $kit = '';
        $nucleo = '';
        $antes = [];
        $depois = [];
        $modo = '';
        $n = count($f);
        for ($i = 0; $i < $n;) {
            $w = $f[$i];
            // número: "5 peças" qualifica o núcleo; "500ml", "A5" e "2027" ficam no fim
            if (preg_match('/^\d+in\d+$/', $w)) {
                $antes[] = str_replace('in', '-in-', $w);
                $i++;
                continue;
            }
            if (preg_match('/^\d/', $w) || preg_match('/^[ab]\d$/', $w)) {
                $prox = $f[$i + 1] ?? '';
                if (ctype_digit($w) && ($voc[$prox][0] ?? '') === 'N') {
                    $en = $voc[$prox][1];
                    $i += 2;
                    if ($complemento && $nucleo === '' && !$antes) {
                        $nucleo = $w . ' ' . ((int) $w === 1 ? $en : self::plural($en));
                    } elseif (in_array($prox, ['metro', 'metros'], true)) {
                        $depois[] = $w . ' m';
                    } else {
                        $antes[] = $w . '-' . self::singular($en);
                    }
                    continue;
                }
                $depois[] = preg_match('/^\d+(\.\d+)?(l|w|v|d|mah|gb)$/', $w) ? (str_ends_with($w, 'mah') ? str_replace(['.', 'mah'], [',', 'mAh'], $w) : strtoupper($w)) : (preg_match('/^[ab]\d$/', $w) ? strtoupper($w) : $w);
                $i++;
                continue;
            }
            // código de modelo: T62, IDW26, V8, P2, UPF50
            if (preg_match('/^(?!2in|3in)[a-z]{1,4}\d+$/', $w)) {
                $depois[] = strtoupper($w);
                $i++;
                continue;
            }
            if (in_array($w, ['g', 'gg', 'pp'], true) && $i === $n - 1) {
                $depois[] = 'Size ' . self::TAMANHOS[$w];
                $i++;
                continue;
            }
            if ($w === 'tamanho' && isset(self::TAMANHOS[$f[$i + 1] ?? ''])) {
                $depois[] = 'Size ' . self::TAMANHOS[$f[$i + 1]];
                $i += 2;
                continue;
            }
            if ($w === 'letra' && strlen($f[$i + 1] ?? '') === 1) {
                $depois[] = 'Letter ' . strtoupper($f[$i + 1]);
                $i += 2;
                continue;
            }
            if ($w === 'formato' || $w === 'tipo') {
                $modo = $w === 'formato' ? '-Shaped' : '-Style';
                $i++;
                continue;
            }
            // o termo mais longo que o vocabulário conhece
            $achou = null;
            for ($k = min(self::$maior, $n - $i); $k > 0; $k--) {
                $termo = implode(' ', array_slice($f, $i, $k));
                if (isset($voc[$termo])) {
                    $achou = [$voc[$termo], $k];
                    break;
                }
            }
            if ($achou === null) {
                if (in_array($w, self::MUDAS, true)) {
                    $i++;
                    continue;
                }
                return null;
            }
            [[$tipo, $en], $k] = $achou;
            $i += $k;
            if ($modo !== '') {
                $antes[] = str_replace(' ', '-', $en) . $modo;
                $modo = '';
            } elseif ($tipo === 'K' && $kit === '') {
                $kit = $en;
            } elseif ($tipo === 'N' && $nucleo === '' && $kit === '') {
                $nucleo = $en;
            } else {
                $antes[] = $en;
            }
        }
        if ($kit !== '') {
            $nucleo = $kit;
            $antes = array_map(self::singular(...), $antes);
        } elseif ($nucleo === '') {
            if (!$antes) {
                return $depois ? ['antes' => '', 'nucleo' => implode(' ', $depois), 'depois' => '', 'kit' => ''] : null;
            }
            $nucleo = array_shift($antes);
        }
        $antes = array_reverse(array_values(array_unique($antes)));
        // "Eco-Friendly" e "Mini" sempre abrem o nome
        usort($antes, static fn ($a, $b) => self::peso($b) <=> self::peso($a));
        return ['antes' => implode(' ', $antes), 'nucleo' => $nucleo, 'depois' => $depois ? ' ' . implode(' ', $depois) : '', 'kit' => $kit];
    }

    private static function peso(string $q): int
    {
        return match (true) {
            $q === 'Mini' => 3,
            $q === 'Eco-Friendly', $q === 'Premium', $q === 'Executive' => 2,
            (bool) preg_match('/^\d+-/', $q) => 1,
            default => 0,
        };
    }

    /** Dentro de outro nome vai no singular: "100-Chip Poker Set". */
    private static function singular(string $en): string
    {
        return match (true) {
            str_ends_with($en, 'Knives') => substr($en, 0, -3) . 'fe',
            (bool) preg_match('/(ss|us|Glasses|Headphones|Earbuds|Utensils|Cosmetics|Lights|Compass|Notes|s\')$/', $en) => $en,
            (bool) preg_match('/(ch|sh|x)es$/', $en) => substr($en, 0, -2),
            default => (string) preg_replace('/(?<=[a-z])s$/', '', $en),
        };
    }

    private static function plural(string $en): string
    {
        return match (true) {
            str_ends_with($en, 's'), str_ends_with($en, 'LED') => $en,
            str_ends_with($en, 'y') && !preg_match('/[aeiou]y$/', $en) => substr($en, 0, -1) . 'ies',
            (bool) preg_match('/(sh|ch|x)$/', $en) => $en . 'es',
            default => $en . 's',
        };
    }

    /** @return array<string,array{0:string,1:string}> */
    private static function vocabulario(): array
    {
        if (self::$voc === null) {
            self::$voc = [];
            $listas = require dirname(__DIR__) . '/config/idiomas/en-produtos.php';
            foreach (['kits' => 'K', 'produtos' => 'N', 'qualidades' => 'A'] as $lista => $tipo) {
                foreach (explode("\n", $listas[$lista]) as $linha) {
                    [$pt, $en] = array_map('trim', explode(' = ', $linha, 2)) + [1 => ''];
                    foreach (array_map('trim', explode(',', $pt)) as $termo) {
                        if ($termo !== '' && $en !== '') {
                            self::$voc[$termo] ??= [$tipo, $en];
                            self::$maior = max(self::$maior, substr_count($termo, ' ') + 1);
                        }
                    }
                }
            }
        }
        return self::$voc;
    }
}
