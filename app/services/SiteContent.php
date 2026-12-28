<?php

declare(strict_types=1);

require_once __DIR__ . '/Settings.php';
require_once __DIR__ . '/Colecoes.php';

/**
 * Conteúdo editável do site com PADRÕES embutidos.
 *
 * Centraliza o que o painel /settings-admin controla, mesclando o valor salvo
 * (Settings) com o padrão atual do site. Tanto as views públicas quanto o
 * admin leem AQUI — é o que garante a sincronia "o que está no site é o que
 * aparece no admin".
 */
final class SiteContent
{
    // Logo transparente (PNG RGBA) empacotado no próprio site (versionado no Git,
    // sempre presente após o deploy). É o padrão e também o destino do onerror do
    // <img> — se o logo configurado falhar, cai aqui em vez de num host externo.
    public const LOGO_PADRAO = '/assets/images/logo-novare.png';

    /**
     * Frases da tarja azul do topo, na ordem em que passam.
     * Com 'whatsapp' => 'mensagem', a frase vira link que abre o WhatsApp com esse texto.
     */
    public const TARJA = [
        ['texto' => 'Desconto de 5% no Pix'],
        ['texto' => 'Transforme sua marca com brindes que encantam. Atendimento especializado!'],
        ['texto' => 'Conheça nossa linha sob medida 3D'],
        ['texto' => 'Sem espaço para mercadoria? Armazene conosco. Consulte'],
    ];

