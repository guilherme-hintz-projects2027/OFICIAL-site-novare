<?php
/** /sob-medida-3d/modelos-3d @var array $c conteudo.php */
$categorias = array_values(array_unique(array_column($c['modelos'], 2)));
sort($categorias, SORT_LOCALE_STRING);
$dados = [
    'whatsapp' => whatsappNumero(),
    'saudacao' => sob3d_saudacao(),
    'fotos'    => sob3d_img('img/modelos/{foto}.webp'),
    'lugares'  => $c['lugares'],
    'cores'    => $c['cores'],
    'ingles'   => $c['ingles'],
];
?>
<header class="cabeca faixa"><h1>Modelos 3D prontos para imprimir</h1><p class="guia">Peças que já estão modeladas. Escolha uma, diga a cor e a quantidade e peça o orçamento.</p></header>

<div class="filtros faixa">
    <label class="busca"><?= sob3d_icone('busca') ?><input type="search" id="busca-modelo" placeholder="Buscar modelo" aria-label="Buscar modelo" autocomplete="off"></label>
    <div class="fichas" id="fichas" role="group" aria-label="Categoria"><button type="button" aria-pressed="true">Todos</button><?php foreach ($categorias as $cat): ?><button type="button" aria-pressed="false"><?= e($cat) ?></button><?php endforeach; ?></div>
</div>
<div class="linha-conta faixa"><p id="conta" role="status"><?= count($c['modelos']) ?> modelos</p><label class="ordem">Ordenar por<select id="ordem" autocomplete="off"><option value="destaque">Destaques</option><option value="az">Ordem alfabética, A a Z</option><option value="za">Ordem alfabética, Z a A</option></select></label></div>

<ul class="grade faixa" id="grade-modelos">
    <?php foreach ($c['modelos'] as $i => [$slug, $nome, $categoria, $uso, $lugares]): $lugar = strtok($lugares, ' '); ?>
    <li data-categoria="<?= e($categoria) ?>"><a class="cartao" href="#modelo-<?= e($slug) ?>" data-lugares="<?= e($lugares) ?>"><img src="<?= sob3d_img('img/modelos/' . $slug . '-capa.webp') ?>" alt="<?= e($nome . ' ' . $c['lugares'][$lugar]) ?>" width="576" height="576"<?= $i > 3 ? ' loading="lazy"' : '' ?>><span><b><?= e($nome) ?></b><small><?= e($uso) ?></small><i>Quero este</i></span></a></li>
    <?php endforeach; ?>
</ul>

<section class="acervos" id="acervos-externos" aria-labelledby="t-acervos"><div class="faixa">
    <div class="acervos-topo"><h2 id="t-acervos">Não achou aqui? Procure lá fora</h2><p id="termo-fora">Digite o que procura no campo de busca lá em cima e os botões já levam o termo.</p></div>
    <div class="acervos-grade">
        <ul id="acervos">
            <?php foreach ($c['acervos'] as [$nome, $endereco, $texto]): ?>
            <li><a href="<?= e(str_replace('%s', rawurlencode('corporate gift'), $endereco)) ?>" data-busca="<?= e($endereco) ?>" target="_blank" rel="noopener nofollow"><b><?= e($nome) ?></b><span><?= e($texto) ?></span><i>Abrir acervo</i></a></li>
            <?php endforeach; ?>
        </ul>
        <div class="traz"><h3>Achou? Mande o link</h3><p>Copie o endereço da página do modelo e cole aqui. Muitos autores não permitem a venda da peça, então a equipe confere a licença antes de passar o valor.</p><form class="ficha" id="form-link" novalidate></form></div>
    </div>
</div></section>

<section class="fecho"><div class="faixa"><div><h2>Prefere uma peça só sua?</h2><p>Descreva o que você imagina. A equipe modela do zero e você aprova antes.</p></div><?= sob3d_zap('Descrever a peça', 'e procuro um modelo que não está na lista. Vou explicar aqui.', 'peca-exclusiva') ?></div></section>

<dialog class="monta" id="monta" aria-labelledby="monta-titulo"><div class="monta-grade">
    <div class="monta-ver"><div id="monta-fotos"></div><div class="palco" id="palco"></div><small>Arraste para girar</small><div class="tiras" id="tiras" role="group" aria-label="Fotos da peça"></div><p class="ilustra">Imagens ilustrativas</p></div>
    <form class="ficha" id="form-monta" novalidate></form>
    <button type="button" class="fecha" data-fecha aria-label="Fechar"><?= sob3d_icone('fechar') ?></button>
</div></dialog>

<template id="icone-whats"><?= sob3d_icone('whatsapp') ?></template>
<script type="application/json" id="dados-3d"><?= json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
