<?php
/**
 * Tarja azul do topo: frases em slide, uma por vez, em caixa alta. Fica fixa no alto durante a rolagem.
 * As frases ficam em SiteContent::TARJA. Sem JavaScript aparece só a primeira.
 * O slide roda em novare.js ([data-tarja]). À direita, o botão de idioma (Idioma.php):
 * é um formulário, funciona sem JavaScript e não cria endereço novo para o Google.
 */
?>
<style>
    /* z-index acima das sugestões da busca (60): ao rolar, elas passam por baixo da tarja */
    .tarja { position: sticky; top: 0; z-index: 70; background: #006590; color: #fff; font-size: 12px; line-height: 16px; font-weight: 600; letter-spacing: .025em; }
    /* o menu também é fixo: para logo abaixo da tarja. novare.js mede a altura real em --tarja */
    .menu-topo { top: var(--tarja, 32px); }
    .tarja-linha { max-width: 80rem; margin: 0 auto; padding: 4px 24px; min-height: 32px; display: flex; align-items: center; gap: 12px; }
    /* todas as frases na mesma célula: a altura é a da maior e a página não pula na troca */
    .tarja-frases { flex: 1 1 0; min-width: 0; display: grid; overflow: hidden; margin: 0; padding: 0; list-style: none; text-align: center; text-transform: uppercase; }
    .tarja-frases li { grid-area: 1 / 1; align-self: center; visibility: hidden; opacity: 0; transform: translateX(100%); transition: transform .5s ease, opacity .5s ease, visibility 0s linear .5s; }
    .tarja-frases li.saiu { transform: translateX(-100%); }
    .tarja-frases li.ativa { visibility: visible; opacity: 1; transform: none; transition-delay: 0s; }
    .tarja-frases a { text-decoration: underline; text-underline-offset: 2px; }
    .idioma { flex: none; display: flex; align-items: center; gap: 2px; margin: 0; }
    .idioma button { display: flex; align-items: center; gap: 5px; min-height: 24px; padding: 3px 6px; border: 0; border-radius: 4px; background: transparent; color: #fff; font: inherit; line-height: 1; cursor: pointer; opacity: .7; transition: opacity .2s, background-color .2s; }
    .idioma button:hover, .idioma button[aria-pressed="true"] { opacity: 1; }
    .idioma button[aria-pressed="true"] { background: rgba(255, 255, 255, .2); }
    .idioma button:focus-visible { outline: 2px solid #fff; outline-offset: 1px; opacity: 1; }
    .idioma svg { width: 20px; height: 14px; border-radius: 2px; display: block; }
    @media (min-width: 768px) { .tarja-linha::before { content: ''; flex: none; width: 112px; } .idioma { width: 112px; justify-content: flex-end; } }
    @media (max-width: 767px) { .idioma span { display: none; } .idioma button { padding: 5px; } }
    @media (max-width: 767px) { .menu-topo { top: var(--tarja, 36px); } .tarja { font-size: 11px; line-height: 14px; } .tarja-linha { padding: 4px 16px; } }
    @media (prefers-reduced-motion: reduce) { .tarja-frases li, .tarja-frases li.saiu { transform: none; transition: none; } }
</style>
<div class="tarja">
    <div class="tarja-linha">
        <ul class="tarja-frases" data-tarja aria-label="Avisos">
            <?php foreach (SiteContent::TARJA as $i => $f): ?>
                <li<?= $i === 0 ? ' class="ativa"' : ' aria-hidden="true"' ?>><?php if (!empty($f['whatsapp'])): ?><a id="whats-tarja" href="<?= e(whatsappLink($f['whatsapp'])) ?>" target="_blank" rel="noopener"><?= e($f['texto']) ?></a><?php else: ?><?= e($f['texto']) ?><?php endif; ?></li>
            <?php endforeach; ?>
        </ul>
        <form class="idioma" method="post" action="<?= url('/idioma') ?>" aria-label="Idioma" data-idioma>
            <input type="hidden" name="voltar" value="<?= e((string) ($_SERVER['REQUEST_URI'] ?? '/')) ?>">
            <button type="submit" name="lang" value="pt" lang="pt-BR" title="Português" aria-label="Português" aria-pressed="<?= Idioma::ingles() ? 'false' : 'true' ?>">
                <svg viewBox="0 0 20 14" aria-hidden="true"><path fill="#009739" d="M0 0h20v14H0z"/><path fill="#fedd00" d="M10 1.7 18 7l-8 5.3L2 7z"/><circle cx="10" cy="7" r="3.1" fill="#012169"/><path d="M7.1 6.2c2-.3 4.300.3 5.800 1.700" fill="none" stroke="#fff" stroke-width=".7"/></svg><span>PT</span>
            </button>
            <button type="submit" name="lang" value="en" lang="en" title="English" aria-label="English" aria-pressed="<?= Idioma::ingles() ? 'true' : 'false' ?>">
                <svg viewBox="0 0 20 14" aria-hidden="true"><path fill="#fff" d="M0 0h20v14H0z"/><path stroke="#b31942" stroke-width="1.080" d="M0 .54h20M0 2.690h20M0 4.850h20M0 7h20M0 9.150h20M0 11.310h20M0 13.460h20"/><path fill="#0a3161" d="M0 0h8.600v7.540H0z"/><path stroke="#fff" stroke-width=".8" stroke-linecap="round" stroke-dasharray="0 1.700" d="M.9 1.200h7.500M1.750 2.500h6M.9 3.800h7.500M1.750 5.100h6M.9 6.400h7.500"/></svg><span>EN</span>
            </button>
        </form>
    </div>
</div>
