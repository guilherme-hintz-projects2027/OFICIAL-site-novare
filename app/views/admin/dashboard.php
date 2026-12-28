<?php
/**
 * Painel admin — seções na MESMA ordem do site.
 * @var string $csrf
 * @var string|null $flash
 * @var string $logo
 * @var array  $banners
 * @var array  $colecoes [['id' => int, 'rotulo' => string]]
 * @var array  $cats     map CATEGORIA => url atual
 * @var array  $cats_salvas  só as trocadas pelo painel
 * @var array  $tops     map chave => ['rotulo'=>..., 'produtos'=>[...]]
 * @var array  $regras
 */
$enc = static fn ($v) => json_encode($v, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

// Normaliza os produtos dos tops para o JS (sku, nome, imagem).
$topsJs = [];
foreach ($tops as $chave => $info) {
    $topsJs[$chave] = array_map(static fn ($p) => [
        'sku'    => $p['sku_pai'],
        'nome'   => $p['nome'],
        'imagem' => $p['imagem_principal'] ?? '',
    ], $info['produtos']);
}
?>
<!-- Barra superior -->
<header class="sticky top-0 z-30 bg-slate-900/95 backdrop-blur border-b border-slate-800">
    <div class="max-w-5xl mx-auto px-4 h-14 flex items-center justify-between">
        <div class="flex items-center gap-2 font-black tracking-tight text-white">
            <span class="material-symbols-outlined text-sky-400">tune</span> Painel Novare
        </div>
        <div class="flex items-center gap-3 text-xs">
            <span class="hidden sm:inline text-slate-400"><?= e(AdminAuth::email()) ?></span>
            <a href="/" target="_blank" class="text-slate-300 hover:text-white flex items-center gap-1"><span class="material-symbols-outlined text-sm">open_in_new</span> Ver site</a>
            <a href="/settings-admin/logout" class="text-red-300 hover:text-red-200 flex items-center gap-1"><span class="material-symbols-outlined text-sm">logout</span> Sair</a>
        </div>
    </div>
</header>

<main class="max-w-5xl mx-auto px-4 py-8 space-y-10">
    <?php if ($flash): $ehErro = str_starts_with($flash, 'ERRO'); ?>
        <div id="flash" class="rounded-xl <?= $ehErro ? 'bg-red-500/15 border border-red-500/40 text-red-300' : 'bg-emerald-500/15 border border-emerald-500/40 text-emerald-300' ?> text-sm px-4 py-3 flex items-center gap-2">
            <span class="material-symbols-outlined text-base"><?= $ehErro ? 'error' : 'check_circle' ?></span> <?= e($flash) ?>
        </div>
    <?php endif; ?>

    <!-- Índice -->
    <nav class="flex flex-wrap gap-2 text-[11px] font-bold">
        <a href="#logo" class="px-3 py-1.5 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-300">Logo</a>
        <a href="#banners" class="px-3 py-1.5 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-300">Banners</a>
        <a href="#categorias" class="px-3 py-1.5 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-300">Categorias</a>
        <a href="#top_canetas" class="px-3 py-1.5 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-300">Top Canetas</a>
        <a href="#top_cadernos" class="px-3 py-1.5 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-300">Top Cadernos</a>
        <a href="#top_garrafas" class="px-3 py-1.5 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-300">Top Garrafas</a>
        <a href="#top_mochilas" class="px-3 py-1.5 rounded-full bg-slate-800 hover:bg-slate-700 text-slate-300">Top Mochilas</a>
        <a href="/settings-admin/selecoes" class="px-3 py-1.5 rounded-full bg-sky-700 hover:bg-sky-600 text-white flex items-center gap-1"><span class="material-symbols-outlined text-xs">collections_bookmark</span> Seleções</a>
        <a href="/settings-admin/seo" class="px-3 py-1.5 rounded-full bg-sky-700 hover:bg-sky-600 text-white flex items-center gap-1"><span class="material-symbols-outlined text-xs">travel_explore</span> SEO</a>
        <a href="/settings-admin/estoque" class="px-3 py-1.5 rounded-full bg-sky-700 hover:bg-sky-600 text-white flex items-center gap-1"><span class="material-symbols-outlined text-xs">inventory_2</span> Estoque</a>
    </nav>

    <!-- ============ ESTOQUE DO CATÁLOGO ============ -->
    <?php
    $ultEstoque = null;
    try {
        if (Estoque::pronto()) {
            $ultEstoque = Database::connection()->query("SELECT id, aplicado_em, saem, voltam FROM catalogo_atualizacoes WHERE status = 'aplicada' ORDER BY id DESC LIMIT 1")->fetch() ?: null;
        }
    } catch (Throwable $e) {
        $ultEstoque = null;
    }
    ?>
    <section id="estoque" class="bg-slate-800/50 border border-slate-700 rounded-2xl p-6">
        <h2 class="text-lg font-black text-white flex items-center gap-2 mb-1"><span class="material-symbols-outlined text-sky-400">inventory_2</span> Estoque do catálogo</h2>
        <p class="text-xs text-slate-400 mb-4">
            <?php if ($ultEstoque): ?>
                Última atualização em <?= e(date('d/m/Y H:i', strtotime((string) $ultEstoque['aplicado_em']))) ?>: <?= (int) $ultEstoque['saem'] ?> produtos saíram e <?= (int) $ultEstoque['voltam'] ?> voltaram.
            <?php else: ?>
                Nenhuma atualização de estoque aplicada ainda.
            <?php endif; ?>
            Primeiro o sistema confere a XBZ e mostra o que mudaria; nada muda no site até você aplicar.
        </p>
        <form method="post" action="/settings-admin/estoque" class="flex flex-wrap items-center gap-3" onsubmit="this.querySelector('button').disabled=true;this.querySelector('span[data-aguarde]').hidden=false">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="acao" value="simular">
            <button class="inline-flex items-center gap-1.5 bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold px-4 py-2 rounded-lg"><span class="material-symbols-outlined text-sm">sync</span> Atualizar estoque</button>
            <a href="/settings-admin/estoque" class="text-xs text-sky-400">Histórico e relatórios</a>
            <span data-aguarde hidden class="text-xs text-slate-400">Lendo a XBZ, pode levar até 2 minutos.</span>
        </form>
    </section>

    <!-- ============ 1) LOGO ============ -->
    <section id="logo" class="bg-slate-800/50 border border-slate-700 rounded-2xl p-6">
        <h2 class="text-lg font-black text-white flex items-center gap-2 mb-1"><span class="material-symbols-outlined text-sky-400">image</span> Logotipo</h2>
        <p class="text-xs text-slate-400 mb-4">Aparece no cabeçalho e no rodapé. Formato: <strong class="text-slate-300"><?= e($regras['logo']['rec']) ?></strong> (mín. <?= (int)$regras['logo']['min_w'] ?>×<?= (int)$regras['logo']['min_h'] ?> px).</p>
        <form method="post" action="/settings-admin/salvar" class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="secao" value="logo">
            <input type="hidden" name="logo" id="logo-url" value="<?= e($logo) ?>">
            <div class="w-40 h-20 rounded-xl bg-slate-900 border border-slate-700 flex items-center justify-center p-2 overflow-hidden">
                <img id="logo-preview" src="<?= e($logo) ?>" alt="logo" class="max-h-full max-w-full object-contain">
            </div>
            <div class="flex flex-col gap-2">
                <label class="cursor-pointer inline-flex items-center gap-2 text-sm bg-slate-700 hover:bg-slate-600 text-white px-4 py-2 rounded-lg w-fit">
                    <span class="material-symbols-outlined text-base">upload</span> Inserir imagem
                    <input type="file" accept="image/*" class="hidden" data-upload="logo" data-target="#logo-url" data-preview="#logo-preview">
                </label>
                <span class="upload-msg text-[11px] text-slate-400"></span>
            </div>
            <button class="sm:ml-auto bg-sky-500 hover:bg-sky-400 text-white text-sm font-bold px-5 py-2.5 rounded-lg">Salvar logo</button>
        </form>
    </section>

    <!-- ============ 2) BANNERS ============ -->
    <section id="banners" class="bg-slate-800/50 border border-slate-700 rounded-2xl p-6">
        <h2 class="text-lg font-black text-white flex items-center gap-2 mb-1"><span class="material-symbols-outlined text-sky-400">view_carousel</span> Sequência de banners</h2>
        <p class="text-xs text-slate-400 mb-1">Cada banner tem duas artes: computador em <strong class="text-slate-300"><?= e($regras['banner']['rec']) ?></strong> e celular em <strong class="text-slate-300"><?= e($regras['banner_cel']['rec']) ?></strong> (JPG, PNG ou WebP, até 6 MB). Deixe só fundo onde ficam as setas: 150 px de cada lado no computador e 130 × 130 px nos dois cantos de baixo no celular. Escolha também a coleção que abre no clique. Arraste para mudar a ordem. Os produtos de cada coleção ficam em <a href="/settings-admin/selecoes" class="text-sky-400">Seleções</a>.</p>
        <form method="post" action="/settings-admin/salvar" id="form-banners">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="secao" value="banners">
            <input type="hidden" name="banners" id="banners-json">
            <div id="banners-list" class="space-y-4 mb-4"></div>
            <div class="flex items-center gap-3">
                <button type="button" id="add-banner" class="inline-flex items-center gap-1 text-sm bg-slate-700 hover:bg-slate-600 text-white px-4 py-2 rounded-lg"><span class="material-symbols-outlined text-base">add</span> Adicionar banner</button>
                <span id="banners-pendente" hidden class="ml-auto text-xs text-amber-300">Alterações ainda não salvas</span>
                <button class="bg-sky-500 hover:bg-sky-400 text-white text-sm font-bold px-5 py-2.5 rounded-lg">Salvar banners</button>
            </div>
        </form>
    </section>

    <!-- ============ 3) NAVEGUE PELAS CATEGORIAS ============ -->
    <section id="categorias" class="bg-slate-800/50 border border-slate-700 rounded-2xl p-6">
        <h2 class="text-lg font-black text-white flex items-center gap-2 mb-1"><span class="material-symbols-outlined text-sky-400">category</span> Navegue pelas categorias</h2>
        <p class="text-xs text-slate-400 mb-4">Imagem dos círculos da home. Formato: <strong class="text-slate-300"><?= e($regras['categoria']['rec']) ?></strong> (mín. <?= (int)$regras['categoria']['min_w'] ?>×<?= (int)$regras['categoria']['min_h'] ?> px).</p>
        <form method="post" action="/settings-admin/salvar">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="secao" value="categorias">
            <input type="hidden" name="categorias_imagens" id="cats-json">
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 mb-4">
                <?php foreach ($cats as $nome => $img): ?>
                    <div class="bg-slate-900 border border-slate-700 rounded-xl p-3 flex flex-col items-center gap-2 text-center" data-cat="<?= e($nome) ?>">
                        <div class="w-16 h-16 rounded-full overflow-hidden bg-slate-800 border border-slate-700 flex items-center justify-center">
                            <img class="cat-preview w-full h-full object-cover" src="<?= e((string) $img) ?>" alt="<?= e($nome) ?>">
                        </div>
                        <span class="text-[10px] font-bold text-slate-300 leading-tight"><?= e($nome) ?></span>
                        <label class="cursor-pointer text-[10px] text-sky-400 hover:text-sky-300 inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-sm">upload</span> Trocar
                            <input type="file" accept="image/*" class="hidden" data-upload="categoria" data-cat-input="<?= e($nome) ?>">
                        </label>
                        <span class="upload-msg text-[10px] text-slate-500"></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <button class="bg-sky-500 hover:bg-sky-400 text-white text-sm font-bold px-5 py-2.5 rounded-lg">Salvar categorias</button>
        </form>
    </section>

    <!-- ============ 4..7) TOPS ============ -->
    <?php foreach (['top_canetas' => 'Top Canetas', 'top_cadernos' => 'Top Cadernos, Agendas & Moleskine', 'top_garrafas' => 'Top Garrafas', 'top_mochilas' => 'Top Mochilas'] as $chave => $rotulo): ?>
        <section id="<?= e($chave) ?>" class="bg-slate-800/50 border border-slate-700 rounded-2xl p-6">
            <h2 class="text-lg font-black text-white flex items-center gap-2 mb-1"><span class="material-symbols-outlined text-sky-400">trophy</span> <?= e($rotulo) ?></h2>
            <p class="text-xs text-slate-400 mb-4">Puxe um produto pelo SKU e <strong class="text-slate-300">arraste para ordenar</strong> (Top 1, Top 2...). Lista vazia = a home volta para a seleção padrão.</p>
            <form method="post" action="/settings-admin/salvar" data-top-form="<?= e($chave) ?>">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="secao" value="<?= e($chave) ?>">
                <input type="hidden" name="skus" class="top-json">
                <div class="flex gap-2 mb-4">
                    <input type="text" class="top-sku-input flex-grow rounded-lg bg-slate-900 border border-slate-700 text-slate-100 text-sm px-3 py-2 focus:ring-2 focus:ring-sky-500/40 outline-none" placeholder="Digite o SKU (ex.: 15150N) e clique em adicionar">
                    <button type="button" class="top-sku-add inline-flex items-center gap-1 bg-slate-700 hover:bg-slate-600 text-white text-sm px-4 py-2 rounded-lg"><span class="material-symbols-outlined text-base">add</span> Puxar</button>
                </div>
                <span class="top-msg text-[11px] text-red-300 block mb-2"></span>
                <div class="top-list space-y-2 mb-4" data-top="<?= e($chave) ?>"></div>
                <button class="bg-sky-500 hover:bg-sky-400 text-white text-sm font-bold px-5 py-2.5 rounded-lg">Salvar <?= e($rotulo) ?></button>
            </form>
        </section>
    <?php endforeach; ?>

    <p class="text-center text-[10px] text-slate-600 pt-4">Novare Brindes &copy; <?= date('Y') ?> — painel interno</p>
