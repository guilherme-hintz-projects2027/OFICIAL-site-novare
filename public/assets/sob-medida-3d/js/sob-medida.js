/** Telas de /sob-medida-3d: menu, pop up de saída, medição, lista de modelos e pedido pelo WhatsApp. */
(function () {
    'use strict';

    const $ = (s, el = document) => el.querySelector(s);
    const $$ = (s, el = document) => [...el.querySelectorAll(s)];
    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
    const semAcento = (s) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const calmo = matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- medição: os mesmos eventos do resto do site ---------- */
    window.dataLayer = window.dataLayer || [];
    const evento = (nome, dados) => window.dataLayer.push({ event: nome, ...dados, page_location: location.href });
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href*="wa.me"]');
        if (!a) return;
        const nome = a.dataset.nome || null, item = a.dataset.item || null;
        evento('whatsapp_click', { button_id: a.id || 'whats-3d', button_text: a.textContent.trim().replace(/\s+/g, ' '), product_name: nome, product_sku: item, link_url: a.href });
        if (item) evento('orcamento_whatsapp', { item_id: item, item_name: nome });
    });

    /* ---------- topo, vídeo e avaliações ---------- */
    const menu = $('.menu');
    menu.onclick = () => menu.setAttribute('aria-expanded', String(document.body.classList.toggle('menu-aberto')));
    if (calmo) $$('video[autoplay]').forEach((v) => { v.autoplay = false; v.pause(); v.controls = true; });
    $$('[data-rola]').forEach((b) => { b.onclick = () => $('#trilho-falas').scrollBy({ left: 364 * Number(b.dataset.rola), behavior: 'smooth' }); });

    /* ---------- janelas ---------- */
    $$('dialog').forEach((d) => d.addEventListener('click', (e) => { if (e.target === d || e.target.closest('[data-fecha]')) d.close(); }));

    /* ---------- pop up de saída: uma vez por visitante, a mesma regra do site ---------- */
    const saida = $('#saida'), CHAVE = 'novare_saida_3d';
    const jaViu = () => { try { return Boolean(localStorage.getItem(CHAVE)); } catch { return false; } };
    if (saida.showModal && matchMedia('(hover: hover) and (pointer: fine)').matches && !jaViu()) {
        let visto = false;
        const inicio = Date.now(), foto = $('[data-src]', saida);
        const marcar = () => { visto = true; try { localStorage.setItem(CHAVE, new Date().toISOString().slice(0, 10)); } catch { /* sem armazenamento */ } };
        const baixar = () => { if (!foto.src) foto.src = foto.dataset.src; };
        if (document.readyState === 'complete') setTimeout(baixar, 1500); else addEventListener('load', () => setTimeout(baixar, 1500));
        document.documentElement.addEventListener('mouseleave', (e) => {
            if (e.clientY > 8 || Date.now() - inicio < 3000 || visto || jaViu() || $('dialog[open]')) return;
            marcar(); baixar(); saida.showModal();
            evento('popup_saida', { acao: 'abriu' });
        });
        // quem já chamou no WhatsApp não precisa ouvir "não vai embora"
        document.addEventListener('click', (e) => { if (e.target.closest('a[href*="wa.me"]')) marcar(); });
        saida.addEventListener('click', (e) => { if (e.target.closest('a')) saida.close(); });
    }

    /* ---------- daqui para baixo, só a tela de modelos ---------- */
    if (!$('#dados-3d')) return;
    const D = JSON.parse($('#dados-3d').textContent);
    const CORES = Object.entries(D.cores), hex = (nome) => D.cores[nome];
    const zap = (texto) => `https://wa.me/${D.whatsapp}?text=${encodeURIComponent(texto)}`;
    const plural = (n) => (n === 1 ? '1 unidade' : `${n.toLocaleString('pt-BR')} unidades`);
    const foto = (nome) => D.fotos.replace('{foto}', nome);

    /* ---------- ficha de pedido: campos, trava do botão e mensagem ---------- */

    /** campos: [{ id, tipo, rotulo, na, obrigatorio, erro, ... }]. "na" é o nome que aparece na mensagem. */
    class Ficha {
        constructor(form, { titulo, apoio, abertura, linhas = [], campos, botao, aoMudar = () => {} }) {
            Object.assign(this, { form, abertura, linhas, campos, aoMudar });
            this.v = {}; this.tentou = false;
            const p = form.id;
            form.innerHTML = `
                <div class="ficha-corpo">
                ${titulo ? `<h2 id="monta-titulo">${esc(titulo)}</h2>` : ''}${apoio ? `<p class="apoio">${esc(apoio)}</p>` : ''}
                ${campos.map((c) => this.campo(c, p)).join('')}
                <div class="previa"><h3>Sua mensagem</h3><p aria-live="polite"></p></div>
                <p class="aviso" role="alert" hidden></p></div>
                <div class="ficha-pe"><a class="bt bt-cheio" id="${botao.id}" data-item="${botao.item}" data-nome="${esc(botao.nome)}" target="_blank" rel="noopener" data-enviar>${$('#icone-whats').innerHTML}<span>Enviar pelo WhatsApp</span></a></div>`;
            this.botao = $('[data-enviar]', form);
            form.oninput = form.onchange = (e) => this.ler(e);
            form.onsubmit = (e) => { e.preventDefault(); this.botao.click(); };
            form.onclick = (e) => {
                const b = e.target.closest('[data-soma],[data-qtd]');
                if (b) {
                    const i = $('input[inputmode=numeric]', form), n = parseInt(i.value, 10) || 0;
                    i.value = b.dataset.qtd || Math.max(1, n + Number(b.dataset.soma));
                    this.ler();
                }
            };
            this.botao.onclick = (e) => { if (!this.enviar()) e.preventDefault(); };
            this.ler();
        }
        campo(c, p) {
            const id = `${p}-${c.id}`, op = c.obrigatorio ? '' : ' <em>opcional</em>', erro = `<p class="erro" id="${id}-erro" hidden>${esc(c.erro || '')}</p>`;
            if (c.tipo === 'cor') return `<fieldset class="campo" data-campo="${c.id}" aria-describedby="${id}-erro"><legend>${c.rotulo}${op} <output></output></legend><div class="cores">${CORES.map(([n, h], i) => `<label title="${n}"><input type="radio" name="${id}" id="${id}-${i}" value="${n}"><i style="--c:${h}"></i><span class="so-leitor">${n}</span></label>`).join('')}</div>${erro}</fieldset>`;
            if (c.tipo === 'quantidade') return `<div class="campo" data-campo="${c.id}"><label for="${id}">${c.rotulo}${op}</label><div class="qtd"><span class="conta-qtd"><button type="button" data-soma="-1" aria-label="Diminuir">−</button><input id="${id}" inputmode="numeric" autocomplete="off" maxlength="6" placeholder="0" aria-describedby="${id}-erro"><button type="button" data-soma="1" aria-label="Aumentar">+</button></span>${[10, 25, 50, 100].map((n) => `<button type="button" class="atalho" data-qtd="${n}">${n}</button>`).join('')}</div>${erro}</div>`;
            return `<div class="campo" data-campo="${c.id}"><label for="${id}">${c.rotulo}${op}${c.max ? ` <output>0/${c.max}</output>` : ''}</label><input id="${id}" autocomplete="off" ${c.max ? `maxlength="${c.max}"` : ''} placeholder="${esc(c.exemplo || '')}" aria-describedby="${id}-erro">${erro}</div>`;
        }
        valor(c) {
            const el = $(`[data-campo="${c.id}"]`, this.form);
            if (c.tipo === 'cor') return $('input:checked', el)?.value || '';
            if (c.tipo === 'quantidade') { const i = $('input', el), n = i.value.replace(/\D/g, ''); if (n !== i.value) i.value = n; return parseInt(n, 10) || 0; }
            return $('input', el).value.replace(/\s+/g, ' ').trim();
        }
        ler() {
            this.campos.forEach((c) => {
                this.v[c.id] = this.valor(c);
                const o = $(`[data-campo="${c.id}"] output`, this.form);
                if (o) o.textContent = c.tipo === 'cor' ? this.v[c.id] : `${this.v[c.id].length}/${c.max}`;
            });
            this.faltam = this.campos.filter((c) => (c.obrigatorio && !this.v[c.id]) || (c.valida && this.v[c.id] && !c.valida.test(this.v[c.id])));
            this.pronto = !this.faltam.length;
            $('.previa p', this.form).innerHTML = esc(this.mensagem()).replace(/\*(.+?)\*/g, '<b>$1</b>').replace(/\n/g, '<br>');
            this.botao.setAttribute('aria-disabled', String(!this.pronto));
            if (this.pronto) this.botao.href = zap(this.mensagem()); else this.botao.removeAttribute('href');
            this.botao.tabIndex = 0; this.botao.setAttribute('role', this.pronto ? 'link' : 'button');
            if (this.tentou) this.marcar();
            this.aoMudar(this.v);
        }
        mensagem() {
            const itens = [...this.linhas, ...this.campos.filter((c) => this.v[c.id]).map((c) => [c.na || c.rotulo, c.tipo === 'quantidade' ? plural(this.v[c.id]) : this.v[c.id]])];
            return [`${D.saudacao} ${this.abertura}`, itens.map(([a, b]) => `*${a}:* ${b}`).join('\n'), 'Podem me passar o valor e o prazo?'].filter(Boolean).join('\n\n');
        }
        marcar() {
            this.campos.forEach((c) => {
                const el = $(`[data-campo="${c.id}"]`, this.form), ruim = this.faltam.includes(c);
                el.classList.toggle('com-erro', ruim); $('.erro', el).hidden = !ruim;
                $$('input', el).forEach((i) => (ruim ? i.setAttribute('aria-invalid', 'true') : i.removeAttribute('aria-invalid')));
            });
            const a = $('.aviso', this.form);
            a.hidden = this.pronto;
            const nomes = this.faltam.map((c) => c.rotulo.toLowerCase());
            a.textContent = this.pronto ? '' : `Para liberar o envio, preencha: ${nomes.join(', ').replace(/, ([^,]*)$/, ' e $1')}.`;
        }
        enviar() {
            this.tentou = true; this.marcar();
            if (this.pronto) return true;
            $(`[data-campo="${this.faltam[0].id}"] input`, this.form).focus();
            $('.aviso', this.form).scrollIntoView({ block: 'nearest' });
            return false;
        }
    }
    // botão travado continua respondendo ao teclado, para mostrar o que falta
    document.addEventListener('keydown', (e) => {
        if ((e.key === 'Enter' || e.key === ' ') && e.target.matches?.('[data-enviar][aria-disabled=true]')) { e.preventDefault(); e.target.click(); }
    });
    const QUANTIDADE = { id: 'quantidade', tipo: 'quantidade', rotulo: 'Quantidade', obrigatorio: true, erro: 'Informe quantas unidades você quer.' };

    /* ---------- janela do modelo ---------- */

    const monta = $('#monta');
    const temWebGL = (() => { try { return Boolean(document.createElement('canvas').getContext('webgl2')); } catch { return false; } })();
    let motor, palco, vez = 0, aberta = '';
    const carregarMotor = () => (motor ??= import('sob3d/visor'));

    function galeria(item) {
        const fotos = [['estudio', item.slug, 'em fundo claro'], ...item.lugares.map((l) => [l, `${item.slug}-${l}`, D.lugares[l]])];
        $('#monta-fotos').innerHTML = fotos.map(([id, arq, onde]) => `<img data-foto="${id}" src="${foto(arq)}" alt="${esc(`${item.nome} ${onde}`)}">`).join('');
        $('#tiras').innerHTML = '<button type="button" data-ver="3d" hidden>3D</button>' + fotos.map(([id, arq, onde]) => `<button type="button" data-ver="${id}" aria-label="${esc(`${item.nome} ${onde}`)}"><img src="${foto(arq)}" alt=""></button>`).join('');
        ver(item.lugares[0]);
    }
    function ver(qual) {
        $('.monta-ver').dataset.vista = qual;
        $$('#monta-fotos img').forEach((i) => i.classList.toggle('vista', i.dataset.foto === qual));
        $$('#tiras button').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.ver === qual)));
    }
    $('#tiras').onclick = (e) => { const b = e.target.closest('button'); if (b) ver(b.dataset.ver); };

    function abrirModelo(item) {
        const minha = ++vez;
        let cor;
        monta.classList.remove('com-3d');
        galeria(item);
        const ficha = new Ficha($('#form-monta'), {
            titulo: item.nome, apoio: item.uso, abertura: 'e quero um orçamento de modelo pronto.', linhas: [['Modelo', item.nome]],
            botao: { id: 'whats-3d-modelo', item: item.slug, nome: item.nome },
            // escolheu a cor: a peça em 3D aparece pintada
            aoMudar: (v) => { if (palco && minha === vez && v.cor && v.cor !== cor) { cor = v.cor; palco.pintar(hex(cor)); ver('3d'); } },
            campos: [QUANTIDADE,
                { id: 'cor', tipo: 'cor', rotulo: 'Cor', obrigatorio: true, erro: 'Escolha uma cor.' },
                { id: 'obs', tipo: 'texto', rotulo: 'Observação', max: 120, exemplo: 'Ex.: com a nossa logo na frente' }],
        });
        aberta = location.hash;
        if (!monta.open) monta.showModal();
        $('.ficha-corpo', monta).scrollTop = 0;
        evento('modelo_3d', { acao: 'abriu', item_id: item.slug, item_name: item.nome });
        if (!temWebGL) return;
        // navegador antigo ou falha na rede: a janela segue só com as fotos
        carregarMotor().then(({ Palco }) => {
            if (minha !== vez || !monta.open) return;
            palco ??= new Palco($('#palco'));
            palco.ctl.autoRotate = !calmo;
            cor = ficha.v.cor; palco.mostrar(item.slug, { cor: hex(cor) });
            monta.classList.add('com-3d'); $('#tiras [data-ver="3d"]').hidden = false;
            if (cor) ver('3d');
        }).catch(() => {});
    }
    monta.addEventListener('close', () => {
        if (monta.open) return; // já reabriu em outra peça
        vez++; palco?.fim(); palco = null;
        // só limpa o endereço se ele ainda for o da peça fechada: a pessoa pode já ter tocado em outra
        if (location.hash === aberta) history.replaceState(null, '', location.pathname + location.search);
    });

    /* ---------- lista: busca, categoria e ordem ---------- */

    const grade = $('#grade-modelos'), campo = $('#busca-modelo');
    const itens = $$('li', grade).map((li) => {
        const a = $('a', li), nome = $('b', a).textContent, uso = $('small', a).textContent;
        return { li, nome, uso, slug: a.hash.replace('#modelo-', ''), categoria: li.dataset.categoria, lugares: a.dataset.lugares.split(' '), texto: semAcento(`${nome} ${uso} ${li.dataset.categoria}`) };
    });
    let categoria = 'Todos';
    function listar() {
        const alvo = semAcento(campo.value.trim()), ordem = $('#ordem').value;
        const lista = ordem === 'destaque' ? itens : [...itens].sort((a, b) => a.nome.localeCompare(b.nome, 'pt-BR') * (ordem === 'az' ? 1 : -1));
        let n = 0;
        lista.forEach((i) => {
            i.li.hidden = !((categoria === 'Todos' || i.categoria === categoria) && (!alvo || i.texto.includes(alvo)));
            if (!i.li.hidden) n++;
            grade.append(i.li);
        });
        $('#conta').textContent = n ? `${n} ${n === 1 ? 'modelo' : 'modelos'}` : 'Nenhum modelo com esse nome. Veja nos acervos abaixo, a busca já vai com o termo.';
        buscarFora();
    }
    /* acervos externos: levam o termo digitado e recebem o link de volta */
    function buscarFora() {
        const termo = campo.value.trim().replace(/\s+/g, ' ').slice(0, 60), chave = semAcento(termo).replace(/-/g, ' '), ingles = D.ingles[chave] || D.ingles[chave.replace(/s$/, '')];
        $$('#acervos a').forEach((a) => {
            a.href = a.dataset.busca.replace('%s', encodeURIComponent(ingles || termo || 'corporate gift'));
            $('i', a).textContent = termo ? `Buscar “${termo}”` : 'Abrir acervo';
        });
        $('#termo-fora').textContent = !termo ? 'Digite o que procura no campo de busca lá em cima e os botões já levam o termo.'
            : ingles ? `A busca vai em inglês, “${ingles}”, porque esses sites respondem melhor assim.`
                : `A busca já vai com “${termo}”. Se vier pouca coisa, tente o nome em inglês.`;
    }
    $('#fichas').onclick = (e) => {
        const b = e.target.closest('button');
        if (!b) return;
        categoria = b.textContent;
        $$('#fichas button').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
        listar();
    };
    campo.oninput = listar;
    $('#ordem').onchange = listar;
    let medir;
    campo.addEventListener('input', () => { clearTimeout(medir); medir = setTimeout(() => { if (campo.value.trim().length > 2) evento('busca_modelo_3d', { termo: campo.value.trim() }); }, 1200); });
    $('#acervos').addEventListener('click', (e) => { const a = e.target.closest('a'); if (a) evento('acervo_externo_3d', { acervo: $('b', a).textContent, termo: campo.value.trim() }); });
    listar();

    new Ficha($('#form-link'), {
        abertura: 'e achei um modelo em outro site. Quero um orçamento.',
        botao: { id: 'whats-3d-link', item: 'modelo-externo', nome: 'Modelo de outro site' },
        campos: [
            { id: 'link', tipo: 'texto', rotulo: 'Link do modelo', obrigatorio: true, exemplo: 'https://', valida: /^(https?:\/\/)?[^\s/]+\.[^\s]{2,}$/i, erro: 'Cole o endereço da página do modelo.' },
            QUANTIDADE,
        ],
    });

    /* ---------- endereço direto: #modelo-porta-canetas-colmeia ---------- */
    function rota() {
        const item = itens.find((i) => location.hash === `#modelo-${i.slug}`);
        if (item) abrirModelo(item); else if (monta.open) monta.close();
    }
    addEventListener('hashchange', rota);
    rota();
}());
