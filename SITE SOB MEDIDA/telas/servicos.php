<?php /** /sob-medida-3d/servicos @var array $c conteudo.php */ ?>
<header class="cabeca faixa"><h1>Serviços sob medida</h1><p class="guia">Imprimir é só uma parte. A Novare também grava, recorta, modela e monta.</p></header>

<div class="servicos faixa">
    <?php foreach ($c['servicos'] as $i => [$arquivo, $nome, $texto, $uso, $maos]): ?>
    <article class="servico" id="<?= e($arquivo) ?>">
        <img src="<?= sob3d_img('img/servicos/' . $arquivo . '.webp') ?>" alt="<?= e($nome) ?>: exemplo de peça da linha Sob Medida 3D" width="1200" height="900"<?= $i ? ' loading="lazy"' : ' fetchpriority="high"' ?>>
        <div>
            <h2><?= e($nome) ?></h2>
            <p><?= e($texto) ?></p>
            <dl><dt>Para usar em</dt><dd><?= e($uso) ?></dd><dt>Tenha em mãos</dt><dd><?= e($maos) ?></dd></dl>
            <?= sob3d_zap('Pedir orçamento', 'e quero um orçamento de ' . $nome . '.', 'servico-' . $arquivo, 'bt bt-linha') ?>
        </div>
    </article>
    <?php endforeach; ?>
</div>

<section class="fecho"><div class="faixa"><div><h2>Precisa de algo fora da lista?</h2><p>Descreva a peça e o uso. A equipe diz se dá para fazer e por qual caminho.</p></div><?= sob3d_zap('Descrever minha peça', 'e preciso de um serviço que não está na lista. Vou explicar aqui.', 'fora-da-lista') ?></div></section>