</main>

<script>
const CSRF = <?= $enc($csrf) ?>;
let BANNERS  = <?= $enc($banners) ?>;
const COLECOES = <?= $enc($colecoes) ?>;
let CATS     = <?= $enc((object) $cats_salvas) ?>; // só as trocadas no painel; as automáticas seguem automáticas
let TOPS     = <?= $enc((object) $topsJs) ?>;

/* ---------- API ---------- */
async function apiUpload(file, tipo) {
    const fd = new FormData();
    fd.append('arquivo', file); fd.append('tipo', tipo); fd.append('csrf', CSRF);
    enviando++;
    try {
        const r = await fetch('/settings-admin/upload', { method: 'POST', body: fd });
        const j = await r.json().catch(() => null);
        return j || { ok: false, erro: 'O servidor recusou o arquivo (erro ' + r.status + '). Nada foi alterado.' };
    } catch (e) {
        return { ok: false, erro: 'A conexão caiu durante o envio. Tente de novo.' };
    } finally {
        enviando--;
    }
}
async function apiSku(sku) {
    const r = await fetch('/settings-admin/sku?sku=' + encodeURIComponent(sku));
    return r.json();
}
function esc(s) { return (s == null ? '' : String(s)).replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c])); }

/* ---------- Uploads simples (logo + categorias) ---------- */
document.querySelectorAll('input[type=file][data-upload]').forEach(function (inp) {
    inp.addEventListener('change', async function () {
        if (!inp.files[0]) return;
        const wrap = inp.closest('label') ? inp.closest('label').parentElement : inp.parentElement;
        const msg = wrap.querySelector('.upload-msg');
        if (msg) { msg.textContent = 'Enviando...'; msg.className = 'upload-msg text-[11px] text-slate-400'; }
        const res = await apiUpload(inp.files[0], inp.dataset.upload);
        if (!res.ok) { if (msg) { msg.textContent = res.erro; msg.className = 'upload-msg text-[11px] text-red-300'; } inp.value=''; return; }
        if (msg) { msg.textContent = 'Imagem pronta (' + res.largura + '×' + res.altura + ').'; msg.className = 'upload-msg text-[11px] text-emerald-300'; }
        if (inp.dataset.target) {
            document.querySelector(inp.dataset.target).value = res.url;
            if (inp.dataset.preview) document.querySelector(inp.dataset.preview).src = res.url;
        }
        if (inp.dataset.catInput) {
            CATS[inp.dataset.catInput] = res.url;
            const card = inp.closest('[data-cat]');
            card.querySelector('.cat-preview').src = res.url;
        }
        inp.value = '';
    });
});

