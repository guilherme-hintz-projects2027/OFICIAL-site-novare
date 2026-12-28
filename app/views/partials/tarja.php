<?php
/**
 * Tarja azul do topo: frases em slide, uma por vez.
 * As frases ficam em SiteContent::TARJA. Sem JavaScript aparece só a primeira.
 * O slide roda em novare.js ([data-tarja]). O botão de idioma, quando existe, fica à direita.
 */
?>
<style>
    .tarja { background: #006590; color: #fff; font-size: 12px; line-height: 16px; font-weight: 600; letter-spacing: .025em; }
    .tarja-linha { max-width: 80rem; margin: 0 auto; padding: 4px 24px; min-height: 32px; display: flex; align-items: center; gap: 12px; }
    /* todas as frases na mesma célula: a altura é a da maior e a página não pula na troca */
    .tarja-frases { flex: 1 1 0; min-width: 0; display: grid; overflow: hidden; margin: 0; padding: 0; list-style: none; text-align: center; }
    .tarja-frases li { grid-area: 1 / 1; align-self: center; visibility: hidden; opacity: 0; transform: translateX(100%); transition: transform .5s ease, opacity .5s ease, visibility 0s linear .5s; }
    .tarja-frases li.saiu { transform: translateX(-100%); }
    .tarja-frases li.ativa { visibility: visible; opacity: 1; transform: none; transition-delay: 0s; }
    .tarja-frases a { text-decoration: underline; text-underline-offset: 2px; }
    @media (max-width: 767px) { .tarja { font-size: 11px; line-height: 14px; } .tarja-linha { padding: 4px 16px; } }
    @media (prefers-reduced-motion: reduce) { .tarja-frases li, .tarja-frases li.saiu { transform: none; transition: none; } }
</style>
<div class="tarja">
    <div class="tarja-linha">
        <ul class="tarja-frases" data-tarja aria-label="Avisos">
            <?php foreach (SiteContent::TARJA as $i => $f): ?>
                <li<?= $i === 0 ? ' class="ativa"' : ' aria-hidden="true"' ?>><?php if (!empty($f['whatsapp'])): ?><a id="whats-tarja" href="<?= e(whatsappLink($f['whatsapp'])) ?>" target="_blank" rel="noopener"><?= e($f['texto']) ?></a><?php else: ?><?= e($f['texto']) ?><?php endif; ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>
