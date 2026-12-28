<?php
/**
 * Pop up de saída: abre uma única vez por visitante, quando o mouse sai pelo topo da página
 * (fechar a aba, voltar, digitar outro endereço). Celular não tem mouse, então lá não aparece.
 * O gatilho e o "uma vez" ficam em novare.js ([data-saida]). A foto só baixa quando a página
 * já carregou, então não pesa na abertura do site.
 */
?>
<style>
    .saida { width: min(760px, calc(100vw - 32px)); max-width: none; max-height: calc(100vh - 32px); margin: auto; padding: 0; border: 0; border-radius: 22px; background: #fff; color: #00344d; overflow: hidden; }
    .saida::backdrop { background: rgba(0, 66, 116, .8); -webkit-backdrop-filter: blur(7px); backdrop-filter: blur(7px); }
    .saida[open] { animation: saida-entra .35s cubic-bezier(.2, .8, .2, 1); }
    .saida[open]::backdrop { animation: saida-fundo .35s ease; }
    @keyframes saida-entra { from { opacity: 0; transform: translateY(18px) scale(.97); } }
    @keyframes saida-fundo { from { opacity: 0; } }
    .saida-grade { position: relative; overflow: hidden; display: grid; grid-template-columns: 360px 1fr; min-height: 512px; padding: 16px; }
    .saida-foto { width: 100%; height: 100%; min-height: 480px; object-fit: cover; border-radius: 14px; background: #6cc6ee; }
    .saida-texto { position: relative; z-index: 1; display: flex; flex-direction: column; align-items: flex-start; padding: 44px 20px 14px 36px; }
    .saida h2 { margin: 0; font-size: 60px; line-height: .98; font-weight: 900; letter-spacing: -.045em; color: #00344d; }
    .saida h2 span { display: block; }
    .saida h2 span:first-child { color: #24a1e0; }
    .saida-pergunta { margin: 24px 0 0; font-size: 19px; line-height: 1.3; font-weight: 800; }
    .saida-apoio { margin: 4px 0 0; font-size: 16px; line-height: 1.4; }
    .saida-botao { display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; min-height: 54px; margin-top: 22px; padding: 12px 20px; border-radius: 999px; background: #006590; color: #fff; font-size: 14px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; text-decoration: none; transition: background-color .2s; }
    .saida-botao:hover { background: #004c6e; }
    .saida-botao svg { flex: none; width: 21px; height: 21px; fill: currentColor; }
    .saida-certeza { margin: 14px 0 0; font-size: 13px; line-height: 1.45; font-weight: 600; }
    .saida-nao { margin: auto 0 0 -8px; min-height: 40px; padding: 8px; border: 0; background: none; color: #00344d; font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; }
    .saida-nao:hover { text-decoration: underline; text-underline-offset: 3px; }
    .saida-fechar { position: absolute; z-index: 2; top: 10px; right: 10px; display: grid; place-items: center; width: 40px; height: 40px; padding: 0; border: 0; border-radius: 50%; background: #d3edfa; color: #00344d; cursor: pointer; transition: background-color .2s; }
    .saida-fechar:hover { background: #a9dcf5; }
    .saida-fechar svg { width: 14px; height: 14px; }
    .saida-desenho { position: absolute; right: -52px; bottom: -64px; width: 214px; height: 214px; fill: none; stroke: #24a1e0; stroke-width: 1; opacity: .42; pointer-events: none; }
    .saida h2:focus { outline: none; }
    .saida button:focus-visible, .saida a:focus-visible { outline: 3px solid #24a1e0; outline-offset: 2px; }
    @media (max-width: 719px) {
        .saida { overflow-y: auto; }
        .saida-grade { grid-template-columns: 1fr; min-height: 0; }
        .saida-foto { display: none; }
        .saida-texto { padding: 28px 12px 4px; }
        .saida h2 { font-size: 44px; }
        .saida-nao { margin-top: 18px; }
    }
    @media (min-width: 720px) and (max-height: 560px) {
        .saida { overflow-y: auto; }
        .saida-grade { min-height: 0; }
        .saida-foto { min-height: 0; max-height: calc(100vh - 64px); }
        .saida-texto { padding-top: 16px; }
        .saida h2 { font-size: 46px; }
    }
    @media (prefers-reduced-motion: reduce) { .saida[open], .saida[open]::backdrop { animation: none; } }
</style>
<dialog class="saida" data-saida aria-labelledby="saida-titulo">
    <div class="saida-grade">
        <button type="button" class="saida-fechar" data-saida-fechar aria-label="Fechar">
            <svg viewBox="0 0 14 14" aria-hidden="true"><path d="M2 2l10 10M12 2 2 12" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg>
        </button>
        <img class="saida-foto" data-src="<?= asset('images/popup-saida.webp') ?>" alt="" width="704" height="960">
        <div class="saida-texto">
            <h2 id="saida-titulo" tabindex="-1" autofocus><span>Não vai</span> <span>embora!</span></h2>
            <p class="saida-pergunta">Não achou o que procurava?</p>
            <p class="saida-apoio">Conte com a nossa curadoria. Nós procuramos para você.</p>
            <a id="whats-saida" class="saida-botao" href="<?= e(whatsappLink('Olá! Não achei o que procurava no site e quero a ajuda da curadoria de vocês.')) ?>" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413"/></svg>
                Chamar no WhatsApp
            </a>
            <p class="saida-certeza">Temos certeza que temos algo para você.</p>
            <button type="button" class="saida-nao" data-saida-fechar>Não, obrigado</button>
        </div>
        <svg class="saida-desenho" viewBox="0 0 220 220" aria-hidden="true"><g transform="rotate(0 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(30 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(60 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(90 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(120 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(150 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(180 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(210 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(240 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(270 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(300 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><g transform="rotate(330 110 110)"><path d="M110 110C82 78 88 34 110 12c22 22 28 66 0 98z"/><path d="M110 100c-17-22-13-50 0-64 13 14 17 42 0 64z"/><path d="M110 88c-8-12-6-26 0-34 6 8 8 22 0 34z"/></g><circle cx="110" cy="110" r="104"/><circle cx="110" cy="110" r="98"/></svg>
    </div>
</dialog>
