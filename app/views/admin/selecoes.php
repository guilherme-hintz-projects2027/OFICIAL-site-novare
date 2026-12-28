<?php
/**
 * Seleções (/settings-admin/selecoes): coleções numeradas e os SKUs de cada uma.
 * @var string     $csrf
 * @var array|null $flash       ['msg' => string, 'ok' => bool]
 * @var array      $colecoes    id => ['id','nome','slug','oculta','visiveis']
 * @var array      $banners     id da coleção => banner
 * @var array|null $atual       coleção aberta
 * @var array      $itens       SKUs da coleção aberta
 * @var array      $importacao  última busca na XBZ
 * @var int        $faltam      SKUs que ainda não estão no site
 */
$btn    = 'inline-flex items-center gap-1.5 text-xs font-bold px-3 py-2 rounded-lg';
$btnSec = $btn . ' bg-slate-700 hover:bg-slate-600 text-white';
$btnDel = $btn . ' text-red-300 hover:text-red-200';
$card   = 'bg-slate-800/50 border border-slate-700 rounded-2xl p-6';
$inp    = 'w-full rounded-lg bg-slate-900 border border-slate-700 text-slate-100 text-sm px-3 py-2 outline-none focus:ring-2 focus:ring-sky-500/40';
$ico    = static fn (string $i) => '<span class="material-symbols-outlined text-sm">' . $i . '</span>';
$hid    = '<input type="hidden" name="csrf" value="' . e($csrf) . '">';
$rotulo = [
    'no_ar'    => ['No ar', 'text-emerald-300'],
    'oculto'   => ['Oculto', 'text-amber-300'],
    'esgotado' => ['Sem estoque', 'text-slate-400'],
    'inativo'  => ['Fora do catálogo', 'text-slate-400'],
    'falta'    => ['Ainda não está no site', 'text-red-300'],
];
$naoAchados = array_flip(array_map('strval', (array) ($importacao['nao_encontrados'] ?? [])));
$cont = array_count_values(array_column($itens, 'situacao'));
?>
<style>.item[hidden] { display: none; }</style>
<header class="sticky top-0 z-30 bg-slate-900/95 backdrop-blur border-b border-slate-800">
    <div class="max-w-5xl mx-auto px-4 h-14 flex items-center justify-between">
        <div class="flex items-center gap-2 font-black tracking-tight text-white">
            <span class="material-symbols-outlined text-sky-400">collections_bookmark</span> Seleções
        </div>
        <div class="flex items-center gap-3 text-xs">
            <a href="/settings-admin#banners" class="text-slate-300 hover:text-white flex items-center gap-1"><?= $ico('tune') ?> Painel</a>
            <a href="/" target="_blank" class="text-slate-300 hover:text-white flex items-center gap-1"><?= $ico('open_in_new') ?> Ver site</a>
            <a href="/settings-admin/logout" class="text-red-300 hover:text-red-200 flex items-center gap-1"><?= $ico('logout') ?> Sair</a>
        </div>
    </div>
</header>

<main class="max-w-5xl mx-auto px-4 py-8 space-y-6">
    <?php if ($flash): ?>
        <div class="rounded-xl <?= $flash['ok'] ? 'bg-emerald-500/15 border border-emerald-500/40 text-emerald-300' : 'bg-red-500/15 border border-red-500/40 text-red-300' ?> text-sm px-4 py-3"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

