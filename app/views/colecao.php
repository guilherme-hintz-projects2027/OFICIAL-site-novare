<?php
/**
 * Coleção de um banner (/colecao/001-agenda-2027).
 * @var array  $colecao   id, nome, slug
 * @var string $h1
 * @var array  $produtos  só os desta página
 * @var int    $total
 * @var int    $pagina
 * @var int    $paginas
 * @var string $base_path
 * @var array  $breadcrumbs
 */
$link = static fn (int $n): string => $base_path . ($n > 1 ? '?pagina=' . $n : '');
$whats = whatsappLink('Olá! Vi a seleção "' . $colecao['nome'] . '" no site e quero um orçamento. Quantidade aproximada: ');
$btnPag = 'px-4 py-2.5 text-xs font-bold border border-surface-container rounded-lg';
?>
<div class="max-w-7xl mx-auto px-6 py-8">
    <nav class="flex items-center gap-2 text-xs text-slate-400 mb-6 flex-wrap" aria-label="Você está em">
        <?php foreach ($breadcrumbs as $i => $bc): ?>
            <?php if ($i > 0): ?><span class="material-symbols-outlined text-[10px]">chevron_right</span><?php endif; ?>
            <?php if ($i < count($breadcrumbs) - 1): ?>
                <a href="<?= e($bc['url']) ?>" class="hover:text-primary transition-colors"><?= e($bc['name']) ?></a>
            <?php else: ?>
                <span class="text-secondary font-semibold"><?= e($bc['name']) ?></span>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <header class="flex flex-wrap items-end justify-between gap-6 mb-10">
        <div>
            <h1 class="text-3xl md:text-4xl font-black text-on-surface tracking-tighter leading-tight"><?= e($h1) ?></h1>
            <?php if ($total > 0): ?>
                <p class="text-sm text-secondary mt-2"><?= $total ?> <?= $total === 1 ? 'modelo' : 'modelos' ?> para personalizar com a logo da sua empresa.</p>
            <?php endif; ?>
        </div>
        <a href="<?= e($whats) ?>" target="_blank" rel="noopener nofollow" data-evento="orcamento_whatsapp" data-sku="colecao:<?= e(Colecoes::numero((int) $colecao['id'])) ?>" class="inline-flex items-center gap-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-black uppercase tracking-widest py-4 px-8 rounded-xl shadow-lg transition-all">
            <span class="material-symbols-outlined text-lg">chat</span> Pedir orçamento
        </a>
    </header>

    <?php if (!$produtos): ?>
        <p class="text-base text-secondary leading-relaxed">Os produtos desta seleção estão sem estoque no momento. <a class="text-primary font-bold hover:underline" href="<?= e(Seo::urlHub()) ?>">Veja o catálogo completo</a> ou fale com a gente pelo WhatsApp.</p>
    <?php else: ?>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-6">
            <?php foreach ($produtos as $p): ?>
                <?php partial('card', ['p' => $p]); ?>
            <?php endforeach; ?>
        </div>

        <?php if ($paginas > 1): ?>
            <nav class="flex justify-center items-center gap-1.5 mt-12" aria-label="Paginação">
                <?php if ($pagina > 1): ?>
                    <a rel="prev" class="<?= $btnPag ?> bg-white hover:bg-surface text-secondary transition-colors shadow-sm" href="<?= e($link($pagina - 1)) ?>">Anterior</a>
                <?php endif; ?>
                <?php for ($i = 1; $i <= $paginas; $i++): ?>
                    <?php if ($i === $pagina): ?>
                        <span class="w-9 h-9 flex items-center justify-center text-xs font-black rounded-lg bg-primary text-white shadow-md" aria-current="page"><?= $i ?></span>
                    <?php else: ?>
                        <a class="w-9 h-9 flex items-center justify-center text-xs font-bold rounded-lg bg-white border border-surface-container hover:bg-surface text-secondary transition-colors" href="<?= e($link($i)) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($pagina < $paginas): ?>
                    <a rel="next" class="<?= $btnPag ?> bg-white hover:bg-surface text-secondary transition-colors shadow-sm" href="<?= e($link($pagina + 1)) ?>">Próxima</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