/* ---------- Drag & drop genérico (vertical) ---------- */
function getAfter(container, y) {
    const els = [...container.querySelectorAll('.sortable-item:not(.dragging)')];
    return els.reduce((closest, child) => {
        const box = child.getBoundingClientRect();
        const offset = y - box.top - box.height / 2;
        if (offset < 0 && offset > closest.offset) return { offset, element: child };
        return closest;
    }, { offset: -Infinity }).element;
}
function enableSort(container, onDrop) {
    container.addEventListener('dragover', e => {
        e.preventDefault();
        const dragging = container.querySelector('.dragging');
        if (!dragging) return;
        const after = getAfter(container, e.clientY);
        if (after == null) container.appendChild(dragging); else container.insertBefore(dragging, after);
    });
    container.addEventListener('drop', e => { e.preventDefault(); onDrop && onDrop(); });
}
function wireItem(item, onDrop) {
    item.setAttribute('draggable', 'true');
    item.addEventListener('dragstart', () => item.classList.add('dragging'));
    item.addEventListener('dragend', () => { item.classList.remove('dragging'); onDrop && onDrop(); });
}

/* ---------- BANNERS ---------- */
const bannersList = document.getElementById('banners-list');
let enviando = 0; // envios em andamento: salvar no meio perderia a imagem
function midiaPreviewHtml(b) {
    if (!b.imagem) return '<span class="text-[11px] text-slate-500">Sem imagem</span>';
    if (b.perdida) return '<span class="text-[11px] text-red-300 px-2 text-center">Imagem perdida. Envie de novo.</span>';
    const ext = b.imagem.split('?')[0].split('.').pop().toLowerCase();
    return ['mp4', 'webm', 'ogg'].includes(ext)
        ? '<video class="w-full h-full object-cover" src="' + esc(b.previa || b.imagem) + '" autoplay muted loop playsinline></video>'
        : '<img class="w-full h-full object-cover" src="' + esc(b.previa || b.imagem) + '" alt="">';
}
function previaCelHtml(b) {
    if (!b.imagem_cel) return '<span class="text-[10px] text-amber-300 text-center px-1">Sem arte</span>';
    if (!b.previa_cel) return '<span class="text-[10px] text-red-300 text-center px-1">Perdida</span>';
    return '<img class="w-full h-full object-contain" src="' + esc(b.previa_cel) + '" alt="">';
}
function avisoCel(b) {
    if (!b.imagem_cel) return 'Sem arte de celular: no celular aparece a de computador, bem menor.';
    if (!b.previa_cel) return 'A arte de celular se perdeu. Envie de novo ou remova.';
    return b.imagem_cel.startsWith('/assets/images/') ? 'O celular ainda usa a arte antiga. Envie a de 1080 × 1080.' : '';
}
function bannerMudou() { document.getElementById('banners-pendente').hidden = false; }
function destinoHtml(b) {
    const existe = !b.colecao || COLECOES.some(c => c.id === b.colecao);
    return '<option value="0"' + (b.colecao ? '' : ' selected') + '>Outro endereço</option>' +
        (existe ? '' : '<option value="' + b.colecao + '" selected>Coleção excluída</option>') +
        COLECOES.map(c => '<option value="' + c.id + '"' + (c.id === b.colecao ? ' selected' : '') + '>' + esc(c.rotulo) + '</option>').join('');
}
function renderBanners() {
    bannersList.innerHTML = '';
    BANNERS.forEach((b, i) => {
        const el = document.createElement('div');
        el.className = 'sortable-item bg-slate-900 border border-slate-700 rounded-xl p-4 flex flex-col sm:flex-row gap-4';
        el.dataset.idx = i;
        el.innerHTML =
            '<div class="flex sm:flex-col items-center gap-2">' +
                '<span class="material-symbols-outlined text-slate-500" title="Arraste para mudar a ordem">drag_indicator</span>' +
                '<span class="text-[10px] font-black text-sky-400">#' + (i + 1) + '</span>' +
            '</div>' +
            '<div class="flex sm:flex-col gap-3 flex-shrink-0 w-full sm:w-48"' + (b.oculto ? ' style="opacity:.35"' : '') + '>' +
                '<div class="flex-grow sm:flex-grow-0"><span class="block text-[10px] font-bold text-slate-400 mb-1">Computador</span>' +
                    '<div class="w-full aspect-[3/1] rounded-lg bg-slate-800 border border-slate-700 overflow-hidden flex items-center justify-center">' + midiaPreviewHtml(b) + '</div></div>' +
                '<div><span class="block text-[10px] font-bold text-slate-400 mb-1">Celular</span>' +
                    '<div class="bn-previa-cel w-24 aspect-square rounded-lg bg-slate-800 border border-slate-700 overflow-hidden flex items-center justify-center">' + previaCelHtml(b) + '</div></div>' +
            '</div>' +
            '<div class="flex-grow space-y-3">' +
                '<label class="block"><span class="block text-[11px] font-bold text-slate-400 mb-1">Ao clicar, abre</span>' +
                    '<select class="bn-destino w-full rounded-lg bg-slate-800 border border-slate-700 text-slate-100 text-xs px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-sky-500/40">' + destinoHtml(b) + '</select></label>' +
                '<input class="bn-link w-full rounded-lg bg-slate-800 border border-slate-700 text-slate-100 text-xs px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-sky-500/40" placeholder="/brindes/canetas" aria-label="Endereço" value="' + esc(b.cta_link) + '"' + (b.colecao ? ' hidden' : '') + '>' +
                '<div class="flex flex-wrap items-center gap-3">' +
                    '<label class="cursor-pointer inline-flex items-center gap-1 text-[11px] bg-slate-700 hover:bg-slate-600 text-white px-3 py-1.5 rounded-lg"><span class="material-symbols-outlined text-sm">upload</span> ' + (b.imagem ? 'Trocar arte de computador' : 'Enviar arte de computador') + '<input type="file" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" class="hidden bn-file" data-tipo="banner"></label>' +
                    '<label class="cursor-pointer inline-flex items-center gap-1 text-[11px] bg-slate-700 hover:bg-slate-600 text-white px-3 py-1.5 rounded-lg"><span class="material-symbols-outlined text-sm">upload</span> ' + (b.imagem_cel ? 'Trocar arte de celular' : 'Enviar arte de celular') + '<input type="file" accept="image/jpeg,image/png,image/webp" class="hidden bn-file" data-tipo="banner_cel"></label>' +
                    (b.imagem_cel ? '<button type="button" class="bn-sem-cel text-[11px] text-sky-400">Remover arte de celular</button>' : '') +
                    '<button type="button" class="bn-ocultar inline-flex items-center gap-1 text-[11px] bg-slate-700 hover:bg-slate-600 text-white px-3 py-1.5 rounded-lg"><span class="material-symbols-outlined text-sm">' + (b.oculto ? 'visibility' : 'visibility_off') + '</span> ' + (b.oculto ? 'Mostrar' : 'Ocultar') + '</button>' +
                    (b.colecao ? '<a href="/settings-admin/selecoes?n=' + b.colecao + '" class="text-[11px] text-sky-400">Ver SKUs</a>' : '') +
                    '<button type="button" class="bn-del ml-auto text-red-300 hover:text-red-200 text-[11px] inline-flex items-center gap-1"><span class="material-symbols-outlined text-sm">delete</span> Excluir</button>' +
                '</div>' +
                '<p class="bn-msg text-[11px] ' + (b.msg ? 'text-emerald-300' : 'text-amber-300') + '">' + esc(b.msg || (b.oculto ? 'Oculto: não aparece na home.' : b.aviso) || '') + '</p>' +
                (avisoCel(b) ? '<p class="bn-aviso-cel text-[11px] text-amber-300">' + esc(avisoCel(b)) + '</p>' : '') +
            '</div>';
        el.querySelector('.bn-link').addEventListener('input', ev => { b.cta_link = ev.target.value; bannerMudou(); });
        el.querySelector('.bn-destino').addEventListener('change', ev => { b.colecao = +ev.target.value; b.aviso = ''; bannerMudou(); renderBanners(); });
        el.querySelector('.bn-ocultar').addEventListener('click', () => { b.oculto = !b.oculto; bannerMudou(); renderBanners(); });
        el.querySelector('.bn-del').addEventListener('click', () => {
            if (!confirm('Excluir o banner #' + (i + 1) + '? Ele sai da home quando você salvar. A coleção continua em Seleções.')) return;
            BANNERS.splice(BANNERS.indexOf(b), 1); bannerMudou(); renderBanners();
        });
        const semCel = el.querySelector('.bn-sem-cel');
        if (semCel) semCel.addEventListener('click', () => { b.imagem_cel = b.previa_cel = ''; bannerMudou(); renderBanners(); });
        el.querySelectorAll('.bn-file').forEach(inp => inp.addEventListener('change', async function () {
            if (!this.files[0]) return;
            const msg = el.querySelector('.bn-msg');
            msg.textContent = 'Enviando...'; msg.className = 'bn-msg text-[11px] text-slate-400';
            const res = await apiUpload(this.files[0], this.dataset.tipo);
            if (!res.ok) { msg.textContent = res.erro; msg.className = 'bn-msg text-[11px] text-red-300'; this.value = ''; return; }
            // guarda no próprio banner: se a ordem mudou durante o envio, não vai parar no errado
            if (this.dataset.tipo === 'banner_cel') { b.imagem_cel = b.previa_cel = res.url; }
            else { b.imagem = b.previa = res.url; b.titulo = ''; b.perdida = false; }
            b.msg = 'Imagem enviada. Clique em "Salvar banners" para publicar.';
            bannerMudou();
            renderBanners();
        }));
        wireItem(el, syncBannersOrder);
        bannersList.appendChild(el);
    });
}
function syncBannersOrder() {
    const nova = [...bannersList.querySelectorAll('.sortable-item')].map(el => BANNERS[+el.dataset.idx]);
    if (nova.some((b, i) => b !== BANNERS[i])) bannerMudou();
    BANNERS = nova;
    renderBanners();
}
document.getElementById('add-banner').addEventListener('click', () => {
    BANNERS.push({ imagem: '', imagem_cel: '', previa_cel: '', titulo: '', cta_link: '', colecao: COLECOES.length ? COLECOES[0].id : 0, oculto: false, aviso: '' });
    bannerMudou();
    renderBanners();
});
enableSort(bannersList, syncBannersOrder);
document.getElementById('form-banners').addEventListener('submit', ev => {
    const vazio = BANNERS.findIndex(b => !b.imagem || b.perdida);
    if (vazio >= 0) {
        ev.preventDefault();
        alert('O banner #' + (vazio + 1) + ' está sem a arte de computador. Envie a arte ou exclua esse banner.');
        return;
    }
    document.getElementById('banners-json').value = JSON.stringify(BANNERS.map(b => ({ imagem: b.imagem, imagem_cel: b.imagem_cel, titulo: b.titulo, cta_link: b.cta_link, colecao: b.colecao, oculto: b.oculto })));
});
renderBanners();