<?php if (!$atual): ?>
    <section class="<?= $card ?>">
        <h1 class="text-lg font-black text-white mb-1">Coleções</h1>
        <p class="text-xs text-slate-400 mb-4">Cada coleção é a página que abre ao clicar em um banner. Abra uma para ver a lista de SKUs. Ocultar tira do ar e guarda a lista; excluir apaga a lista.</p>
        <div class="space-y-2">
            <?php foreach ($colecoes as $c): $b = $banners[$c['id']] ?? null; $num = Colecoes::numero($c['id']); ?>
                <div class="bg-slate-900 border border-slate-700 rounded-xl p-3 flex flex-wrap items-center gap-4">
                    <a href="?n=<?= $c['id'] ?>" class="flex items-center gap-4 flex-grow min-w-0" style="flex-basis: 16rem;">
                        <span class="text-sm font-black text-sky-400"><?= $num ?></span>
                        <span class="w-24 aspect-[16/10] rounded-lg bg-slate-800 border border-slate-700 overflow-hidden flex-shrink-0">
                            <?php if ($b && !$b['perdida']): ?><img src="<?= e($b['previa']) ?>" alt="" class="w-full h-full object-cover" loading="lazy"><?php endif; ?>
                        </span>
                        <span class="min-w-0">
                            <strong class="block text-sm text-white"><?= e($c['nome']) ?></strong>
                            <span class="block text-[11px] <?= $c['oculta'] ? 'text-amber-300' : ($c['visiveis'] ? 'text-slate-400' : 'text-red-300') ?>"><?= $c['oculta'] ? 'Oculta' : $c['visiveis'] . ' produtos no ar' ?><?= $b ? '' : ' · sem banner' ?></span>
                        </span>
                    </a>
                    <form method="post" action="?n=<?= $c['id'] ?>" class="flex items-center gap-1">
                        <?= $hid ?><input type="hidden" name="na_lista" value="1">
                        <a href="?n=<?= $c['id'] ?>" class="<?= $btnSec ?>"><?= $ico('list') ?> Ver SKUs</a>
                        <button name="acao" value="<?= $c['oculta'] ? 'mostrar' : 'ocultar' ?>" class="<?= $btnSec ?>"><?= $ico($c['oculta'] ? 'visibility' : 'visibility_off') ?> <?= $c['oculta'] ? 'Mostrar' : 'Ocultar' ?></button>
                        <button name="acao" value="excluir" class="<?= $btnDel ?>" data-confirma="Excluir a coleção <?= $num ?> (<?= e($c['nome']) ?>) e a lista de SKUs dela? Não dá para desfazer."><?= $ico('delete') ?> Excluir</button>
                    </form>
                </div>
            <?php endforeach; ?>
            <?php if (!$colecoes): ?><p class="text-sm text-slate-400">Nenhuma coleção. Crie a primeira abaixo.</p><?php endif; ?>
        </div>
    </section>

    <section class="<?= $card ?>">
        <h2 class="text-sm font-black text-white mb-3">Nova coleção</h2>
        <form method="post" action="/settings-admin/selecoes" class="flex gap-2">
            <?= $hid ?><input type="hidden" name="acao" value="criar">
            <input name="nome" class="<?= $inp ?>" maxlength="120" required placeholder="Nome, por exemplo: Copos térmicos">
            <button class="<?= $btn ?> bg-sky-500 hover:bg-sky-400 text-white flex-shrink-0"><?= $ico('add') ?> Criar</button>
        </form>
    </section>