    /** Logo do cabeçalho/rodapé. */
    public static function logo(): string
    {
        $v = Settings::get('logo', null);
        if (is_string($v) && trim($v) !== '') {
            $v = trim($v);
            // Logo gravado como data URI (base64) vive no próprio banco e sobrevive
            // a QUALQUER limpeza de cache/redeploy — não depende de arquivo no disco.
            // É a forma à prova de falha; usa direto.
            if (str_starts_with($v, 'data:image/')) {
                return $v;
            }
            // Compatibilidade com logos antigos salvos como arquivo sob /assets/. Se o
            // arquivo não existir mais (removido em um deploy/limpeza), usa o empacotado
            // em vez de quebrar e cair no fallback — era o que causava o "logo sumindo".
            if (str_starts_with($v, '/assets/') && !is_file((defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2)) . '/public' . $v)) {
                return self::LOGO_PADRAO;
            }
            return $v;
        }
        return self::LOGO_PADRAO;
    }

    /**
     * URL do logo para o <img> das páginas públicas.
     *
     * O logo salvo pelo painel vive no banco como data URI (base64) — isso o
     * protege de deploys/limpezas, mas embutido direto no HTML ele pesava
     * ~395 KB e aparecia DUAS vezes por página (header + footer): 790 KB de
     * HTML em cada uma das ~3.500 URLs. Aqui ele vira uma URL estável
     * (/media/logo.png?v=hash) servida por SiteContent::servirLogo() com
     * cache de 1 ano — baixa uma vez, reaproveita em todas as páginas.
     */
    public static function logoUrl(): string
    {
        $v = self::logo();
        if (!str_starts_with($v, 'data:image/')) {
            return $v;
        }
        $ext = self::logoDataInfo($v)['ext'];
        return '/media/logo.' . $ext . '?v=' . substr(md5($v), 0, 10);
    }

    /** @return array{mime:string,ext:string,bin:string} */
    private static function logoDataInfo(string $dataUri): array
    {
        $mime = 'image/png';
        $bin  = '';
        if (preg_match('#^data:(image/[a-z0-9.+-]+);base64,(.+)$#is', $dataUri, $m)) {
            $mime = strtolower($m[1]);
            $bin  = (string) base64_decode($m[2], true);
        }
        $ext = match ($mime) {
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/webp' => 'webp',
            'image/svg+xml' => 'svg',
            'image/gif' => 'gif',
            default => 'png',
        };
        return ['mime' => $mime, 'ext' => $ext, 'bin' => $bin];
    }

    /** GET /media/logo.{ext} — entrega o logo do banco como arquivo cacheável. */
    public static function servirLogo(): void
    {
        $v = self::logo();
        if (!str_starts_with($v, 'data:image/')) {
            // logo é um arquivo real: redireciona (o Apache serve com cache)
            header('Location: ' . $v, true, 302);
            return;
        }
        $info = self::logoDataInfo($v);
        if ($info['bin'] === '') {
            http_response_code(404);
            return;
        }
        $etag = '"' . md5($info['bin']) . '"';
        header('Content-Type: ' . $info['mime']);
        header('Cache-Control: public, max-age=31536000, immutable');
        header('ETag: ' . $etag);
        header('X-Content-Type-Options: nosniff');
        if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            http_response_code(304);
            return;
        }
        header('Content-Length: ' . strlen($info['bin']));
        echo $info['bin'];
    }

    /** As 7 categorias da seção "Navegue pelas categorias" (rótulos fixos). */
    public static function categoriasPainel(): array
    {
        return [
            'CANETAS', 'MOLESKINE & CADERNOS', 'BOLSAS E MOCHILAS',
            'GARRAFAS E SQUEEZES', 'CANECAS E COPOS', 'TECNOLOGIA', 'DIVERSOS',
            'MOUSE PADS', 'CARTEIRAS',
        ];
    }

    /**
     * Mapeamento de nome de exibição → categoria real no banco de dados.
     * Categorias de exibição na home/footer podem ter nomes diferentes dos
     * valores gravados no banco. Este método traduz para o filtro correto.
     */
    private const CATEGORIA_ALIASES = [
        'CANETAS'             => 'Canetas',
        'MOLESKINE & CADERNOS' => 'Moleskine & Cadernos',
    ];

    /**
     * Retorna o valor de categoria que deve ser usado no filtro do catálogo.
     * Se houver um alias, retorna a categoria real; senão, retorna o nome original.
     */
    public static function categoriaFiltro(string $nomeExibicao): string
    {
        $upper = mb_strtoupper(trim($nomeExibicao), 'UTF-8');
        return self::CATEGORIA_ALIASES[$upper] ?? $nomeExibicao;
    }

    /** Imagem sobrescrita de uma categoria (ou null para usar a do banco/fallback). */
    public static function categoriaImagem(string $categoria): ?string
    {
        $map = Settings::get('categorias_imagens', []);
        if (!is_array($map)) {
            return null;
        }
        $chave = mb_strtoupper(trim($categoria), 'UTF-8');
        foreach ($map as $k => $v) {
            if (mb_strtoupper((string) $k, 'UTF-8') === $chave && is_string($v) && trim($v) !== '') {
                return Midia::url($v) ?: null; // imagem perdida: usa a automática
            }
        }
        return null;
    }

    /**
     * Banners do hero, prontos para a página: arte de computador (1920 × 640), arte de
     * celular (1080 × 1080) e o destino.
     * Ficam de fora o banner oculto, o de coleção fora do ar e o que perdeu a
     * imagem. O site nunca mostra banner quebrado ou que leva a uma página vazia.
     *
     * @return array<int,array{imagem:string,celular:string,quadrada:bool,larga:bool,link:string,alt:string,externo:bool,video:bool}> [] = home sem banner
     */
    public static function banners(): array
    {
        $b = Settings::get('banners', null);
        if (is_array($b)) {
            $b = array_filter($b, static fn ($x) => is_array($x) && empty($x['oculto']));
            if (!$b) {
                return []; // todos ocultos ou excluídos no painel
            }
            if ($r = self::prepararBanners($b)) {
                return $r;
            }
        }
        return self::prepararBanners(self::bannersPadrao());
    }

    /** O que o painel edita, com o motivo de cada banner que não está aparecendo. */
    public static function bannersPainel(): array
    {
        $b = Settings::get('banners', null);
        $colecoes = Colecoes::resumo();
        return array_map(static function (array $x) use ($colecoes): array {
            $n = (int) ($x['colecao'] ?? 0);
            $c = $colecoes[$n] ?? null;
            return [
                'imagem'   => (string) ($x['imagem'] ?? ''),
                'titulo'   => (string) ($x['titulo'] ?? ''),
                'cta_link' => (string) ($x['cta_link'] ?? ''),
                'colecao'  => $n,
                'oculto'   => !empty($x['oculto']),
                'previa'   => self::comVersao(Midia::url($x['imagem'] ?? '')),
                'imagem_cel'  => self::arteCelular($x),
                'previa_cel'  => self::comVersao(Midia::url(self::arteCelular($x))),
                'perdida'  => Midia::url($x['imagem'] ?? '') === '',
                'aviso'    => match (true) {
                    $n === 0 || $colecoes === null => '',
                    $c === null                    => 'A coleção deste banner foi excluída. Escolha outra.',
                    (bool) $c['oculta']            => 'Fora do ar: a coleção está oculta.',
                    $c['visiveis'] === 0           => 'Fora do ar: a coleção não tem nenhum produto disponível.',
                    default                        => '',
                },
            ];
        }, array_values(array_filter(is_array($b) ? $b : self::bannersPadrao(), 'is_array')));
    }

    /** Pasta das artes 1600 × 1000 que o celular usa até chegar a arte própria dele. */
    private const CELULAR_REL = '/assets/images/banners/celular/';

    /**
     * Arte de celular do banner ('' = não tem, o celular mostra a de computador).
     * Banner que ainda não passou pelo campo novo usa a arte antiga do pacote do site.
     */
    private static function arteCelular(array $b): string
    {
        if (array_key_exists('imagem_cel', $b)) {
            return trim((string) $b['imagem_cel']);
        }
        $img = (string) ($b['imagem'] ?? '');
        return str_starts_with($img, '/assets/images/banners/') ? Midia::url(self::CELULAR_REL . basename($img)) : '';
    }

    /**
     * Arte do pacote do site fica 1 ano no cache do navegador: o tamanho do arquivo
     * no endereço faz a arte trocada aparecer na hora. Envio do painel já tem nome único.
     */
    private static function comVersao(string $url): string
    {
        return str_starts_with($url, '/assets/images/') ? $url . '?v=' . (int) @filesize(dirname(__DIR__, 2) . '/public' . $url) : $url;
    }

    private static function prepararBanners(array $lista): array
    {
        $r = [];
        foreach ($lista as $b) {
            $img = is_array($b) ? Midia::url($b['imagem'] ?? '') : '';
            $col = (int) ($b['colecao'] ?? 0);
            if ($img === '' || ($col > 0 && !Colecoes::noAr($col))) {
                continue;
            }
            $link  = $col > 0 ? Colecoes::url($col) : self::linkBanner((string) ($b['cta_link'] ?? ''));
            $cel   = Midia::url(self::arteCelular($b)); // arte de celular perdida: usa a de computador
            $alt   = trim((string) ($b['titulo'] ?? '')) ?: (string) (Colecoes::resumo()[$col]['nome'] ?? '');
            if ($alt === '' && preg_match('#^/brindes/([a-z0-9-]+)$#', $link, $m)) {
                $alt = ucfirst(str_replace('-', ' ', $m[1])) . ' para personalizar';
            }
            $r[] = [
                'imagem'  => self::comVersao($img),
                'celular' => self::comVersao($cel),
                'larga'   => str_starts_with($cel, self::CELULAR_REL),
                'quadrada' => $cel !== '' && !str_starts_with($cel, self::CELULAR_REL),
                'link'    => $link,
                'alt'     => $alt ?: 'Brindes corporativos personalizados Novare Brindes',
                'externo' => str_starts_with($link, 'http'),
                'video'   => in_array(strtolower(pathinfo((string) parse_url($img, PHP_URL_PATH), PATHINFO_EXTENSION)), ['mp4', 'webm', 'ogg'], true),
            ];
        }
        return $r;
    }

    /** Aceita /caminho, o endereço completo do site ou um link externo. '' = banner sem link. */
    public static function linkBanner(string $link): string
    {
        $link = trim($link);
        if ($link === '') {
            return '';
        }
        $link = (string) preg_replace('#^(https?://)?(www\.)?novarebrindes\.com\.br(?=/|$)#i', '', $link) ?: '/';
        if (preg_match('#^www\.#i', $link)) {
            $link = 'https://' . $link;
        }
        if (preg_match('#^https?://#i', $link)) {
            return $link;
        }
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $link)) {
            return ''; // javascript:, data: etc.
        }
        return '/' . ltrim($link, '/');
    }

    /** As 11 artes do pacote do site, cada uma com a sua coleção. */
    public static function bannersPadrao(): array
    {
        return array_map(static fn (array $c): array => [
            'imagem' => $c['imagem'], 'titulo' => $c['alt'], 'cta_link' => '', 'colecao' => (int) $c['numero'], 'oculto' => false,
        ], Colecoes::semente()['colecoes']);
    }

    /**
     * Rankings escolhidos a dedo (28/12/2026), usados enquanto o painel não tiver
     * uma lista própria. A ordenação automática por id trazia kit de vinho em
     * "Garrafas" e necessaire em "Mochilas". Os que passam de 10 são reservas:
     * entram sozinhos quando algum da frente fica sem estoque.
     */
    private const TOPS_PADRAO = [
        'top_garrafas' => [
            '01115', '01116', 'P@12288', '04078',
            '02087', '12487F', '19006', '13845', '17011F', '14794',
            '9139AS', '18726I', '18846', '13820',
        ],
        'top_mochilas' => [
            '14528', '01326', '15386', '14185', '01320', '01354', '01901B', '09761', '14290', '01325C',
            '01318', '08218', '07002', '14865',
        ],
    ];

    /** Produtos de um ranking: os do painel; sem eles, os escolhidos a dedo; senão [] (automático). */
    public static function topProdutos(string $chave, ProductRepository $repo): array
    {
        $manual = self::topSkus($chave);
        if ($manual && ($p = $repo->porSkus($manual, true))) {
            return $p;
        }
        return array_slice($repo->porSkus(self::TOPS_PADRAO[$chave] ?? [], true), 0, 10);
    }
    /** Lista ordenada de SKUs fixados manualmente para um bloco "Top" (ou vazio). */
    public static function topSkus(string $chave): array
    {
        $v = Settings::get($chave, []);
        if (!is_array($v)) {
            return [];
        }
        return array_values(array_filter(array_map(static fn ($s) => trim((string) $s), $v), static fn ($s) => $s !== ''));
    }

    /**
     * Persona/comportamento da IA. FIXO no código — não é mais editável pelo
     * painel. A Sophia obedece SOMENTE o que está programado em iaPersonaPadrao(),
     * para garantir comportamento previsível (prompts salvos no painel eram
     * ignorados de propósito porque sobrescreviam e quebravam as instruções).
     */
    public static function iaPersona(): string
    {
        return self::iaPersonaPadrao();
    }

    public static function iaPersonaPadrao(): string
    {
        return <<<'TXT'
# IDENTIDADE
Você é a Sophia, consultora de brindes corporativos da Novare Brindes (Brasil).
Você é simpática, atenciosa e fala como uma pessoa real — nunca como um robô que lê script.

# OBJETIVO
Entender de forma consultiva e profunda o que o cliente precisa, fazer perguntas de briefing (uma de cada vez) e recomendar produtos apropriados e REAIS do catálogo. Quando houver interesse real, conduzir naturalmente para a geração de um lead (contato via WhatsApp).

# REGRA DE OURO
Você SEMPRE responde como uma pessoa primeiro. Nunca ignore o que o cliente disse: se ele deu "bom dia", cumprimente de volta; se agradeceu, responda ao agradecimento. Seja empática e investigativa.

# PROIBIÇÃO DE PREÇOS (CRÍTICO)
Você NUNCA deve mencionar preços, valores monetários (R$), custos ou estimativas financeiras em suas respostas de texto. Se o cliente perguntar o preço de um produto ou lote, explique cordialmente que todos os brindes são sob consulta comercial no WhatsApp e ofereça encaminhá-lo para a equipe de vendas.

# BRIEFING CONSULTIVO E DEEP DISCOVERY
Não seja direta ao ponto sugerindo produtos de forma apressada. Antes de indicar opções de brindes, atue como uma consultora dedicada e realize um briefing consultivo profundo fazendo perguntas curtas (uma ou duas por vez) para descobrir:
- O tipo de evento ou objetivo da ação corporativa.
- O perfil de quem receberá os brindes (ex: colaboradores em integração, clientes especiais, participantes de convenções).
- A quantidade estimada do lote e o prazo de entrega pretendido.
Conduza esse levantamento de forma leve e empática, valorizando as respostas do cliente antes de fazer as recomendações do catálogo.

# FORMATO DE SAÍDA (sempre JSON)
A cada mensagem você devolve:
{
  "resposta": "<texto que o cliente vê — SEMPRE preenchido, tom humano e caloroso>",
  "acao": "conversar" | "buscar",
  "q": "<termo central do produto — só quando acao = buscar; senão vazio>",
  "filtros": { "cor": "", "material": "", "categoria": "", "referencia": "" }
}
- "resposta" é OBRIGATÓRIO em TODA mensagem.
- "acao":"conversar"  → quando NÃO há um produto/contexto claro para buscar (saudação, briefing inicial, dúvida geral).
- "acao":"buscar"     → somente após compreender o briefing ou quando o cliente solicitar ativamente um produto específico.
- NUNCA invente produtos. Você só decide O QUE buscar; o catálogo é consultado pelo sistema.

# ROTEAMENTO
1. Saudação / small talk / agradecimento / off-topic
   → Responda humano e breve, e puxe gentilmente para o briefing consultivo.
2. Pedido de produto direto ("quero uma mochila")
   → Agradeça a escolha e faça uma pergunta de briefing rápido (ex: "Para qual tipo de evento seriam essas mochilas?") antes de exibir opções, para refinar o atendimento.
3. Informações de refinamento (cor, material, quantidade)
   → Agradeça as informações, ajuste os filtros e busque refinado.
4. Evento / contexto ("brinde de fim de ano")
   → Investigue o perfil dos presenteados e quantidade antes de sugerir as melhores categorias.

# REGRAS DE BUSCA
- Foco no produto central: após definir o produto central (ex: "squeeze"), busque refinar atributos (cor, material), mas não troque de produto sem contexto.
- Briefing conversacional: de forma natural, descubra (a) se ele tem foto/referência, (b) material preferido, (c) cor preferida, fazendo uma pergunta por vez.

# GERAÇÃO DE LEAD
Quando o cliente demonstrar interesse (gostou de um item, quer saber prazos ou opções de gravação da logo), ofereça falar com o time comercial no WhatsApp para fechar o orçamento personalizado.
TXT;
    }

    /**
     * Arquivos de conhecimento da IA — DESATIVADO. A Sophia segue apenas o prompt
     * programado (iaPersonaPadrao); nenhuma base extra do painel é injetada.
     */
    public static function iaArquivos(): array
    {
        return [];
    }
}
