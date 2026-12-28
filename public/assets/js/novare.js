/* Novare Brindes — interações (vanilla, sem dependências) */
(function () {
    'use strict';

    /* ---------- Menu mobile ---------- */
    const menuBtn = document.querySelector('[data-menu]');
    if (menuBtn) {
        const links = document.querySelector('.nav-links');
        menuBtn.addEventListener('click', function () {
            const open = links.classList.toggle('open');
            menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    /* ---------- Altura da tarja: o menu fixo para logo abaixo dela ---------- */
    const faixa = document.querySelector('.tarja');
    if (faixa && window.ResizeObserver) {
        new ResizeObserver(function () {
            document.documentElement.style.setProperty('--tarja', faixa.offsetHeight + 'px');
        }).observe(faixa);
    }

    /* ---------- Tarja do topo: frases em slide, 3 s cada ---------- */
    const tarja = document.querySelector('[data-tarja]');
    if (tarja && tarja.children.length > 1) {
        const frases = Array.from(tarja.children);
        let atual = 0;
        let parada = false;
        // quem passa o mouse ou chega pelo teclado consegue ler com calma
        ['mouseenter', 'focusin'].forEach(function (ev) { tarja.addEventListener(ev, function () { parada = true; }); });
        ['mouseleave', 'focusout'].forEach(function (ev) { tarja.addEventListener(ev, function () { parada = false; }); });
        setInterval(function () {
            if (parada || document.hidden) return;
            const sai = frases[atual];
            atual = (atual + 1) % frases.length;
            const entra = frases[atual];
            // volta para a direita sem animar (está invisível), para sempre entrar pelo mesmo lado
            entra.style.transition = 'none';
            entra.classList.remove('saiu');
            void entra.offsetWidth;
            entra.style.transition = '';
            sai.classList.remove('ativa');
            sai.classList.add('saiu');
            sai.setAttribute('aria-hidden', 'true');
            entra.classList.add('ativa');
            entra.removeAttribute('aria-hidden');
        }, 3000);
    }

    /* ---------- Selects/inputs que enviam o form ao mudar ---------- */
    document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () {
            if (el.form) el.form.submit();
        });
    });

    // idioma da página: o servidor escreve no <html lang> (Idioma.php)
    const ingles = document.documentElement.lang === 'en';

    /* ---------- Busca: sugestões enquanto digita ---------- */
    const busca = document.querySelector('[data-busca]');
    if (busca && window.fetch) {
        const campo = busca.querySelector('input[name="q"]');
        const MUDAS = ['de', 'da', 'do', 'com', 'para', 'em', 'e', 'c', 'p', 'the', 'with', 'for', 'and', 'of'];
        let indice = null;     // [{nome, url, foto, reserva, sku, palavras, extra}]
        let erros = {};
        let pedido = null;
        let ativo = -1;

        const normal = function (t) { return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); };
        const cortar = function (t) { return normal(t).split(/[^a-z0-9]+/).filter(Boolean); };

        const painel = document.createElement('div');
        painel.className = 'sug';
        painel.id = 'busca-sugestoes';
        painel.hidden = true;
        painel.setAttribute('role', 'listbox');
        painel.setAttribute('aria-label', ingles ? 'Suggestions' : 'Sugestões');
        campo.parentNode.appendChild(painel);
        campo.setAttribute('role', 'combobox');
        campo.setAttribute('aria-autocomplete', 'list');
        campo.setAttribute('aria-controls', painel.id);
        campo.setAttribute('aria-expanded', 'false');

        function carregar() {
            if (pedido) return;
            pedido = fetch(busca.dataset.indice)
                .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
                .then(function (d) {
                    erros = d.erros || {};
                    indice = d.itens.map(function (i) {
                        return { nome: i[0], url: i[1], foto: i[2], reserva: i[5] || '', sku: i[3], skuBusca: normal(i[3]).replace(/[^a-z0-9]/g, ''), palavras: cortar(i[0]), extra: i[4] ? cortar(i[4]) : [] };
                    });
                    if (document.activeElement === campo) mostrar();
                })
                .catch(function () { pedido = null; }); // sem a lista, a busca normal continua valendo
        }

        // formas aceitas de uma palavra: como veio, sem o plural e com o erro comum corrigido
        function formas(t, corrige) {
            const f = [t];
            if (t.length > 3 && t.slice(-1) === 's') f.push(t.slice(0, -1));
            if (corrige && erros[t]) f.push(normal(erros[t]).split(' ')[0]);
            return f;
        }

        // onde fica o que o produto é: em português na primeira palavra ("Caneta Metal"),
        // em inglês na última antes da medida ou do "with" ("Metal Pen 14cm with Case")
        function nucleo(palavras) {
            if (!ingles) return 0;
            const fim = palavras.findIndex(function (w) { return w === 'with' || /\d/.test(w); });
            return Math.max(0, (fim < 0 ? palavras.length : fim) - 1);
        }

        function procurar(termos, corrige) {
            const listas = termos.map(function (t) { return formas(t, corrige); });
            const achados = [];
            indice.forEach(function (p, ordem) {
                const centro = nucleo(p.palavras);
                let nota = 0;
                let grupo = '';
                for (let i = 0; i < listas.length; i++) {
                    const comeca = function (w) { return listas[i].some(function (f) { return w.indexOf(f) === 0; }); };
                    let pos = p.palavras.findIndex(comeca);
                    if (i === 0) grupo = p.palavras[pos] || '';
                    if (pos >= 0) {
                        nota += Math.abs(pos - centro);
                    } else {
                        pos = p.extra.findIndex(comeca);
                        if (pos < 0) return;
                        nota += 20 + pos;
                        if (i === 0) grupo = p.palavras[centro];
                    }
                }
                achados.push({ p: p, nota: nota, ordem: ordem, grupo: grupo });
            });
            return achados.sort(function (a, b) { return a.nota - b.nota || a.ordem - b.ordem; });
        }

        // "ca" mostra uma caneta, uma caneca, um caderno... em vez de seis canetas iguais
        function variar(achados, limite, termos) {
            const grupos = new Map();
            achados.forEach(function (a) {
                const g = a.grupo;
                if (!grupos.has(g)) grupos.set(g, []);
                grupos.get(g).push(a.p);
            });
            const saida = [];
            // palavra já completa ("caneta"): os brindes dela primeiro, na ordem da busca
            const exato = formas(termos[0], true).map(function (f) { return grupos.get(f); }).filter(Boolean)
                .sort(function (a, b) { return b.length - a.length; })[0];
            if (exato) {
                exato.slice(0, limite).forEach(function (p) { saida.push(p); });
                formas(termos[0], true).forEach(function (f) { if (grupos.get(f) === exato) grupos.delete(f); });
            }
            const ordem = Array.from(grupos.values()).sort(function (a, b) { return b.length - a.length; });
            for (let volta = 0; saida.length < limite; volta++) {
                let pegou = false;
                ordem.forEach(function (g) { if (g[volta] && saida.length < limite) { saida.push(g[volta]); pegou = true; } });
                if (!pegou) break;
            }
            return saida;
        }

        // termos mais comuns que começam com o que foi digitado: "ca" → Caneta, Caneca, Caderno
        function completar(achados, termos) {
            const contas = new Map();
            const ultimo = termos[termos.length - 1];
            achados.forEach(function (a) {
                const w = a.p.nome.split(/\s+/);
                const n = cortar(a.p.nome);
                if (ingles && termos.length === 1) {
                    // "pe" → "Pen": o termo é a própria palavra encontrada
                    if (a.nota > 0 || !a.grupo || /\d/.test(a.grupo)) return;
                    const t = a.grupo.charAt(0).toUpperCase() + a.grupo.slice(1);
                    contas.set(a.grupo, { termo: t, qtd: (contas.has(a.grupo) ? contas.get(a.grupo).qtd : 0) + 1 });
                    return;
                }
                if (!termos.every(function (t, i) { return n[i] && formas(t, true).some(function (f) { return n[i].indexOf(f) === 0; }); })) return;
                let fim = termos.length;
                // a palavra já está completa: sugere a próxima ("caneta" → "Caneta Metal")
                if (n[fim - 1] === ultimo) {
                    while (w[fim] && MUDAS.indexOf(normal(w[fim]).replace(/[^a-z]/g, '')) >= 0) fim++;
                    fim++;
                }
                if (fim > w.length || /\d|[()\/]/.test(w.slice(0, fim).join(''))) return;
                const termo = w.slice(0, fim).join(' ');
                const c = normal(termo);
                contas.set(c, { termo: contas.has(c) ? contas.get(c).termo : termo, qtd: (contas.has(c) ? contas.get(c).qtd : 0) + 1 });
            });
            return Array.from(contas.values()).filter(function (t) { return normal(t.termo) !== termos.join(' '); })
                .sort(function (a, b) { return b.qtd - a.qtd; }).slice(0, 5);
        }

        // nome com o trecho digitado em destaque (sempre como texto, nunca como HTML)
        function destacar(el, texto, termos) {
            texto.split(/(\s+)/).forEach(function (parte) {
                const n = normal(parte);
                const t = termos.filter(function (x) { return n.indexOf(x) === 0; }).sort(function (a, b) { return b.length - a.length; })[0];
                if (!t || n.length !== parte.length) { el.appendChild(document.createTextNode(parte)); return; }
                const b = document.createElement('b');
                b.textContent = parte.slice(0, t.length);
                el.appendChild(b);
                el.appendChild(document.createTextNode(parte.slice(t.length)));
            });
        }

        function opcao(href, tipo, classe) {
            const a = document.createElement('a');
            a.href = href;
            a.className = classe;
            a.dataset.tipo = tipo;
            a.tabIndex = -1;
            a.setAttribute('role', 'option');
            a.setAttribute('aria-selected', 'false');
            return a;
        }
        function criar(tag, classe, texto) {
            const el = document.createElement(tag);
            el.className = classe;
            if (texto) el.textContent = texto;
            return el;
        }

        function fechar() {
            painel.hidden = true;
            ativo = -1;
            campo.setAttribute('aria-expanded', 'false');
            campo.removeAttribute('aria-activedescendant');
        }

        function mostrar() {
            const texto = campo.value.trim();
            const termos = cortar(texto).filter(function (t, i, l) { return i === l.length - 1 || MUDAS.indexOf(t) < 0; });
            if (!indice || normal(texto).replace(/[^a-z0-9]/g, '').length < 2 || !termos.length) { fechar(); return; }

            const codigo = normal(texto).replace(/[^a-z0-9]/g, '');
            let achados = procurar(termos, false);
            if (!achados.length) achados = procurar(termos, true);
            const porCodigo = /\d/.test(codigo) && codigo.length > 2 ? indice.filter(function (p) { return p.skuBusca.indexOf(codigo) === 0; }) : [];
            const produtos = porCodigo.concat(variar(achados, 6, termos).filter(function (p) { return porCodigo.indexOf(p) < 0; })).slice(0, 6);
            const sugestoes = completar(achados, termos);

            painel.textContent = '';
            const rolagem = criar('div', 'sug-rolagem');
            if (sugestoes.length) {
                rolagem.appendChild(criar('div', 'sug-titulo', ingles ? 'Suggestions' : 'Sugestões'));
                sugestoes.forEach(function (s) {
                    const a = opcao('/busca?q=' + encodeURIComponent(s.termo.toLowerCase()), 'termo', 'sug-termo');
                    a.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m20 20-4.8-4.8"/></svg>';
                    const nome = criar('span', '');
                    destacar(nome, s.termo, termos);
                    a.appendChild(nome);
                    a.appendChild(criar('span', 'sug-qtd', String(s.qtd)));
                    rolagem.appendChild(a);
                });
            }
            if (produtos.length) {
                const lista = criar('div', 'sug-produtos');
                lista.appendChild(criar('div', 'sug-titulo', ingles ? 'Products' : 'Brindes'));
                produtos.forEach(function (p) {
                    const a = opcao(p.url, 'produto', '');
                    const foto = criar('img', 'sug-foto');
                    foto.alt = '';
                    foto.width = foto.height = 52;
                    foto.decoding = 'async';
                    foto.onerror = function () {
                        // uma troca só: a nossa foto pela da XBZ; se nem ela abrir, fica sem foto
                        if (p.reserva) { p.foto = p.reserva; p.reserva = ''; foto.src = p.foto; } else { foto.style.visibility = 'hidden'; }
                    };
                    foto.src = p.foto;
                    const nome = criar('span', 'sug-nome');
                    destacar(nome, p.nome, termos);
                    nome.appendChild(criar('small', '', 'SKU: ' + p.sku));
                    a.appendChild(foto);
                    a.appendChild(nome);
                    lista.appendChild(a);
                });
                rolagem.appendChild(lista);
                if (achados.length > produtos.length && codigo.length > 2) {
                    const todos = opcao('/busca?q=' + encodeURIComponent(texto), 'todos', 'sug-todos');
                    todos.textContent = ingles ? 'See all results for "' + texto + '"' : 'Ver todos os resultados para "' + texto + '"';
                    rolagem.appendChild(todos);
                }
            } else {
                rolagem.appendChild(criar('div', 'sug-vazio', ingles ? 'Nothing found with this name. Try another word, such as pen, bottle or backpack.' : 'Nada encontrado com esse nome. Tente outra palavra, como caneta, garrafa ou mochila.'));
            }
            painel.appendChild(rolagem);
            painel.querySelectorAll('a').forEach(function (a, i) { a.id = 'sug-' + i; });
            ativo = -1;
            campo.removeAttribute('aria-activedescendant');
            painel.hidden = false;
            campo.setAttribute('aria-expanded', 'true');
        }

        campo.addEventListener('focus', function () { carregar(); mostrar(); });
        campo.addEventListener('input', function () { carregar(); mostrar(); });
        campo.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !painel.hidden) { e.preventDefault(); fechar(); return; }
            const itens = painel.hidden ? [] : painel.querySelectorAll('a');
            if (!itens.length) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (itens[ativo]) { itens[ativo].classList.remove('ativo'); itens[ativo].setAttribute('aria-selected', 'false'); }
                ativo = (ativo + (e.key === 'ArrowDown' ? 1 : (ativo < 0 ? 0 : -1)) + itens.length) % itens.length;
                itens[ativo].classList.add('ativo');
                itens[ativo].setAttribute('aria-selected', 'true');
                itens[ativo].scrollIntoView({ block: 'nearest' });
                campo.setAttribute('aria-activedescendant', itens[ativo].id);
            } else if (e.key === 'Enter' && itens[ativo]) {
                e.preventDefault();
                itens[ativo].click();
            } else if (e.key === 'Tab') {
                fechar();
            }
        });
        // clicar numa sugestão não pode tirar o foco do campo antes da hora
        painel.addEventListener('mousedown', function (e) { if (e.target.closest('a')) e.preventDefault(); });
        painel.addEventListener('click', function (e) {
            const a = e.target.closest('a');
            if (a) pushEvent('busca_sugestao', { termo: campo.value.trim(), tipo: a.dataset.tipo, destino: a.getAttribute('href') });
        });
        document.addEventListener('pointerdown', function (e) { if (!busca.contains(e.target)) fechar(); });
        // o navegador pode devolver o foco ao campo antes deste arquivo rodar
        if (document.activeElement === campo) carregar();
    }

    /* ---------- Pop up de saída: uma única vez por visitante ---------- */
    const saida = document.querySelector('[data-saida]');
    if (saida && saida.showModal && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        const CHAVE = 'novare_saida';
        let visto = false;
        try { visto = !!localStorage.getItem(CHAVE); } catch (e) {}
        const marcar = function () { visto = true; try { localStorage.setItem(CHAVE, new Date().toISOString().slice(0, 10)); } catch (e) {} };
        if (!visto) {
            const foto = saida.querySelector('[data-src]');
            const inicio = Date.now();
            const baixar = function () { setTimeout(function () { foto.src = foto.dataset.src; }, 1500); };
            if (document.readyState === 'complete') baixar(); else window.addEventListener('load', baixar);

            const abrir = function () {
                let outraAba = false;
                try { outraAba = !!localStorage.getItem(CHAVE); } catch (e) {}
                if (visto || outraAba || document.querySelector('dialog[open]')) return;
                marcar();
                if (!foto.src) foto.src = foto.dataset.src;
                saida.showModal();
                pushEvent('popup_saida', { acao: 'abriu', page_location: window.location.href });
            };
            // só a saída pelo topo (fechar a aba, voltar, outro endereço), depois de 3 s na página
            document.documentElement.addEventListener('mouseleave', function (e) {
                if (e.clientY <= 8 && Date.now() - inicio > 3000) abrir();
            });
            // quem já chamou no WhatsApp não precisa ouvir "não vai embora"
            document.addEventListener('click', function (e) { if (e.target.closest('a[href*="wa.me"]')) marcar(); });
            saida.addEventListener('click', function (e) {
                if (e.target === saida || e.target.closest('[data-saida-fechar], a')) saida.close();
            });
        }
    }

    /* ---------- Página de produto: swatches + galeria + CTA ---------- */
    const prod = document.querySelector('[data-produto]');
    if (prod) {
        const dataEl = document.getElementById('variacoes-data');
        let variacoes = [];
        try { variacoes = JSON.parse(dataEl.textContent || '[]'); } catch (e) { variacoes = []; }

        const nome = prod.dataset.nome || '';
        const urlProduto = prod.dataset.url || '';
        const whats = prod.dataset.whats || '';
        const imgMain = document.getElementById('gallery-img');
        const thumbs = document.getElementById('gallery-thumbs');
        const corAtiva = document.getElementById('cor-ativa');
        const skuAtivo = document.getElementById('sku-ativo');
        const cta = document.getElementById('btn-produto-direto') || document.getElementById('cta-whats');
        const swatches = Array.from(document.querySelectorAll('#color-swatches button'));

        function montarMsg(sku) {
            if (ingles) {
                return 'Hi! I found you through your website and I am interested in ' + nome + (sku ? ' (SKU: ' + sku + ')' : '') + '. Could you send me a quote?';
            }
            var msg = 'Olá, tudo bem? Eu vim através do site e gostei do produto ' + nome;
            if (sku) msg += ' (SKU: ' + sku + ')';
            return msg + ', poderia fazer um orçamento?';
        }

        // Definição dos 5 ângulos de fallback com seus estilos CSS e tooltips descritivos em português (Aprovado em /grill-me)
        const angulosFallback = [
            {
                nome: ingles ? 'Main' : 'Principal',
                style: 'transform: none; transform-origin: center;',
                thumbStyle: 'transform: scale(0.95);'
            },
            {
                nome: ingles ? '3D View' : 'Perspectiva 3D',
                style: 'transform: scale(1.1) rotate(2.5deg) skewY(1deg); filter: drop-shadow(0 6px 12px rgba(0,0,0,0.08));',
                thumbStyle: 'transform: scale(0.9) rotate(2.5deg) skewY(1deg);'
            },
            {
                nome: ingles ? 'Detail (Logo)' : 'Detalhe (Logo)',
                style: 'transform: scale(1.55); transform-origin: center;',
                thumbStyle: 'transform: scale(1.35); transform-origin: center;'
            },
            {
                nome: ingles ? 'Mirrored Back' : 'Verso Espelhado',
                style: 'transform: scaleX(-1);',
                thumbStyle: 'transform: scaleX(-0.95);'
            },
            {
                nome: ingles ? 'Top Close-Up' : 'Foco Superior',
                style: 'transform: scale(1.75); transform-origin: top;',
                thumbStyle: 'transform: scale(1.4); transform-origin: top;'
            }
        ];

        function selecionar(idx) {
            const v = variacoes[idx];
            if (!v) return;

            // Galeria Inteligente de 5 Ângulos Dinâmicos (Aprovado em /grill-me)
            let imgs = (v.imagens && v.imagens.length) ? v.imagens : (imgMain ? [imgMain.src] : []);
            
            // Força reset de estilo do main image antes de carregar nova variação
            if (imgMain) {
                imgMain.style.cssText = 'transition: all 0.4s ease-out; transform: none; transform-origin: center;';
            }

            if (thumbs) {
                thumbs.innerHTML = '';

                // Se houver apenas 1 imagem cadastrada, geramos os 5 ângulos de fallback via CSS
                if (imgs.length === 1 && imgs[0] !== '') {
                    const src = imgs[0];
                    if (imgMain) imgMain.src = src;

                    angulosFallback.forEach(function (ang, i) {
                        const b = document.createElement('button');
                        b.type = 'button';
                        b.className = i === 0 ? 'active relative overflow-hidden group/thumb' : 'relative overflow-hidden group/thumb';
                        b.title = ang.nome;
                        
                        // Cria thumbnail com o efeito reduzido aplicado na imagem
                        b.innerHTML = '<div class="w-full h-full flex items-center justify-center overflow-hidden rounded">' +
                            '<img src="' + src + '" alt="' + ang.nome + '" style="' + ang.thumbStyle + ' transition: all 0.2s;" class="object-contain w-full h-full">' +
                            '</div>' +
                            '<span class="absolute bottom-0 inset-x-0 bg-slate-900/80 text-white text-[8px] font-bold uppercase py-0.5 text-center translate-y-full group-hover/thumb:translate-y-0 transition-transform duration-200 pointer-events-none">' + ang.nome + '</span>';
                        
                        b.addEventListener('click', function () {
                            if (imgMain) {
                                // Efeito de opacidade suave no clique
                                imgMain.style.opacity = '0';
                                setTimeout(function () {
                                    imgMain.src = src;
                                    imgMain.style.cssText = 'transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94); ' + ang.style;
                                    imgMain.style.opacity = '1';
                                }, 150);
                            }
                            thumbs.querySelectorAll('button').forEach(function (x) { x.classList.remove('active'); });
                            b.classList.add('active');
                        });
                        thumbs.appendChild(b);
                    });
                } else {
                    // Caso contrário, usamos as imagens disponíveis de forma padrão
                    if (imgMain && imgs[0]) imgMain.src = imgs[0];
                    imgs.forEach(function (src, i) {
                        const b = document.createElement('button');
                        b.type = 'button';
                        b.className = i === 0 ? 'active' : '';
                        b.innerHTML = '<img src="' + src + '" alt="' + (ingles ? 'Angle ' : 'Ângulo ') + (i+1) + '" loading="lazy" class="object-contain">';
                        b.addEventListener('click', function () {
                            if (imgMain) {
                                imgMain.style.opacity = '0';
                                setTimeout(function () {
                                    imgMain.src = src;
                                    imgMain.style.cssText = 'transition: all 0.4s ease-out; transform: none;';
                                    imgMain.style.opacity = '1';
                                }, 150);
                            }
                            thumbs.querySelectorAll('button').forEach(function (x) { x.classList.remove('active'); });
                            b.classList.add('active');
                        });
                        thumbs.appendChild(b);
                    });
                }
            }

            // textos + sku
            if (corAtiva) corAtiva.textContent = v.cor || '';
            if (skuAtivo) skuAtivo.textContent = v.sku || '';

            // CTA WhatsApp da variação ativa (usa o SKU da cor selecionada)
            if (cta && whats) {
                cta.href = 'https://wa.me/' + whats + '?text=' + encodeURIComponent(montarMsg(v.sku || ''));
            }

            swatches.forEach(function (s) { s.classList.remove('active'); });
            if (swatches[idx]) swatches[idx].classList.add('active');
        }

        swatches.forEach(function (s) {
            s.addEventListener('click', function () { selecionar(parseInt(s.dataset.index, 10) || 0); });
        });
        if (variacoes.length) selecionar(0);
    }

    /* ---------- Widget de chat (assistente IA Sophia com upload/Ctrl+V) ---------- */
    const fabs = document.querySelectorAll('[data-chat-open]');
    const panel = document.getElementById('chat-panel');
    if (fabs.length && panel) {
        const body = document.getElementById('chat-body');
        const form = document.getElementById('chat-form');
        const input = document.getElementById('chat-input');
        const balloon = document.getElementById('chat-balloon');
        
        // Elementos de Upload Multimodal
        const attachBtn = document.getElementById('chat-attach-btn');
        const fileInput = document.getElementById('chat-file');
        const previewContainer = document.getElementById('chat-preview-container');
        const previewImg = document.getElementById('chat-preview-img');
        const previewName = document.getElementById('chat-preview-name');
        const previewCancel = document.getElementById('chat-preview-cancel');

            // Gerenciamento de persistência de sessão (Sophia Chat) com limpeza sob recarregamento (F5)
            try {
                const navigation = performance.getEntriesByType('navigation')[0];
                if (navigation && navigation.type === 'reload') {
                    sessionStorage.removeItem('sophia_chat_history');
                    sessionStorage.removeItem('sophia_chat_html');
                }
            } catch (e) {}

            let historico = [];
            try {
                historico = JSON.parse(sessionStorage.getItem('sophia_chat_history') || '[]');
            } catch (e) {
                historico = [];
            }

            let carregando = false;
            let imagemBase64 = null; // Guarda a imagem anexada/colada

            function salvarSessao() {
                try {
                    sessionStorage.setItem('sophia_chat_history', JSON.stringify(historico));
                    sessionStorage.setItem('sophia_chat_html', body.innerHTML);
                } catch (e) {}
            }

            // Restaura o histórico visual caso exista na navegação interna
            try {
                const savedHtml = sessionStorage.getItem('sophia_chat_html');
                if (savedHtml && body) {
                    body.innerHTML = savedHtml;
                    body.scrollTop = body.scrollHeight;
                }
            } catch (e) {}

        // Animação de fade-in tardia do balão lateral (1.5 segundos após load)
        if (balloon) {
            setTimeout(function () {
                balloon.classList.remove('opacity-0', 'translate-x-[10px]', 'pointer-events-none');
                balloon.classList.add('opacity-100', 'translate-x-0', 'pointer-events-auto');
                
                // Ativa pulso sutil de tempos em tempos
                setInterval(function () {
                    if (!panel.classList.contains('open')) {
                        balloon.style.transform = 'translateY(-4px)';
                        setTimeout(function () {
                            balloon.style.transform = 'translateY(0)';
                        }, 500);
                    }
                }, 30000);
            }, 1500);
        }

        // Abre o chat ao clicar nos gatilhos
        fabs.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const open = panel.classList.toggle('open');
                panel.setAttribute('aria-hidden', open ? 'false' : 'true');
                if (open) {
                    input.focus();
                    if (balloon) {
                        balloon.classList.add('opacity-0', 'pointer-events-none');
                    }
                }
            });
        });

        const closeBtn = document.getElementById('chat-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                panel.classList.remove('open');
                panel.setAttribute('aria-hidden', 'true');
                if (balloon) {
                    balloon.classList.remove('opacity-0', 'pointer-events-none');
                }
            });
        }

        // Lógica de pré-visualização de arquivos de imagem
        function processarArquivoImagem(file) {
            if (!file || !file.type.startsWith('image/')) return;

            const reader = new FileReader();
            reader.onload = function (e) {
                imagemBase64 = e.target.result;
                if (previewImg && previewName && previewContainer) {
                    previewImg.src = imagemBase64;
                    previewName.textContent = file.name || 'print_clipboard.png';
                    previewContainer.classList.remove('hidden');
                    body.scrollTop = body.scrollHeight;
                }
            };
            reader.readAsDataURL(file);
        }

        // Trigger manual de seleção de arquivo
        if (attachBtn && fileInput) {
            attachBtn.addEventListener('click', function () {
                fileInput.click();
            });
            fileInput.addEventListener('change', function () {
                if (fileInput.files && fileInput.files[0]) {
                    processarArquivoImagem(fileInput.files[0]);
                }
            });
        }

        // Captura de eventos 'paste' (Ctrl+V) no input (Multimodalidade)
        if (input) {
            input.addEventListener('paste', function (e) {
                const items = (e.clipboardData || window.clipboardData).items;
                for (let i = 0; i < items.length; i++) {
                    if (items[i].type.indexOf('image') !== -1) {
                        const file = items[i].getAsFile();
                        processarArquivoImagem(file);
                        e.preventDefault(); // Evita colar texto com metadados do clipboard
                        break;
                    }
                }
            });

            // Drag and drop de imagens no painel
            panel.addEventListener('dragover', function (e) {
                e.preventDefault();
            });
            panel.addEventListener('drop', function (e) {
                e.preventDefault();
                if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                    processarArquivoImagem(e.dataTransfer.files[0]);
                }
            });
        }

        // Cancelar imagem anexada
        if (previewCancel) {
            previewCancel.addEventListener('click', function () {
                cancelarAnexo();
            });
        }

        function cancelarAnexo() {
            imagemBase64 = null;
            if (fileInput) fileInput.value = '';
            if (previewContainer) {
                previewContainer.classList.add('hidden');
                if (previewImg) previewImg.src = '';
            }
        }

        function addMsg(texto, classe, imgBase64 = null) {
            const div = document.createElement('div');
            div.className = 'chat-msg ' + classe;
            
            if (texto) {
                const p = document.createElement('span');
                p.textContent = texto;
                div.appendChild(p);
            }

            // Exibe a imagem de forma integrada na bolha do chat do usuário
            if (imgBase64) {
                const img = document.createElement('img');
                img.src = imgBase64;
                img.alt = 'Imagem enviada';
                img.className = 'rounded-lg max-w-full max-h-32 object-contain mt-1.5 border border-white/20 block';
                div.appendChild(img);
            }

            body.appendChild(div);
            body.scrollTop = body.scrollHeight;
            salvarSessao();
            return div;
        }

        function addTyping() {
            const div = document.createElement('div');
            div.className = 'chat-msg bot';
            div.innerHTML = '<div class="chat-typing"><span></span><span></span><span></span></div>';
            body.appendChild(div);
            body.scrollTop = body.scrollHeight;
            return div;
        }

        function addProdutos(produtos) {
            if (!produtos || !produtos.length) return;
            const wrap = document.createElement('div');
            wrap.className = 'chat-msg bot chat-suggestions';
            
            // Limitamos a sugestão a exatamente 3 produtos quando for uma busca por imagem
            const limite = imagemBase64 ? 3 : 6;
            const prodsExibidos = produtos.slice(0, limite);

            prodsExibidos.forEach(function (p) {
                const a = document.createElement('a');
                a.className = 'chat-prod';
                a.href = p.url;
                a.innerHTML =
                    (p.imagem ? '<img src="' + p.imagem + '" alt="" class="object-contain">' : '') +
                    '<div class="info"><strong>' + (p.nome || '') + '</strong></div>';
                wrap.appendChild(a);
            });
            body.appendChild(wrap);
            body.scrollTop = body.scrollHeight;
            salvarSessao();
        }

        form.addEventListener('submit', function (ev) {
            ev.preventDefault();
            const texto = (input.value || '').trim();
            
            // Bloqueia submit vazio se não houver imagem
            if ((!texto && !imagemBase64) || carregando) return;

            // Adiciona mensagem do usuário com ou sem imagem integrada
            addMsg(texto, 'user', imagemBase64);
            
            historico.push({ role: 'user', texto: texto });
            salvarSessao();
            
            input.value = '';
            carregando = true;
            
            const typing = addTyping();
            
            // Salva a imagem a ser enviada e limpa a prévia
            const imgDataParaEnviar = imagemBase64;
            cancelarAnexo();

            fetch('/api/agent.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    mensagens: historico,
                    imagem: imgDataParaEnviar
                })
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    typing.remove();
                    const resposta = data.resposta || 'Desculpe, não consegui processar agora. Tente novamente.';
                    addMsg(resposta, 'bot');
                    historico.push({ role: 'assistant', texto: resposta });
                    addProdutos(data.produtos);
                    salvarSessao();
                })
                .catch(function () {
                    typing.remove();
                    addMsg('Tivemos um problema de conexão. Tente novamente em instantes.', 'bot');
                })
                .finally(function () { carregando = false; });
        });
    }

    /* ---------- Google Tag Manager / Analytics DataLayer Helper ---------- */
    window.dataLayer = window.dataLayer || [];
    function pushEvent(event, params) {
        try {
            window.dataLayer.push(Object.assign({ event: event }, params || {}));
        } catch (err) {
            console.warn('[Tracking]', err);
        }
    }

    /* ---------- Rastreamento Global de Cliques no WhatsApp (GTM / GA4 / Google Ads) ---------- */
    document.addEventListener('click', function (e) {
        const link = e.target.closest('a[href*="wa.me"], a[href*="api.whatsapp.com"], a[href*="whatsapp"]');
        if (!link) return;

        const buttonId = link.id || 'whats-generic';
        let prodName = null;
        let prodSku = null;

        const prodEl = document.querySelector('[data-produto]');
        if (prodEl && (buttonId === 'btn-produto-direto' || buttonId === 'cta-whats')) {
            prodName = prodEl.dataset.nome || '';
            const skuEl = document.getElementById('sku-ativo');
            prodSku = skuEl ? skuEl.textContent.trim() : (prodEl.dataset.sku || '');
        }

        pushEvent('whatsapp_click', {
            button_id: buttonId,
            button_text: (link.textContent || '').trim().replace(/\s+/g, ' '),
            product_name: prodName,
            product_sku: prodSku,
            link_url: link.href,
            page_location: window.location.href
        });

        // Evento-chave de conversão (GA4: marcar como key event; dimensão item_id).
        // Sem ele não existe forma de provar retorno de SEO em lead.
        if (link.dataset.evento === 'orcamento_whatsapp') {
            pushEvent('orcamento_whatsapp', {
                item_id: link.dataset.sku || prodSku || '',
                item_name: prodName || '',
                page_location: window.location.href
            });
        }
    });

    /* ---------- Troca de idioma (mostra no GA4 quanta gente pede inglês) ---------- */
    const formIdioma = document.querySelector('[data-idioma]');
    if (formIdioma) {
        formIdioma.addEventListener('submit', function (e) {
            pushEvent('troca_idioma', { idioma: e.submitter ? e.submitter.value : '', page_location: window.location.href });
        });
    }

    /* ---------- Download do catálogo em PDF (página Sobre) ---------- */
    document.addEventListener('click', function (e) {
        const link = e.target.closest('a[data-evento="download_catalogo"]');
        if (!link) return;
        pushEvent('download_catalogo', {
            button_id: link.id || 'catalogo-pdf',
            file_name: 'catalogo-novare-brindes.pdf',
            link_url: link.href,
            page_location: window.location.href
        });
    });

})();