<?php else: $num = Colecoes::numero($atual['id']); ?>
    <section class="<?= $card ?>">
        <a href="/settings-admin/selecoes" class="text-xs text-sky-400 inline-flex items-center gap-1 mb-4"><?= $ico('arrow_back') ?> Todas as coleções</a>
        <div class="flex flex-wrap items-center gap-3 mb-4">
            <h1 class="text-lg font-black text-white"><span class="text-sky-400"><?= $num ?></span> <?= e($atual['nome']) ?></h1>
            <?php if ($atual['oculta']): ?><span class="text-xs font-bold text-amber-300">Oculta</span>
            <?php else: ?><a href="<?= e(Colecoes::url($atual['id'])) ?>" target="_blank" class="text-xs text-sky-400"><?= e(Colecoes::url($atual['id'])) ?></a><?php endif; ?>
            <form method="post" class="ml-auto flex items-center gap-1">
                <?= $hid ?>
                <button name="acao" value="<?= $atual['oculta'] ? 'mostrar' : 'ocultar' ?>" class="<?= $btnSec ?>"><?= $ico($atual['oculta'] ? 'visibility' : 'visibility_off') ?> <?= $atual['oculta'] ? 'Mostrar' : 'Ocultar' ?> coleção</button>
                <button name="acao" value="excluir" class="<?= $btnDel ?>" data-confirma="Excluir a coleção <?= $num ?> (<?= e($atual['nome']) ?>) e a lista de SKUs dela? Não dá para desfazer."><?= $ico('delete') ?> Excluir</button>
            </form>
        </div>
        <form method="post" class="flex gap-2">
            <?= $hid ?><input type="hidden" name="acao" value="renomear">
            <input name="nome" class="<?= $inp ?>" maxlength="120" required value="<?= e($atual['nome']) ?>" aria-label="Nome da coleção">
            <button class="<?= $btnSec ?> flex-shrink-0">Salvar nome</button>
        </form>
    </section>

    <section class="<?= $card ?>">
        <h2 class="text-sm font-black text-white mb-1">Adicionar SKUs</h2>
        <p class="text-xs text-slate-400 mb-3">Um ou vários, separados por espaço, vírgula ou linha. O que ainda não estiver no site é buscado na XBZ.</p>
        <form method="post" class="flex gap-2 items-start">
            <?= $hid ?><input type="hidden" name="acao" value="adicionar">
            <textarea name="novos" rows="2" class="<?= $inp ?>" required placeholder="19225, 15150N"></textarea>
            <button class="<?= $btn ?> bg-sky-500 hover:bg-sky-400 text-white flex-shrink-0"><?= $ico('add') ?> Adicionar</button>
        </form>
    </section>

    <section id="lista" class="<?= $card ?>">
        <h2 class="text-sm font-black text-white mb-1"><?= count($itens) ?> SKUs</h2>
        <p class="text-xs text-slate-400 mb-4"><?php $p = []; foreach ($rotulo as $k => [$t]) { if (!empty($cont[$k])) { $p[] = $cont[$k] . ' ' . mb_strtolower($t); } } echo e(implode(' · ', $p)); ?></p>
        <form method="post" id="form-itens">
            <?= $hid ?>
            <div class="flex flex-wrap items-center gap-2 mb-3">
                <label class="text-xs text-slate-300 inline-flex items-center gap-2 mr-2"><input type="checkbox" id="todos"> Marcar todos</label>
                <button name="acao" value="item_ocultar" class="<?= $btnSec ?>"><?= $ico('visibility_off') ?> Ocultar marcados</button>
                <button name="acao" value="item_mostrar" class="<?= $btnSec ?>"><?= $ico('visibility') ?> Mostrar marcados</button>
                <button name="acao" value="item_excluir" class="<?= $btnDel ?>" data-confirma="Tirar os produtos marcados desta coleção? Eles continuam no catálogo."><?= $ico('delete') ?> Excluir marcados</button>
                <input type="search" id="filtro" class="<?= $inp ?> sm:w-48 sm:ml-auto" placeholder="Filtrar por SKU ou nome" aria-label="Filtrar">
            </div>
            <div class="space-y-1.5" id="itens">
                <?php foreach ($itens as $i): [$txt, $cor] = $rotulo[$i['situacao']]; $sku = (string) $i['sku'];
                    if ($i['situacao'] === 'falta' && isset($naoAchados[$sku])) { $txt = 'Não encontrado na XBZ'; }
                    $img = $i['produto_id'] === null ? '' : ImagemLocal::url($i); ?>
                    <div class="item bg-slate-900 border border-slate-700 rounded-xl p-2.5 flex items-center gap-3" data-busca="<?= e(mb_strtolower($sku . ' ' . $i['nome'], 'UTF-8')) ?>">
                        <input type="checkbox" name="skus[]" value="<?= e($sku) ?>" aria-label="Marcar <?= e($sku) ?>">
                        <?php if ($img !== ''): ?><img src="<?= e($img) ?>" alt="" loading="lazy" class="w-10 h-10 rounded-lg object-contain bg-white"<?= ImagemLocal::reserva($i, $img) ?>><?php else: ?><span class="w-10 h-10 rounded-lg bg-slate-800 border border-slate-700 flex-shrink-0"></span><?php endif; ?>
                        <div class="flex-grow min-w-0">
                            <strong class="block text-xs text-slate-100"><?= e($sku) ?></strong>
                            <span class="block text-[11px] text-slate-400 truncate"><?php if ($i['situacao'] === 'no_ar' && $i['slug']): ?><a href="<?= e(Seo::urlProduto(['sku_pai' => $sku, 'slug' => $i['slug']])) ?>" target="_blank" class="hover:text-white"><?= e($i['nome']) ?></a><?php else: ?><?= e((string) $i['nome']) ?><?php endif; ?></span>
                        </div>
                        <span class="text-[11px] font-bold <?= $cor ?> text-right"><?= e($txt) ?></span>
                        <button name="um" value="<?= $i['oculto'] ? 'item_mostrar' : 'item_ocultar' ?>:<?= e($sku) ?>" class="text-slate-300 hover:text-white" title="<?= $i['oculto'] ? 'Mostrar' : 'Ocultar' ?>" aria-label="<?= $i['oculto'] ? 'Mostrar' : 'Ocultar' ?> <?= e($sku) ?>"><span class="material-symbols-outlined text-base"><?= $i['oculto'] ? 'visibility' : 'visibility_off' ?></span></button>
                        <button name="um" value="item_excluir:<?= e($sku) ?>" class="text-red-300 hover:text-red-200" title="Excluir da coleção" aria-label="Excluir <?= e($sku) ?> da coleção" data-confirma="Tirar o SKU <?= e($sku) ?> desta coleção? Ele continua no catálogo."><span class="material-symbols-outlined text-base">delete</span></button>
                    </div>
                <?php endforeach; ?>
            </div>
        </form>
    </section>
