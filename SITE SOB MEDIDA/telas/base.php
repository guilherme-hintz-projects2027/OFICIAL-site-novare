<?php
/**
 * Estrutura das telas da linha Sob Medida 3D: cabeça de SEO, topo, rodapé e pop up de saída.
 *
 * @var array  $c      conteudo.php
 * @var array  $pagina tela atual (item de $c['telas'])
 * @var string $tela   id da tela atual
 * @var string $corpo  HTML da tela
 */
$titulo    = Seo::title($pagina['title']);
$descricao = Seo::description($pagina['desc']);
$canonica  = Seo::canonical($pagina['url']);
$compartilhar = urlAbsoluta(sob3d_img('img/compartilhar.jpg'));

$migalhas = [['name' => 'Início', 'url' => '/'], ['name' => 'Sob Medida 3D', 'url' => '/sob-medida-3d']];
if ($tela !== 'inicio') {
    $migalhas[] = ['name' => $pagina['menu'], 'url' => $pagina['url']];
}
$schemas = [Seo::schemaBreadcrumb($migalhas)];
if ($tela === 'inicio') {
    $schemas[] = Seo::schemaFaq($c['faq']);
}
if ($tela === 'servicos') {
    foreach ($c['servicos'] as [, $nome, $texto]) {
        $schemas[] = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Service',
            'name'        => $nome,
            'description' => $texto,
            'provider'    => ['@type' => 'Organization', '@id' => Seo::host() . '/#organization', 'name' => 'Novare Brindes', 'url' => Seo::host() . '/'],
            'areaServed'  => ['@type' => 'Country', 'name' => 'Brasil'],
        ];
    }
}
$schemas = array_filter($schemas);

