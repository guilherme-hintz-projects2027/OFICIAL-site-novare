<?php /** /sob-medida-3d @var array $c conteudo.php */ ?>
<section class="abre faixa">
    <div class="abre-texto">
        <h1>Impressão 3D sob medida, com acabamento de vitrine</h1>
        <p class="guia">Brindes, peças e miniaturas com a cara da sua empresa. Escolha um modelo pronto ou conte a ideia, e a Novare responde com material, cor e orçamento pelo WhatsApp.</p>
        <div class="acoes"><?= sob3d_zap('Pedir orçamento', 'e quero um orçamento de impressão 3D.', 'inicio') ?><a class="bt bt-linha" href="/sob-medida-3d/modelos-3d"><span>Ver modelos prontos</span><?= sob3d_icone('seta') ?></a></div>
        <ul class="fatos"><li><b>Para todo o Brasil</b>Do seu escritório ao endereço da equipe</li><li><b>Nada sem aprovação</b>A produção começa depois do seu ok</li><li><b>Gente do outro lado</b>Atendimento direto pelo WhatsApp</li></ul>
    </div>
    <div class="quadro"><video autoplay muted loop playsinline poster="<?= sob3d_img('img/home/impressao-capa.webp') ?>" width="720" height="900" aria-label="Impressora 3D produzindo o logo da Novare Brindes camada por camada"><source src="<?= sob3d_img('video/impressao-3d-novare.mp4') ?>" type="video/mp4"></video></div>
</section>

<section class="passos faixa" aria-labelledby="t-passos">
    <h2 id="t-passos">Camada por camada, até chegar em você</h2>
    <ol>
        <?php foreach ($c['passos'] as $i => [$titulo, $texto]): ?>
        <li><span class="camadas" aria-hidden="true"><?php for ($k = 0; $k < 4; $k++): ?><i<?= $k <= $i ? ' class="on"' : '' ?>></i><?php endfor; ?></span><h3><?= e($titulo) ?></h3><p><?= e($texto) ?></p></li>
        <?php endforeach; ?>
    </ol>
</section>

<section class="caminhos faixa" aria-labelledby="t-caminhos">
    <h2 id="t-caminhos">Dois jeitos de começar</h2>
    <div class="par">
        <article><div class="arco"><img src="<?= sob3d_img('img/home/modelos-prontos.webp') ?>" alt="Mesa de impressão com engrenagem, vaso, suporte e porta canetas impressos em azul" width="1200" height="800" loading="lazy"></div><h3>Quero um modelo pronto</h3><p>Escolha a peça, a cor e a quantidade. O pedido segue preenchido para o WhatsApp.</p><a class="bt bt-cheio" href="/sob-medida-3d/modelos-3d"><span>Escolher modelo</span><?= sob3d_icone('seta') ?></a></article>
        <article><div class="corte"><img src="<?= sob3d_img('img/home/ideia-vira-peca.webp') ?>" alt="O mesmo vaso em três etapas: desenho no papel, malha 3D e peça impressa" width="1200" height="800" loading="lazy"></div><h3>Tenho uma ideia</h3><p>Conte o que você imagina, o uso e o tamanho. A equipe desenha a peça e você aprova.</p><?= sob3d_zap('Contar minha ideia', 'e quero transformar uma ideia em peça 3D. Vou explicar aqui.', 'ideia', 'bt bt-linha') ?></article>
    </div>
</section>

<section class="confere"><div class="faixa">
    <img src="<?= sob3d_img('img/home/conferencia-de-medidas.webp') ?>" alt="Paquímetro digital medindo uma engrenagem azul impressa em 3D" width="1200" height="900" loading="lazy">
    <div>
        <h2>Nada é impresso sem o seu ok</h2>
        <p>Peça sob medida não tem segunda chance barata. Por isso a conversa vem antes da máquina.</p>
        <ul><li><b>O material</b>Decoração, uso diário e esforço pedem materiais diferentes. A equipe indica o certo.</li><li><b>A medida</b>Você confirma o tamanho final em milímetros, ainda mais se a peça encaixa em outra.</li><li><b>A arte</b>Frase, logo e cor passam pela sua aprovação.</li></ul>
    </div>
</div></section>

<?php if ($c['marcas']): ?>
<section class="marcas" aria-labelledby="t-marcas"><div class="faixa">
    <h2 id="t-marcas">Quem conta com a Novare</h2>
    <ul>
        <?php foreach ($c['marcas'] as [$nome, $logo, $larg, $alt]): ?>
        <li><?php if ($logo): ?><img<?= $larg < $alt * 2 ? ' class="alto"' : '' ?> src="<?= sob3d_img('img/marcas/' . $logo) ?>" alt="<?= e($nome) ?>" width="<?= $larg ?>" height="<?= $alt ?>" loading="lazy"><?php else: ?><b><?= e($nome) ?></b><?php endif; ?></li>
        <?php endforeach; ?>
    </ul>
</div></section>
<?php endif; ?>

<?php if ($c['avaliacoes']): ?>
<section class="falas faixa" aria-labelledby="t-falas">
    <h2 id="t-falas">O que nossos clientes dizem</h2>
    <div class="trilho" id="trilho-falas" tabindex="0" aria-label="Avaliações">
        <?php foreach ($c['avaliacoes'] as $a): ?>
        <article class="fala"><header><i aria-hidden="true"><?= e(mb_substr($a['nome'], 0, 1)) ?></i><div><b><?= e($a['nome']) ?></b><small><?= e($a['cargo'] ?? '') ?></small></div></header><p class="nota"><span class="estrelas" role="img" aria-label="5 estrelas">★★★★★</span><small><?= e($a['tempo'] ?? '') ?></small></p><p><?= e($a['texto']) ?></p></article>
        <?php endforeach; ?>
    </div>
    <div class="setas"><button type="button" data-rola="-1" aria-label="Avaliações anteriores"><?= sob3d_icone('volta') ?></button><a class="bt bt-linha" href="https://www.google.com/search?q=Novare+Brindes+Corporativos+avalia%C3%A7%C3%B5es" target="_blank" rel="noopener">Ver avaliações no Google</a><button type="button" data-rola="1" aria-label="Próximas avaliações"><?= sob3d_icone('seta') ?></button></div>
</section>
<?php endif; ?>

<section class="duvidas faixa" aria-labelledby="t-duvidas">
    <h2 id="t-duvidas">Perguntas de quem vai imprimir pela primeira vez</h2>
    <div>
        <?php foreach ($c['faq'] as $i => $f): ?>
        <details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($f['pergunta']) ?></summary><p><?= e($f['resposta']) ?></p></details>
        <?php endforeach; ?>
    </div>
</section>

<section class="fecho"><div class="faixa"><div><h2>Vamos tirar a sua peça do papel?</h2><p>Chame a equipe, diga o que precisa e a quantidade. O orçamento volta na mesma conversa.</p></div><?= sob3d_zap('Pedir orçamento', 'e quero um orçamento de impressão 3D.', 'fim') ?></div></section>