<?php endif; ?>

    <section class="<?= $card ?>">
        <h2 class="text-sm font-black text-white mb-1">Produtos que a XBZ tem e o site ainda não</h2>
        <p class="text-xs text-slate-400 mb-3">
            <?= $faltam ? $faltam . ' SKUs das coleções ainda não estão no site.' : 'Todos os SKUs das coleções já estão no site.' ?>
            <?php if (!empty($importacao['ok'])): ?>
                Última busca em <?= e(date('d/m/Y H:i', strtotime((string) $importacao['em']))) ?>: <?= (int) $importacao['novos'] ?> novos, <?= (int) $importacao['atualizados'] ?> atualizados, <?= count((array) $importacao['nao_encontrados']) ?> não encontrados na XBZ.
            <?php elseif ($importacao): ?>
                Última tentativa em <?= e(date('d/m/Y H:i', strtotime((string) $importacao['em']))) ?>: <?= e((string) $importacao['erro']) ?>
            <?php endif; ?>
            O site busca sozinho; use o botão se não quiser esperar.
        </p>
        <form method="post" onsubmit="this.querySelector('button').disabled=true;this.querySelector('span[data-aguarde]').hidden=false">
            <?= $hid ?><input type="hidden" name="acao" value="buscar_xbz">
            <button class="<?= $btnSec ?>"><?= $ico('sync') ?> Buscar na XBZ agora</button>
            <span data-aguarde hidden class="text-xs text-slate-400 ml-2">Lendo a XBZ, pode levar até 2 minutos.</span>
        </form>
    </section>
</main>

<script>
document.addEventListener('click', ev => {
    const b = ev.target.closest('[data-confirma]');
    if (b && !confirm(b.dataset.confirma)) ev.preventDefault();
});
const todos = document.getElementById('todos');
if (todos) {
    const itens = [...document.querySelectorAll('.item')];
    // só marca o que o filtro está mostrando
    todos.addEventListener('change', () => itens.forEach(i => { if (!i.hidden) i.querySelector('input').checked = todos.checked; }));
    const filtro = document.getElementById('filtro');
    filtro.addEventListener('input', () => {
        const q = filtro.value.trim().toLowerCase();
        itens.forEach(i => { i.hidden = q !== '' && !i.dataset.busca.includes(q); if (i.hidden) i.querySelector('input').checked = false; });
        todos.checked = false;
    });
    filtro.addEventListener('keydown', ev => { if (ev.key === 'Enter') ev.preventDefault(); });
}
</script>