// CNPJ e endereço do rodapé: os mesmos do site. Sem banco, a página sai sem essa linha.
$entidade = Settings::get('seo_entidade', []);
$entidade = is_array($entidade) ? $entidade : [];
$empresa  = array_filter([
    $entidade['razao_social'] ?? '',
    !empty($entidade['cnpj']) ? 'CNPJ ' . $entidade['cnpj'] : '',
    trim(($entidade['endereco'] ?? '') . ' ' . ($entidade['cidade'] ?? '') . (!empty($entidade['uf']) ? ' ' . $entidade['uf'] : '')),
]);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo) ?></title>
    <meta name="description" content="<?= e($descricao) ?>">
    <meta name="robots" content="index,follow,max-image-preview:large,max-snippet:-1,max-video-preview:-1">
    <link rel="canonical" href="<?= e($canonica) ?>">

    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','GTM-TWRJXWFJ');</script>
    <!-- End Google Tag Manager -->

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap">
    <link rel="stylesheet" href="<?= sob3d_arquivo('css/sob-medida.css') ?>">
    <link rel="shortcut icon" href="<?= url('/favicon.ico') ?>" type="image/x-icon">
    <link rel="icon" href="<?= url('/favicon.png') ?>" type="image/png" sizes="48x48">
    <link rel="apple-touch-icon" href="<?= url('/assets/images/favicon.png') ?>" sizes="180x180">
    <meta name="theme-color" content="#001e2f">

    <meta property="og:type" content="website">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:site_name" content="Novare Brindes">
    <meta property="og:url" content="<?= e($canonica) ?>">
    <meta property="og:title" content="<?= e($titulo) ?>">
    <meta property="og:description" content="<?= e($descricao) ?>">
    <meta property="og:image" content="<?= e($compartilhar) ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <?php foreach ($schemas as $s): ?>
    <script type="application/ld+json"><?= json_encode($s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
    <?php endforeach; ?>
    <?php if ($tela === 'modelos-3d'): ?>
    <script type="importmap"><?= json_encode(['imports' => [
        'three'       => sob3d_arquivo('js/vendor/three.module.min.js'),
        'three/orbita' => sob3d_arquivo('js/vendor/OrbitControls.js'),
        'three/caixa' => sob3d_arquivo('js/vendor/RoundedBoxGeometry.js'),
        'sob3d/pecas' => sob3d_arquivo('js/pecas.js'),
        'sob3d/visor' => sob3d_arquivo('js/visor.js'),
    ]], JSON_UNESCAPED_SLASHES) ?></script>
    <?php endif; ?>
    <script src="<?= sob3d_arquivo('js/sob-medida.js') ?>" defer></script>
</head>
<body>
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-TWRJXWFJ" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<a class="pular" href="#conteudo">Ir para o conteúdo</a>

<header class="topo"><div class="faixa">
    <a class="marca" href="/sob-medida-3d" aria-label="Novare Sob Medida 3D, início"><?= sob3d_logo() ?><span>Sob Medida 3D</span></a>
    <button class="menu" type="button" aria-expanded="false" aria-controls="nav"><i></i><i></i><span class="so-leitor">Menu</span></button>
    <nav id="nav" aria-label="Principal">
        <?php foreach ($c['telas'] as $t): ?>
        <a href="<?= e($t['url']) ?>"<?= $t['id'] === $tela ? ' aria-current="page"' : '' ?>><?= e($t['menu']) ?></a>
        <?php endforeach; ?>
        <a href="/brindes">Catálogo de brindes</a>
    </nav>
    <?= sob3d_zap('Entrar em contato', 'e quero falar com a equipe.', 'topo', 'bt bt-claro') ?>
</div></header>

<main id="conteudo" tabindex="-1">
<?= $corpo ?>
</main>

<footer class="rodape"><div class="faixa">
    <div class="colunas">
        <div>
            <a href="/"><?= sob3d_logo() ?></a>
            <p>Seleção sob medida. Elevando o valor e a percepção da sua marca através de brindes personalizados e presentes corporativos desenvolvidos com excelência técnica para sua empresa, do popular ao executivo.</p>
            <strong>Pronto para impressionar?</strong>
        </div>
        <div>
            <h2>Principais categorias</h2>
            <ul>
                <?php foreach (['bolsas-e-mochilas' => 'Mochilas e bolsas personalizadas', 'canetas' => 'Canetas personalizadas', 'garrafas-e-squeezes' => 'Garrafas e squeezes personalizados', 'kits-e-conjuntos' => 'Kits de onboarding', 'cadernos-e-moleskines' => 'Moleskines e cadernos personalizados', 'canecas-e-copos' => 'Canecas personalizadas', 'tecnologia' => 'Brindes de tecnologia'] as $slug => $rotulo): ?>
                <li><a href="<?= e(Seo::urlCategoriaSlug($slug)) ?>"><?= e($rotulo) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <div>
            <h2>Empresa e links</h2>
            <ul>
                <li><a href="/sobre">Nossa história</a></li>
                <li><a href="https://rastreamento.correios.com.br/app/index.php" target="_blank" rel="noopener">Rastrear entrega</a></li>
                <li><a id="whats-3d-rodape-time" href="<?= e(whatsappLink(sob3d_saudacao() . ' e quero falar com a equipe.')) ?>" target="_blank" rel="noopener">Fale com o nosso time</a></li>
                <li><a href="/brindes">Ver todos os produtos</a></li>
                <li><a href="/blog">Blog</a></li>
            </ul>
        </div>
        <div>
            <h2>Contato e briefing</h2>
            <ul>
                <li><a id="whats-3d-rodape-comercial" href="<?= e(whatsappLink(sob3d_saudacao() . ' e quero um orçamento.')) ?>" target="_blank" rel="noopener">WhatsApp comercial</a></li>
                <li>Segunda a sexta, em horário comercial</li>
            </ul>
        </div>
    </div>
    <div class="base">
        <p>© <?= date('Y') ?> Novare Brindes. Todos os direitos reservados. Catálogo consultivo sem vendas online diretas.<?= $empresa ? '<br>' . e(implode(' · ', $empresa)) : '' ?></p>
        <p>Pagamento faturado: Pix, cartão e boleto</p>
    </div>
</div></footer>

<a class="flutua" id="whats-3d-flutuante" href="<?= e(whatsappLink(sob3d_saudacao() . ' e quero um orçamento.')) ?>" target="_blank" rel="noopener" aria-label="Falar no WhatsApp"><?= sob3d_icone('whatsapp') ?></a>

<?php /* Pop up de saída: uma vez por visitante, só no computador (gatilho em sob-medida.js) */ ?>
<dialog class="saida" id="saida" aria-labelledby="saida-titulo"><div class="saida-grade">
    <button type="button" class="fecha" data-fecha aria-label="Fechar"><?= sob3d_icone('fechar') ?></button>
    <img data-src="<?= sob3d_img('img/home/popup-saida.webp') ?>" alt="" width="704" height="960">
    <div class="saida-texto">
        <h2 id="saida-titulo" tabindex="-1" autofocus><span>Não vai</span> <span>embora!</span></h2>
        <p class="saida-pergunta">Ficou na dúvida se dá para imprimir?</p>
        <p>Conte a ideia, o uso e o tamanho. A gente responde com o melhor caminho para a peça.</p>
        <?= sob3d_zap('Chamar no WhatsApp', 'e fiquei na dúvida se dá para imprimir a minha peça. Podem me ajudar?', 'saida') ?>
        <button type="button" class="solto" data-fecha>Não, obrigado</button>
    </div>
    <svg class="saida-desenho" viewBox="0 0 220 220" aria-hidden="true"><g transform="rotate(0 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(30 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(60 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(90 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(120 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(150 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(180 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(210 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(240 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(270 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(300 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(330 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><circle cx="110" cy="110" r="104"/><circle cx="110" cy="110" r="98"/></svg>
</div></dialog>
</body>
</html>
