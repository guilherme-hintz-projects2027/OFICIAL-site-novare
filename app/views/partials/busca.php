<?php
/**
 * Campo de busca do topo com sugestões enquanto a pessoa digita.
 * As sugestões vêm de /busca/indice-{pt|en}.json (CatalogController::indiceBusca), baixado
 * uma vez quando o campo recebe o foco. A procura roda no navegador (novare.js, [data-busca]):
 * nenhuma tecla vira consulta ao banco. Sem JavaScript o campo segue como era.
 */
?>
<style>
    .sug { position: absolute; left: 0; right: 0; top: calc(100% + 8px); z-index: 60; background: #fff; border: 1px solid #e2e2e5; border-radius: 16px; box-shadow: 0 18px 44px rgba(0, 30, 47, .18); overflow: hidden; }
    .sug[hidden] { display: none; }
    .sug-rolagem { max-height: min(70vh, 520px); overflow-y: auto; padding: 8px; }
    .sug-titulo { padding: 8px 12px 4px; font-size: 10px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: #5b6570; }
    .sug a { display: flex; align-items: center; gap: 12px; padding: 8px 12px; border-radius: 10px; color: #1a1c1e; font-size: 14px; line-height: 1.3; text-decoration: none; }
    .sug a.ativo, .sug a:hover { background: #eef6fb; }
    .sug a b { font-weight: 800; color: #006590; }
    .sug-termo { min-height: 40px; }
    .sug-termo svg { flex: none; width: 16px; height: 16px; color: #6f7881; }
    .sug-qtd { margin-left: auto; font-size: 12px; color: #5b6570; }
    .sug-foto { flex: none; width: 52px; height: 52px; border-radius: 8px; border: 1px solid #eeeef0; background: #fff; object-fit: contain; }
    .sug-nome { min-width: 0; }
    .sug-nome small { display: block; margin-top: 2px; font-size: 11px; color: #5b6570; }
    .sug-vazio { padding: 16px 12px; font-size: 14px; color: #3e4850; }
    .sug a.sug-todos { justify-content: center; margin-top: 4px; border-top: 1px solid #eeeef0; border-radius: 0 0 10px 10px; font-weight: 700; color: #006590; }
    @media (min-width: 768px) { .sug-produtos { display: grid; grid-template-columns: 1fr 1fr; } .sug-produtos .sug-titulo { grid-column: 1 / -1; } }
</style>
<form class="flex-grow w-full max-w-3xl" action="<?= url('/busca') ?>" method="get" role="search" data-busca data-indice="<?= url('/busca/indice-' . Idioma::atual() . '.json') ?>">
    <div class="relative group">
        <input class="w-full bg-surface-container-low border-none rounded-full py-3 px-6 pr-12 text-sm focus:ring-2 focus:ring-primary/40 focus:bg-white transition-all outline-none" name="q" placeholder="Procure por canetas, squeezes ou kits personalizados..." type="search" value="<?= e(q('q') ?? '') ?>" aria-label="Buscar produtos" autocomplete="off">
        <button type="submit" class="absolute right-4 top-1/2 -translate-y-1/2 text-outline hover:text-primary transition-colors flex items-center">
            <span class="material-symbols-outlined">search</span>
        </button>
    </div>
</form>