/* Salvar com envio em andamento gravaria sem a imagem nova */
document.addEventListener('submit', ev => {
    if (enviando > 0) {
        ev.preventDefault();
        ev.stopPropagation();
        alert('Aguarde o envio da imagem terminar para salvar.');
    }
}, true);

/* ---------- CATEGORIAS (serializa no submit) ---------- */
document.querySelector('#categorias form').addEventListener('submit', () => {
    document.getElementById('cats-json').value = JSON.stringify(CATS);
});

/* ---------- TOPS ---------- */
document.querySelectorAll('[data-top]').forEach(function (listEl) {
    const chave = listEl.dataset.top;
    const form = listEl.closest('form');
    const jsonInp = form.querySelector('.top-json');
    const msgEl = form.querySelector('.top-msg');

    function render() {
        listEl.innerHTML = '';
        (TOPS[chave] || []).forEach((p, i) => {
            const el = document.createElement('div');
            el.className = 'sortable-item bg-slate-900 border border-slate-700 rounded-xl p-2.5 flex items-center gap-3';
            el.dataset.sku = p.sku;
            el.innerHTML =
                '<span class="material-symbols-outlined text-slate-500" title="Arraste">drag_indicator</span>' +
                '<span class="text-[10px] font-black text-sky-400 w-10">Top ' + (i + 1) + '</span>' +
                '<img src="' + esc(p.imagem) + '" class="w-10 h-10 rounded-lg object-contain bg-slate-800 border border-slate-700">' +
                '<div class="flex-grow min-w-0"><strong class="block text-xs text-slate-100 truncate">' + esc(p.nome) + '</strong><span class="text-[10px] text-slate-500">SKU: ' + esc(p.sku) + '</span></div>' +
                '<button type="button" class="rm text-red-300 hover:text-red-200"><span class="material-symbols-outlined text-base">close</span></button>';
            el.querySelector('.rm').addEventListener('click', () => { TOPS[chave].splice(i, 1); render(); });
            wireItem(el, syncOrder);
            listEl.appendChild(el);
        });
    }
    function syncOrder() {
        const order = [...listEl.querySelectorAll('.sortable-item')].map(el => el.dataset.sku);
        TOPS[chave] = order.map(sku => (TOPS[chave] || []).find(p => p.sku === sku)).filter(Boolean);
        render();
    }
    enableSort(listEl, syncOrder);

    const input = form.querySelector('.top-sku-input');
    async function add() {
        const sku = input.value.trim();
        if (!sku) return;
        msgEl.textContent = 'Buscando...'; msgEl.className = 'top-msg text-[11px] text-slate-400 block mb-2';
        const res = await apiSku(sku);
        if (!res.ok) { msgEl.textContent = res.erro; msgEl.className = 'top-msg text-[11px] text-red-300 block mb-2'; return; }
        TOPS[chave] = TOPS[chave] || [];
        if (TOPS[chave].some(p => p.sku === res.produto.sku_pai)) { msgEl.textContent = 'Esse produto já está na lista.'; return; }
        TOPS[chave].push({ sku: res.produto.sku_pai, nome: res.produto.nome, imagem: res.produto.imagem });
        input.value = ''; msgEl.textContent = ''; render();
    }
    form.querySelector('.top-sku-add').addEventListener('click', add);
    input.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); add(); } });

    form.addEventListener('submit', () => { jsonInp.value = JSON.stringify((TOPS[chave] || []).map(p => p.sku)); });
    render();
});
</script>
