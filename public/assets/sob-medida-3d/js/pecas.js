/**
 * Peças da linha Sob Medida 3D da Novare: todas modeladas em código, do zero.
 * As fotos do site e o visualizador ao vivo usam as MESMAS peças deste arquivo.
 * Medida interna: 1 unidade = 5 cm aproximados. A peça fica em pé no eixo Y, a partir de y = 0.
 */
import * as THREE from 'three';
import { RoundedBoxGeometry } from 'three/caixa';

const PI = Math.PI;
const V = (x, y, z) => new THREE.Vector3(x, y, z);

/* ---------- materiais ---------- */

/** Desenha as linhas de camada da impressão na luz da peça (não muda a geometria). */
function comCamadas(m, passo = 0.03, forca = 0.2) {
    m.onBeforeCompile = (s) => {
        s.vertexShader = s.vertexShader
            .replace('#include <common>', '#include <common>\nvarying vec3 vMundo;')
            .replace('#include <project_vertex>', '#include <project_vertex>\nvMundo = (modelMatrix * vec4(transformed, 1.)).xyz;');
        s.fragmentShader = s.fragmentShader
            .replace('#include <common>', '#include <common>\nvarying vec3 vMundo;')
            .replace('#include <normal_fragment_maps>', `#include <normal_fragment_maps>
            { vec3 cima = normalize((viewMatrix * vec4(0., 1., 0., 0.)).xyz);
              float f = fwidth(vMundo.y) / ${passo.toFixed(4)};
              float a = ${forca.toFixed(3)} * (1. - smoothstep(.3, .85, f));
              normal = normalize(normal + cima * a * cos(vMundo.y / ${passo.toFixed(4)} * 6.2832)); }`);
    };
    m.customProgramCacheKey = () => `camadas${passo}-${forca}`;
    return m;
}

export function materiais(cor = '#1f8fd0', clara = '#cfe9f8', media = '#0f5f92', base = '#0b2233') {
    const p = (c, r = 0.52, extra = {}) => comCamadas(new THREE.MeshStandardMaterial({ color: c, roughness: r, metalness: 0, ...extra }));
    return {
        cor: p(cor),
        clara: p(clara, 0.55),
        base: p(base, 0.6),
        media: p(media, 0.55),
        metal: new THREE.MeshStandardMaterial({ color: '#c9d6df', roughness: 0.28, metalness: 0.95 }),
        escuro: new THREE.MeshStandardMaterial({ color: '#15181b', roughness: 0.38, metalness: 0.15 }),
        luz: new THREE.MeshStandardMaterial({ color: '#9fe0ff', emissive: '#38bdf8', emissiveIntensity: 2.2, roughness: 0.4 }),
        papel: new THREE.MeshStandardMaterial({ color: '#eef6fb', roughness: 0.85 }),
        vermelho: p('#c8323a', 0.5), laranja: p('#ec8a2b', 0.5),
        acrilico: new THREE.MeshPhysicalMaterial({ color: '#6fd0ff', roughness: 0.08, metalness: 0, transparent: true, opacity: 0.42, clearcoat: 1, side: THREE.DoubleSide, depthWrite: false }),
    };
}

/* ---------- formas de apoio ---------- */

class Peca extends THREE.Group {
    /** junta uma forma na peça: posição, giro (em graus) e escala */
    mais(geo, mat, pos = [0, 0, 0], giro = [0, 0, 0], esc = 1) {
        const o = new THREE.Mesh(geo, mat);
        o.position.set(...pos);
        o.rotation.set(...giro.map((g) => (g * PI) / 180));
        Array.isArray(esc) ? o.scale.set(...esc) : o.scale.setScalar(esc);
        o.castShadow = !mat.transparent;
        o.receiveShadow = true;
        this.add(o);
        return o;
    }
}
const caixa = (w, h, d, r = 0.05) => new RoundedBoxGeometry(w, h, d, 4, Math.min(r, w / 2.01, h / 2.01, d / 2.01));
const cil = (r1, r2, h, n = 64) => new THREE.CylinderGeometry(r1, r2, h, n);
const bola = (r, a = 48) => new THREE.SphereGeometry(r, a, a / 2);
const aro = (r, t, n = 96, arco = PI * 2) => new THREE.TorusGeometry(r, t, 20, n, arco);
const torno = (pts, n = 96) => new THREE.LatheGeometry(pts.map(([x, y]) => new THREE.Vector2(x, y)), n);
const chato = (g) => { const n = g.toNonIndexed(); n.computeVertexNormals(); return n; };

function forma(pts, furos = []) {
    const s = new THREE.Shape(pts.map(([x, y]) => new THREE.Vector2(x, y)));
    furos.forEach((f) => s.holes.push(f));
    return s;
}
function lamina(shape, prof = 0.4, chanfro = 0.05, curva = 24) {
    const g = new THREE.ExtrudeGeometry(shape, { depth: prof - chanfro * 2, bevelEnabled: chanfro > 0, bevelSize: chanfro, bevelThickness: chanfro, bevelSegments: 4, curveSegments: curva });
    g.translate(0, 0, -(prof - chanfro * 2) / 2);
    return g;
}
function anelPlano(re, ri, prof, chanfro = 0.04) {
    const s = new THREE.Shape(); s.absarc(0, 0, re, 0, PI * 2);
    const f = new THREE.Path(); f.absarc(0, 0, ri, 0, PI * 2, true); s.holes.push(f);
    return lamina(s, prof, chanfro, 64);
}
/** casca torcida: vasos e porta canetas. raio(t, ang) define o contorno em cada altura */
function casca(raio, alt, { torcao = 0, parede = 0.07, n = 144, m = 90, fundo = 0.12 } = {}) {
    const pos = [], idx = [];
    const anel = (t, menos) => {
        const y = t * alt;
        for (let i = 0; i <= n; i++) {
            const a = (i / n) * PI * 2, r = raio(t, a) - menos, g = a + torcao * t;
            pos.push(Math.cos(g) * r, y, Math.sin(g) * r);
        }
    };
    const linhas = [];
    for (let j = 0; j <= m; j++) linhas.push([j / m, 0]);
    for (let j = m; j >= 0; j--) if ((j / m) * alt >= fundo) linhas.push([j / m, parede]);
    linhas.forEach(([t, k]) => anel(t, k));
    for (let j = 0; j < linhas.length - 1; j++) for (let i = 0; i < n; i++) {
        const a = j * (n + 1) + i, b = a + n + 1;
        idx.push(a, b, a + 1, b, b + 1, a + 1);
    }
    const c = pos.length / 3, u = (linhas.length - 1) * (n + 1);
    pos.push(0, fundo, 0);
    for (let i = 0; i < n; i++) idx.push(u + i, c, u + i + 1);
    const g = new THREE.BufferGeometry();
    g.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
    g.setIndex(idx); g.computeVertexNormals();
    return g;
}
const poligono = (lados, r, vivo = 0.0) => (t, a) => {
    const s = (PI * 2) / lados, k = ((a % s) + s) % s - s / 2;
    return (r * Math.cos(s / 2)) / Math.cos(k) * (1 - vivo) + r * vivo;
};

/** símbolo oficial da Novare Brindes (o arco dentro do círculo), com a base em y = 0 e altura h */
export function formasSimbolo(h = 2) {
    const R = 61.2, k = h / (R * 2), re = 46.3, ri = 35.4, cy = R - 2.5; // medidas tiradas do logo oficial, com y para cima
    const y = (x) => R - Math.sqrt(R * R - x * x), a = (x) => Math.atan2(y(x) - R, x);
    const fora = new THREE.Shape(), dentro = new THREE.Shape();
    fora.absarc(0, R, R, a(-re), a(re), true); fora.lineTo(re, cy); fora.absarc(0, cy, re, 0, PI, false); fora.lineTo(-re, y(-re));
    dentro.absarc(0, R, R, a(-ri), a(ri), false); dentro.lineTo(ri, cy); dentro.absarc(0, cy, ri, 0, PI, false); dentro.lineTo(-ri, y(-ri));
    return [fora, dentro].map((f) => new THREE.Shape(f.getPoints(48).map((q) => q.multiplyScalar(k))));
}
export const simbolo = (h = 2, prof = 0.5, ch = 0.02) => formasSimbolo(h).map((f) => lamina(f, prof, Math.min(ch, prof / 3), 12));

/* ---------- modelos prontos ---------- */

const MODELOS = {
    'alca-para-sacolas'(P, M) {
        const f = new THREE.Shape(); f.moveTo(-1.3, 0); f.quadraticCurveTo(-1.2, 0.85, 0, 0.9); f.quadraticCurveTo(1.2, 0.85, 1.3, 0); f.lineTo(1.3, -0.45); f.quadraticCurveTo(1.28, -0.8, 0.98, -0.78); f.quadraticCurveTo(0.72, -0.74, 0.74, -0.45); f.lineTo(0.92, -0.45); f.quadraticCurveTo(1.0, -0.6, 1.07, -0.45); f.lineTo(1.05, 0.02); f.quadraticCurveTo(0.8, 0.42, 0, 0.44); f.quadraticCurveTo(-0.8, 0.42, -1.05, 0.02); f.lineTo(-1.07, -0.45); f.quadraticCurveTo(-1.0, -0.6, -0.92, -0.45); f.lineTo(-0.74, -0.45); f.quadraticCurveTo(-0.72, -0.74, -0.98, -0.78); f.quadraticCurveTo(-1.28, -0.8, -1.3, -0.45);
        P.mais(lamina(f, 0.56, 0.1), M.cor, [0, 0.86, 0], [0, 0, 0]);
    },
    'anel-giratorio'(P, M) {
        [[1.12, 0.92, 0, 0], [0.88, 0.7, 34, 10], [0.66, 0.48, 72, -14], [0.44, 0.26, 118, 20]].forEach(([a, b, g, h], i) => P.mais(anelPlano(a, b, 0.32, 0.06), i % 2 ? M.clara : M.cor, [0, 1.14, 0], [0, 26 + g, h]));
        P.mais(bola(0.18), M.cor, [0, 1.14, 0]);
    },
    'cachepo-facetado'(P, M) {
        const r = [0.62, 0.98, 1.08, 0.86], n = 9, tri = [], alt = [0, 0.55, 1.15, 1.75];
        const pt = (j, i, k = 0) => { const a = ((i + (j % 2) / 2) / n) * PI * 2; return [Math.cos(a) * (r[j] - k), alt[j], Math.sin(a) * (r[j] - k)]; };
        for (let j = 0; j < 3; j++) for (let i = 0; i < n; i++) { const a = pt(j, i), b = pt(j, i + 1), c = pt(j + 1, i), d = pt(j + 1, i + 1); j % 2 ? tri.push(...a, ...d, ...b, ...a, ...c, ...d) : tri.push(...a, ...c, ...b, ...b, ...c, ...d); }
        const g = new THREE.BufferGeometry(); g.setAttribute('position', new THREE.Float32BufferAttribute(tri, 3)); g.computeVertexNormals();
        const m = M.cor.clone(); m.onBeforeCompile = M.cor.onBeforeCompile; m.customProgramCacheKey = M.cor.customProgramCacheKey; m.side = THREE.DoubleSide;
        P.mais(g, m);
        P.mais(cil(0.84, 0.84, 0.06, 9), M.base, [0, 1.5, 0], [0, 10, 0]);
        for (let i = 0; i < 9; i++) { const a = i * 2.4, h = 0.9 + (i % 4) * 0.22; P.mais(cil(0.016, 0.022, h), M.metal, [Math.cos(a) * 0.3, 1.5 + h / 2, Math.sin(a) * 0.3], [Math.sin(a) * 13, 0, -Math.cos(a) * 13]); P.mais(bola(0.1, 20), M.clara, [Math.cos(a) * (0.3 + h * 0.21), 1.5 + h, Math.sin(a) * (0.3 + h * 0.21)], [0, 0, 0], [1, 1.5, 1]); }
    },
    'chaveiro-plaquinha'(P, M) {
        const s = new THREE.Shape(); s.moveTo(-0.78, 0.35); s.lineTo(-0.78, -0.95); s.quadraticCurveTo(-0.78, -1.15, -0.58, -1.15); s.lineTo(0.58, -1.15); s.quadraticCurveTo(0.78, -1.15, 0.78, -0.95); s.lineTo(0.78, 0.35); s.quadraticCurveTo(0.74, 0.95, 0, 1.0); s.quadraticCurveTo(-0.74, 0.95, -0.78, 0.35);
        const f = new THREE.Path(); f.absarc(0, 0.66, 0.15, 0, PI * 2, true); s.holes.push(f);
        P.mais(lamina(s, 0.2, 0.05), M.cor, [0, 1.2, 0]);
        simbolo(0.92, 0.12).forEach((g) => P.mais(g, M.clara, [0, 0.4, 0.13]));
        P.mais(aro(0.42, 0.045), M.metal, [0, 2.2, 0], [0, 62, 0]);
    },
    'escultura-no'(P, M) {
        P.mais(caixa(1.3, 0.34, 1.3, 0.05), M.base, [0, 0.17, 0]);
        P.mais(new THREE.TorusKnotGeometry(0.72, 0.2, 320, 32, 2, 3), M.cor, [0, 1.55, 0], [0, 22, 0]);
    },
    'espatula-multiuso'(P, M) {
        const g = new Peca(); g.rotation.set(-0.5, 0, 0.5); g.position.set(0, 1.15, 0); P.add(g);
        g.mais(caixa(0.4, 1.7, 0.2, 0.09), M.cor, [0, 0.55, 0]);
        g.mais(lamina(forma([[-0.2, 0], [0.2, 0], [0.72, -0.62], [0.72, -1.0], [-0.72, -1.0], [-0.72, -0.62]]), 0.12, 0.03), M.cor, [0, -0.22, 0]);
        g.mais(caixa(1.44, 0.2, 0.05, 0.02), M.clara, [0, -1.28, 0]);
        g.mais(anelPlano(0.13, 0.08, 0.23, 0.02), M.clara, [0, 1.18, 0]);
    },
    'estojo-cartoes-de-memoria'(P, M) {
        P.mais(caixa(2.0, 0.42, 1.4, 0.1), M.cor, [0, 0.21, 0.2]);
        P.mais(caixa(1.76, 0.08, 1.16, 0.04), M.base, [0, 0.42, 0.2]);
        for (let i = 0; i < 6; i++) P.mais(caixa(0.36, 0.5, 0.05, 0.02), i % 2 ? M.papel : M.clara, [-0.6 + (i % 3) * 0.6, 0.58, -0.05 + Math.floor(i / 3) * 0.52], [-12, 0, 0]);
        P.mais(caixa(2.0, 1.4, 0.3, 0.1), M.cor, [0, 1.06, -0.68], [-14, 0, 0]);
        P.mais(cil(0.07, 0.07, 1.7), M.media, [0, 0.42, -0.5], [0, 0, 90]);
    },
    'helice-de-puxar'(P, M) {
        const g = new Peca(); g.position.set(0, 1.75, 0); g.rotation.set(0.42, 0.2, 0.1); P.add(g);
        g.mais(aro(1.08, 0.06), M.cor, [0, 0, 0], [90, 0, 0]);
        g.mais(cil(0.2, 0.2, 0.24), M.cor);
        const pa = new THREE.Shape(); pa.moveTo(0.1, -0.12); pa.quadraticCurveTo(0.6, -0.34, 1.05, -0.12); pa.lineTo(1.05, 0.14); pa.quadraticCurveTo(0.6, 0.2, 0.1, 0.1);
        [0, 120, 240].forEach((a) => { const h = new Peca(); h.rotation.y = (a * PI) / 180; g.add(h); h.mais(lamina(pa, 0.06, 0.015), M.clara, [0, 0, 0], [62, 0, 0]); });
        P.mais(cil(0.07, 0.07, 1.3), M.media, [0.03, 1.02, 0.06], [4, 0, 0]);
        P.mais(caixa(0.44, 0.86, 0.44, 0.14), M.cor, [0, 0.43, 0]);
        P.mais(aro(0.17, 0.05), M.clara, [0.38, 0.5, 0], [0, 90, 0]);
    },
    'organizador-de-cabos'(P, M) {
        P.userData.raio = 1.5;
        const s = new THREE.Shape(); s.moveTo(-1.2, 0); s.lineTo(1.2, 0); s.lineTo(1.2, 0.5);
        for (let i = 4; i >= 0; i--) { const x = -0.88 + i * 0.44; s.lineTo(x + 0.1, 0.5); s.lineTo(x + 0.09, 0.42); s.absarc(x, 0.28, 0.13, 0.7, PI - 0.7, true); s.lineTo(x - 0.1, 0.5); }
        s.lineTo(-1.2, 0.5);
        P.mais(lamina(s, 0.8, 0.035), M.cor, [0, 0.04, 0]);
        [0, 1, 3, 4].forEach((i) => { const x = -0.88 + i * 0.44; const c = new THREE.CatmullRomCurve3([V(x, 0.05, 1.6 + i * 0.1), V(x, 0.1, 1.0), V(x, 0.3, 0.4), V(x, 0.3, -0.4), V(x + (i - 2) * 0.1, 0.14, -1.0), V(x + (i - 2) * 0.34, 0.06, -1.7)]); P.mais(new THREE.TubeGeometry(c, 80, 0.075, 14), [M.vermelho, M.papel, 0, M.laranja, M.clara][i]); });
    },
    'piao-de-mesa'(P, M) {
        const g = new Peca(); g.rotation.set(0.1, 0, -0.24); g.position.set(-0.1, 0.02, 0); P.add(g);
        g.mais(torno([[0, 0], [0.05, 0.03], [0.32, 0.42], [1.02, 0.78], [1.1, 0.9], [1.02, 1.02], [0.36, 1.14], [0.15, 1.28], [0.12, 1.8], [0.17, 1.9], [0.1, 2.0], [0, 2.0]]), M.cor);
        g.mais(aro(1.07, 0.06), M.clara, [0, 0.9, 0], [90, 0, 0]);
        g.mais(aro(0.7, 0.035), M.clara, [0, 1.085, 0], [90, 0, 0]);
    },
    'porta-canetas-colmeia'(P, M) {
        const hex = (t, a) => poligono(6, 0.45)(t, a);
        const d = 0.79; const al = [1.8, 1.45, 1.1, 1.3, 1.65, 0.95, 1.5];
        [[0, 0], ...[0, 1, 2, 3, 4, 5].map((i) => [Math.cos((i * PI) / 3 + PI / 6) * d, Math.sin((i * PI) / 3 + PI / 6) * d])].forEach(([x, z], i) => { P.mais(casca(hex, al[i], { n: 72, m: 20, parede: 0.055 }), i % 3 === 1 ? M.clara : M.cor, [x, 0, z], [0, 0, 0]); });
        caneta(P, M, [0.02, 0.1, 0.02], [5, 0, -7], M.media); caneta(P, M, [-0.7, 0.1, 0.4], [-4, 0, 6], M.papel); caneta(P, M, [0.66, 0.1, 0.36], [6, 0, -6], M.escuro);
    },
    'porta-canetas-torcido'(P, M) {
        P.mais(casca((t, a) => poligono(4, 0.98, 0.42)(t, a), 1.9, { torcao: 1.25, parede: 0.08 }), M.cor);
        caneta(P, M, [0.1, 0.14, 0.1], [7, 0, -9], M.clara); caneta(P, M, [-0.2, 0.14, 0], [-5, 0, 9], M.escuro); caneta(P, M, [0, 0.14, -0.2], [-9, 0, -3], M.papel);
    },
    'porta-cartoes-de-visita'(P, M) {
        const s = forma([[-0.8, 0], [0.8, 0], [0.8, 0.34], [0.3, 0.44], [0.24, 0.16], [-0.02, 0.16], [-0.32, 1.0], [-0.56, 1.0]]);
        const g = lamina(s, 2.1, 0.05); P.mais(g, M.cor, [0, 0.05, 0], [0, -90, 0]);
        for (let i = 0; i < 7; i++) P.mais(caixa(1.76, 1.0, 0.018, 0.008), i === 0 ? M.papel : i % 2 ? M.clara : M.papel, [0, 0.72, 0.06 - i * 0.03], [-17, 0, 0]);
        simbolo(0.34, 0.03).forEach((q) => P.mais(q, M.media, [0, 0.72, 0.09], [-17, 0, 0]));
    },
    'suporte-para-celular'(P, M) {
        P.userData.raio = 1.75;
        const s = forma([[-0.95, 0], [0.95, 0], [0.95, 0.52], [0.78, 0.52], [0.78, 0.2], [0.42, 0.2], [-0.42, 1.75], [-0.62, 1.68], [0.12, 0.2], [-0.95, 0.2]]);
        P.mais(lamina(s, 1.1, 0.05), M.cor, [0, 0.05, 0], [0, -90, 0]);
        P.mais(caixa(1.12, 2.3, 0.1, 0.09), M.escuro, [0, 1.36, -0.04], [-28.5, 0, 0]);
        P.mais(new THREE.PlaneGeometry(1.02, 2.18), new THREE.MeshStandardMaterial({ color: '#06263a', emissive: '#0e6ea6', emissiveIntensity: 0.55, roughness: 0.25 }), [0, 1.386, 0.006], [-28.5, 0, 0]).castShadow = false;
    },
    'suporte-para-headset'(P, M) {
        P.mais(cil(0.95, 1.0, 0.2, 96), M.base, [0, 0.1, 0]);
        P.mais(caixa(0.34, 2.3, 0.24, 0.08), M.cor, [0, 1.3, -0.3]);
        const s = new THREE.Shape(); s.absarc(0, 0, 0.62, 0.25, PI - 0.25); s.absarc(0, 0, 0.44, PI - 0.25, 0.25, true);
        P.mais(lamina(s, 0.7, 0.05), M.cor, [0, 1.98, 0]);
        P.mais(aro(0.86, 0.07, 80, PI), M.escuro, [0, 1.88, 0.02]);
        [-1, 1].forEach((l) => { P.mais(cil(0.4, 0.4, 0.24), M.escuro, [l * 0.86, 1.62, 0.02], [0, 0, 90]); P.mais(cil(0.34, 0.34, 0.16), M.clara, [l * 0.72, 1.62, 0.02], [0, 0, 90]); });
    },
    'tampas-usb-c'(P, M) {
        P.userData.raio = 1.12;
        [[-0.85, 0.25, M.cor, 20], [0.1, -0.35, M.clara, -14], [0.95, 0.3, M.media, 42]].forEach(([x, z, m, g]) => {
            const q = new Peca(); q.position.set(x, 0, z); q.rotation.y = (g * PI) / 180; P.add(q);
            q.mais(caixa(0.86, 0.3, 0.5, 0.14), m, [0, 0.15, 0]);
            q.mais(caixa(0.5, 0.5, 0.17, 0.083), M.clara === m ? M.cor : M.clara, [0, 0.52, 0]);
            q.mais(aro(0.17, 0.05), m, [0.54, 0.16, 0], [90, 0, 0]);
        });
    },
    'trio-de-fantasminhas'(P, M) {
        const corpo = (h) => { const g = torno([[0, 0.12], [0.5, 0.0], [0.56, 0.1], [0.5, h * 0.55], [0.44, h * 0.78], [0.28, h * 0.94], [0, h]], 96), p = g.attributes.position; for (let i = 0; i < p.count; i++) { const x = p.getX(i), z = p.getZ(i), y = p.getY(i), t = Math.max(0, 1 - y / (h * 0.5)), a = Math.atan2(z, x), k = 1 + 0.11 * t * Math.cos(a * 7); p.setX(i, x * k); p.setZ(i, z * k); } g.computeVertexNormals(); return g; };
        [[-0.98, 0.1, 1.35, M.cor, 16], [0, -0.3, 1.95, M.clara, 0], [0.98, 0.14, 1.1, M.media, -18]].forEach(([x, z, h, m, g]) => {
            const q = new Peca(); q.position.set(x, 0, z); q.rotation.y = (g * PI) / 180; P.add(q);
            q.mais(corpo(h), m);
            [-0.15, 0.15].forEach((o) => q.mais(bola(0.075, 24), M.escuro, [o, h * 0.7, 0.43], [0, 0, 0], [0.85, 1.35, 0.5]));
            q.mais(bola(0.055, 20), M.escuro, [0, h * 0.56, 0.485], [0, 0, 0], [1, 1, 0.5]);
        });
    },
    'escultura-coruja'(P, M) {
        P.mais(cil(0.8, 0.86, 0.22, 64), M.base, [0, 0.11, 0]);
        P.mais(cil(0.13, 0.15, 1.9, 24), M.media, [0, 0.52, 0.05], [0, 0, 86]); P.mais(cil(0.14, 0.17, 0.5, 24), M.media, [0, 0.36, 0.0]);
        P.mais(torno([[0, 0.5], [0.42, 0.56], [0.7, 0.98], [0.74, 1.4], [0.62, 1.95], [0.66, 2.25], [0.56, 2.55], [0.3, 2.74], [0, 2.78]], 72), M.cor);
        const f = new THREE.Shape(); f.moveTo(0, 0); f.quadraticCurveTo(0.17, 0.05, 0.15, 0.2); f.quadraticCurveTo(0.08, 0.34, 0, 0.36); f.quadraticCurveTo(-0.08, 0.34, -0.15, 0.2); f.quadraticCurveTo(-0.17, 0.05, 0, 0);
        const pena = lamina(f, 0.07, 0.02);
        for (let l = 0; l < 5; l++) for (let k = -2; k <= 2; k++) { if ((l === 0 || l === 4) && Math.abs(k) === 2) continue; const a = (k + (l % 2) * 0.5) * 0.3, r = [0.6, 0.71, 0.745, 0.73, 0.68][l]; P.mais(pena, M.clara, [Math.sin(a) * r, 0.78 + l * 0.2, Math.cos(a) * r], [l < 2 ? 14 : -4, (a * 180) / PI, 0]); }
        [-1, 1].forEach((l) => {
            P.mais(bola(0.62, 40), M.media, [l * 0.6, 1.35, -0.04], [0, 0, l * 9], [0.34, 1.12, 0.78]);
            P.mais(cil(0.31, 0.31, 0.1, 48), M.clara, [l * 0.27, 2.28, 0.52], [84, 0, l * -20]);
            P.mais(bola(0.17, 32), M.escuro, [l * 0.27, 2.28, 0.55]); P.mais(bola(0.045, 16), M.papel, [l * 0.27 + 0.06, 2.35, 0.7]);
            P.mais(new THREE.ConeGeometry(0.17, 0.46, 4), M.media, [l * 0.42, 2.78, 0.1], [0, 45, l * -24]);
            [-0.1, 0.02, 0.14].forEach((o) => P.mais(bola(0.08, 16), M.laranja, [l * 0.26 + o, 0.62, 0.2], [0, 0, 0], [0.7, 0.8, 1.5]));
        });
        P.mais(new THREE.ConeGeometry(0.1, 0.28, 4), M.laranja, [0, 2.08, 0.68], [150, 45, 0]);
    },
    'porta-canetas-mochilinha'(P, M) {
        P.mais(caixa(1.8, 1.95, 1.05, 0.26), M.cor, [0, 0.98, 0]); P.mais(caixa(1.36, 0.08, 0.66, 0.03), M.escuro, [0, 1.93, 0]);
        P.mais(caixa(1.3, 0.86, 0.34, 0.16), M.media, [0, 0.62, 0.58]); P.mais(caixa(1.14, 0.045, 0.02, 0.008), M.clara, [0, 0.86, 0.755]); P.mais(caixa(0.07, 0.2, 0.05, 0.02), M.metal, [0.42, 0.78, 0.77]);
        P.mais(caixa(1.5, 0.05, 0.02, 0.008), M.clara, [0, 1.42, 0.527]); P.mais(caixa(0.07, 0.2, 0.05, 0.02), M.metal, [-0.55, 1.33, 0.54]);
        simbolo(0.36, 0.04).forEach((g) => P.mais(g, M.clara, [0, 1.0 - 0.62, 0.755]));
        [-1, 1].forEach((l) => { P.mais(caixa(0.2, 0.92, 0.6, 0.09), M.media, [l * 0.93, 0.56, 0.02]); P.mais(aro(0.55, 0.075, 48, PI), M.media, [l * 0.5, 1.0, -0.5], [0, 90, 90]); });
        caneta(P, M, [-0.35, 0.3, 0.05], [3, 0, 9], M.vermelho); caneta(P, M, [0.1, 0.42, -0.05], [-4, 0, -4], M.laranja); caneta(P, M, [0.4, 0.2, 0.08], [5, 0, -11], M.escuro);
    },
    'porta-copos-folhas'(P, M) {
        const disco = (m) => { const g = new Peca(); g.mais(cil(0.92, 0.92, 0.12, 80), m); g.mais(aro(0.86, 0.05), m, [0, 0.07, 0], [90, 0, 0]); const f = new THREE.Shape(); f.moveTo(0, 0); f.quadraticCurveTo(0.17, 0.32, 0, 0.7); f.quadraticCurveTo(-0.17, 0.32, 0, 0); const q = lamina(f, 0.06, 0.015); for (let i = 0; i < 8; i++) { const h = new Peca(); h.rotation.y = (i * PI) / 4; g.add(h); h.mais(q, m === M.cor ? M.clara : M.cor, [0, 0.075, 0.06], [90, 0, 0]); } return g; };
        for (let i = 0; i < 4; i++) { const d = disco(i % 2 ? M.clara : M.cor); d.position.set(-0.55, 0.07 + i * 0.17, -0.1); d.rotation.y = i * 0.3; P.add(d); }
        const d = disco(M.cor); d.position.set(0.98, 0.72, 0.5); d.rotation.set(1.18, 0, -0.5); P.add(d);
    },
    'aparador-de-livros'(P, M) {
        const L = lamina(forma([[0, 0], [1.1, 0], [1.1, 0.12], [0.14, 0.12], [0.14, 1.9], [0, 1.9]]), 1.3, 0.03);
        P.mais(L, M.cor, [0.98, 0.03, 0]); P.mais(L, M.cor, [-0.98, 0.03, 0], [0, 180, 0]);
        [[0.4, M.media], [0.95, M.media]].forEach(([y, m]) => [-1, 1].forEach((l) => P.mais(anelPlano(0.3, 0.2, 0.1, 0.02), m, [l * 1.5, y - 0.02, 0], [0, 0, 0], y > 0.5 ? 0.7 : 1)));
        [[-0.72, 0.34, 1.7, M.vermelho], [-0.36, 0.3, 1.5, M.papel], [0.0, 0.36, 1.82, M.clara], [0.36, 0.3, 1.6, M.media], [0.7, 0.32, 1.72, M.laranja]].forEach(([x, w, h, m]) => { P.mais(caixa(w, h, 1.1, 0.03), m, [x, 0.12 + h / 2, 0]); P.mais(caixa(w - 0.08, 0.05, 1.11, 0.01), M.papel, [x, h - 0.12, 0]); });
    },
    'luminaria-gomos'(P, M) {
        P.mais(cil(0.78, 0.84, 0.3, 80), M.media, [0, 0.15, 0]); P.mais(cil(0.34, 0.34, 0.2), M.metal, [0, 0.38, 0]);
        const g = casca((t, a) => (0.5 + 0.72 * Math.sin(0.35 + t * 2.45)) * (1 + 0.055 * Math.abs(Math.cos(a * 9))), 2.3, { torcao: 0.5, parede: 0.04, n: 216, m: 80, fundo: 0.01 });
        const m = new THREE.MeshStandardMaterial({ color: '#ffe6bd', emissive: '#ffb45a', emissiveIntensity: 0.95, roughness: 0.6, side: THREE.DoubleSide }); P.mais(g, comCamadas(m), [0, 0.45, 0]);
        const l = new THREE.PointLight('#ffb868', 7, 7, 1.7); l.position.set(0, 1.6, 0.0); P.add(l);
    },
    'relogio-de-mesa'(P, M) {
        const g = new Peca(); g.position.set(0, 1.42, 0); g.rotation.x = -0.12; P.add(g);
        g.mais(anelPlano(1.3, 1.08, 0.5, 0.05), M.cor); g.mais(cil(1.12, 1.12, 0.08, 96), M.clara, [0, 0, -0.02], [90, 0, 0]);
        for (let i = 0; i < 12; i++) { const a = (i * PI) / 6; g.mais(caixa(i % 3 ? 0.045 : 0.075, i % 3 ? 0.13 : 0.22, 0.03, 0.01), M.escuro, [Math.sin(a) * 0.9, Math.cos(a) * 0.9, 0.04], [0, 0, -i * 30]); }
        g.mais(caixa(0.075, 0.6, 0.03, 0.012), M.escuro, [-0.23, 0.14, 0.07], [0, 0, 58]); g.mais(caixa(0.055, 0.86, 0.03, 0.012), M.escuro, [0.34, 0.2, 0.09], [0, 0, -60]); g.mais(cil(0.07, 0.07, 0.1, 32), M.vermelho, [0, 0, 0.08], [90, 0, 0]);
        P.mais(caixa(1.5, 0.22, 0.86, 0.08), M.cor, [0, 0.11, 0]);
    },
    'porta-retrato-moldura'(P, M) {
        const g = new Peca(); g.position.set(0, 0.03, 0.1); g.rotation.x = -0.16; P.add(g);
        const f = new THREE.Path(); f.moveTo(-0.86, 0.34); f.lineTo(-0.86, 2.3); f.lineTo(0.86, 2.3); f.lineTo(0.86, 0.34); f.lineTo(-0.86, 0.34);
        g.mais(lamina(forma([[-1.12, 0.08], [1.12, 0.08], [1.12, 2.56], [-1.12, 2.56]], [f]), 0.24, 0.05), M.cor);
        for (let i = 0; i < 16; i++) g.mais(caixa(0.05, 0.2, 0.05, 0.02), M.cor, [-1.0 + i * 0.133, 2.43, 0.12]);
        const c = document.createElement('canvas'); c.width = 512; c.height = 580; const x = c.getContext('2d'), q = x.createLinearGradient(0, 0, 0, 580); q.addColorStop(0, '#f6c98a'); q.addColorStop(0.5, '#ec8f6a'); q.addColorStop(1, '#6d4a6e'); x.fillStyle = q; x.fillRect(0, 0, 512, 580); x.fillStyle = '#fff1d0'; x.beginPath(); x.arc(330, 215, 52, 0, 7); x.fill();
        [['#a3576b', 330, 60], ['#6b3d5c', 400, 44], ['#3b2747', 470, 34]].forEach(([k, y, h], j) => { x.fillStyle = k; x.beginPath(); x.moveTo(0, 580); for (let i = 0; i <= 512; i += 8) x.lineTo(i, y - Math.sin(i / (70 + j * 22) + j * 2) * h - Math.sin(i / 23 + j) * 7); x.lineTo(512, 580); x.fill(); });
        const tx = new THREE.CanvasTexture(c); tx.colorSpace = THREE.SRGBColorSpace; g.mais(new THREE.PlaneGeometry(1.8, 2.04), new THREE.MeshStandardMaterial({ map: tx, roughness: 0.35 }), [0, 1.32, 0.02]).castShadow = false; g.mais(caixa(1.9, 2.1, 0.05, 0.02), M.escuro, [0, 1.32, -0.05]);
        P.mais(caixa(0.4, 1.5, 0.08, 0.03), M.cor, [0, 0.72, -0.62], [24, 0, 0]);
    },
    'castical-trio'(P, M) {
        [[-0.95, 0.2, 1.7, M.cor], [0.05, -0.3, 1.15, M.clara], [0.95, 0.3, 0.7, M.media]].forEach(([x, z, h, m]) => {
            P.mais(torno([[0, 0], [0.52, 0], [0.54, 0.08], [0.2, 0.2], [0.13, 0.4], [0.13, h - 0.3], [0.2, h - 0.14], [0.36, h], [0.36, h + 0.1], [0.26, h + 0.1], [0.26, h + 0.02], [0, h + 0.02]], 10), m, [x, 0, z]);
            P.mais(cil(0.21, 0.21, 0.95, 40), M.papel, [x, h + 0.5, z]); P.mais(cil(0.012, 0.012, 0.12, 8), M.escuro, [x, h + 1.02, z]);
            P.mais(torno([[0, 0], [0.06, 0.06], [0.075, 0.14], [0.03, 0.27], [0, 0.34]], 24), new THREE.MeshStandardMaterial({ color: '#ffd28a', emissive: '#ffa53c', emissiveIntensity: 3 }), [x, h + 1.05, z]).castShadow = false;
        });
        const l = new THREE.PointLight('#ffb062', 3, 5, 1.8); l.position.set(0, 2.5, 0.4); P.add(l);
    },
    'calendario-perpetuo'(P, M) {
        const num = (s, w, h, f) => { const c = document.createElement('canvas'); c.width = w; c.height = h; const x = c.getContext('2d'); x.fillStyle = '#f6f2e9'; x.fillRect(0, 0, w, h); x.fillStyle = '#23272b'; x.font = `800 ${f}px Inter, Arial`; x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillText(s, w / 2, h * 0.54); const q = new THREE.CanvasTexture(c); q.colorSpace = THREE.SRGBColorSpace; return new THREE.MeshStandardMaterial({ map: q, roughness: 0.6 }); };
        P.mais(caixa(2.5, 0.2, 1.3, 0.06), M.cor, [0, 0.1, 0]); P.mais(caixa(2.5, 1.95, 0.18, 0.06), M.cor, [0, 1.0, -0.62]); [-1, 1].forEach((l) => P.mais(caixa(0.16, 0.86, 1.2, 0.05), M.cor, [l * 1.17, 0.5, 0]));
        [[-0.55, '2'], [0.55, '4']].forEach(([x, n]) => { P.mais(caixa(1.02, 1.02, 1.02, 0.07), M.clara, [x, 1.17, 0]); P.mais(new THREE.PlaneGeometry(0.84, 0.84), num(n, 256, 256, 190), [x, 1.17, 0.516]).castShadow = false; });
        P.mais(caixa(2.08, 0.4, 0.44, 0.05), M.media, [0, 0.42, 0.34]); P.mais(new THREE.PlaneGeometry(1.94, 0.3), num('MARÇO', 640, 100, 74), [0, 0.42, 0.565]).castShadow = false;
    },
    'bandeja-organizadora'(P, M) {
        P.userData.alto = 0.62;
        P.mais(caixa(3.0, 0.14, 2.0, 0.06), M.cor, [0, 0.07, 0]); [[0, -0.96, 3.0, 0.1], [0, 0.96, 3.0, 0.1]].forEach(([x, z, w, d]) => P.mais(caixa(w, 0.5, d, 0.045), M.cor, [x, 0.25, z])); [-1.46, -0.35, 1.46].forEach((x) => P.mais(caixa(0.1, 0.5, 2.0, 0.045), M.cor, [x, 0.25, 0])); P.mais(caixa(1.8, 0.5, 0.1, 0.045), M.cor, [0.55, 0.25, 0.05]);
        caneta(P, M, [-1.18, 0.23, 1.14], [-90, 0, 0], M.vermelho); caneta(P, M, [-0.88, 0.23, 1.1], [-90, 0, 3], M.escuro); caneta(P, M, [-0.6, 0.23, 1.16], [-90, 0, -1], M.laranja);
        for (let i = 0; i < 9; i++) P.mais(cil(0.2, 0.2, 0.045, 40), i % 3 ? M.metal : M.laranja, [-0.02 + (i % 5) * 0.29, 0.17 + (i % 3) * 0.045, -0.62 + (i % 4) * 0.15], [i * 4 - 14, 0, i * 7 % 17]);
        P.mais(caixa(0.62, 0.3, 0.42, 0.06), M.clara, [0.2, 0.29, 0.5]); P.mais(caixa(0.62, 0.3, 0.42, 0.06), M.media, [0.96, 0.29, 0.52], [0, 14, 0]);
    },
    'jogo-da-velha'(P, M) {
        P.userData.alto = 0.62;
        P.mais(caixa(2.8, 0.26, 2.8, 0.09), M.cor, [0, 0.13, 0]); [-0.45, 0.45].forEach((v) => { P.mais(caixa(0.07, 0.06, 2.5, 0.02), M.media, [v, 0.28, 0]); P.mais(caixa(2.5, 0.06, 0.07, 0.02), M.media, [0, 0.28, v]); });
        const xis = (x, z, y = 0.38) => [45, -45].forEach((a) => P.mais(caixa(0.78, 0.2, 0.2, 0.05), M.vermelho, [x, y, z], [0, a, 0])), bol = (x, z, y = 0.38) => { const g = anelPlano(0.34, 0.17, 0.2, 0.04); g.rotateX(PI / 2); P.mais(g, M.clara, [x, y, z]); };
        xis(-0.9, -0.9); xis(0, 0); xis(0.9, -0.9); bol(0, -0.9); bol(-0.9, 0.9); bol(0.9, 0); xis(1.95, 0.9, 0.12); bol(1.85, 0.1, 0.12);
    },
    'lagarto-articulado'(P, M) {
        P.userData.alto = 0.5; P.userData.raio = 1.42;
        const cur = new THREE.CatmullRomCurve3([V(-1.5, 0, 0.5), V(-0.8, 0, 0.62), V(-0.1, 0, 0.1), V(0.6, 0, -0.32), V(1.25, 0, 0.0), V(1.55, 0, 0.7), V(1.2, 0, 1.2), V(0.75, 0, 1.15)]), n = 22;
        for (let i = 0; i < n; i++) { const t = i / n, q = cur.getPointAt(t), d = cur.getTangentAt(t), k = i < 9 ? 0.36 - Math.abs(i - 4) * 0.02 : 0.3 * (1 - (i - 8) / (n - 6)) + 0.05, g = new Peca(); g.position.set(q.x, k * 0.72, q.z); g.rotation.y = Math.atan2(-d.z, d.x); P.add(g); g.mais(bola(k, 24), i % 2 ? M.clara : M.cor, [0, 0, 0], [0, 0, 0], [0.62, 0.74, 1.12]); if (i < 15) g.mais(new THREE.ConeGeometry(k * 0.24, k * 0.5, 4), M.media, [0, k * 0.8, 0]); if (i === 2 || i === 8) [-1, 1].forEach((l) => { g.mais(cil(0.09, 0.11, 0.62, 16), M.cor, [0.05, -0.06, l * 0.52], [l * 66, 0, 10]); g.mais(bola(0.17, 20), M.cor, [0.12, -0.17, l * 0.74], [0, 0, 0], [1.25, 0.42, 1]); }); }
        const h = new Peca(); h.position.set(-1.72, 0.32, 0.46); h.rotation.y = 3.0; P.add(h); h.mais(bola(0.42, 32), M.cor, [0.1, 0, 0], [0, 0, 0], [1.2, 0.68, 0.92]); h.mais(bola(0.27, 24), M.cor, [0.5, -0.05, 0], [0, 0, 0], [1.1, 0.62, 0.95]); [-1, 1].forEach((l) => { h.mais(bola(0.13, 24), M.papel, [0.2, 0.22, l * 0.24]); h.mais(bola(0.075, 20), M.escuro, [0.26, 0.26, l * 0.3]); });
    },
    'porta-guardanapo-onda'(P, M) {
        const s = new THREE.Shape(); s.moveTo(-1.25, 0); s.lineTo(1.25, 0); s.lineTo(1.25, 1.0); for (let i = 0; i <= 50; i++) { const x = 1.25 - i * 0.05; s.lineTo(x, 1.35 + Math.sin(x * 2.5 + 0.6) * 0.42); } s.lineTo(-1.25, 0);
        const f = []; for (let i = 0; i < 6; i++) { const q = new THREE.Path(); q.absarc(-0.95 + i * 0.38, 0.62 + Math.sin(i * 1.1) * 0.16, 0.12, 0, PI * 2, true); f.push(q); } s.holes.push(...f);
        [-0.42, 0.42].forEach((z) => P.mais(lamina(s, 0.13, 0.03), M.cor, [0, 0.03, z])); P.mais(caixa(2.5, 0.14, 0.96, 0.05), M.cor, [0, 0.07, 0]);
        for (let i = 0; i < 9; i++) P.mais(caixa(2.1, 1.66 - (i % 3) * 0.03, 0.055, 0.02), i % 4 === 2 ? M.clara : M.papel, [(i % 2) * 0.03, 0.98, -0.28 + i * 0.07]);
    },
    'porta-oculos'(P, M) {
        P.mais(caixa(1.9, 0.2, 1.2, 0.09), M.media, [0, 0.1, 0]);
        P.mais(lamina(forma([[-0.42, 0], [0.42, 0], [0.4, 0.5], [0.13, 1.5], [0, 1.62], [-0.13, 1.5], [-0.4, 0.5]]), 0.66, 0.14), M.cor, [0, 0.18, 0.02]);
        const g = new Peca(); g.position.set(0, 1.36, 0.36); P.add(g); [-1, 1].forEach((l) => { g.mais(new THREE.TorusGeometry(0.42, 0.055, 16, 64), M.escuro, [l * 0.6, 0, 0], [0, 0, 0], [1.12, 0.92, 1]); g.mais(new THREE.CircleGeometry(0.4, 48), M.acrilico, [l * 0.6, 0, 0], [0, 0, 0], [1.12, 0.92, 1]); g.mais(caixa(0.06, 0.09, 2.0, 0.025), M.escuro, [l * 1.09, 0.08, -0.98]); }); g.mais(new THREE.TorusGeometry(0.15, 0.045, 12, 32, PI), M.escuro, [0, 0.02, 0]);
    },
    'vaso-com-suculenta'(P, M) {
        P.mais(casca((t, a) => poligono(6, 0.92 + 0.2 * Math.sin(t * PI), 0.0)(t, a), 1.35, { torcao: 0.52, parede: 0.1, n: 144, m: 40 }), M.cor); P.mais(cil(0.82, 0.82, 0.06, 40), M.base, [0, 1.16, 0]);
        const verde = new THREE.MeshStandardMaterial({ color: '#6f9c74', roughness: 0.62 }), verde2 = new THREE.MeshStandardMaterial({ color: '#94b98c', roughness: 0.6 });
        for (let i = 0; i < 34; i++) { const a = i * 2.39996, k = i / 34, c = new Peca(); c.position.set(0, 1.2 + (1 - k) * 0.34, 0); c.rotation.set(0, a, 0); P.add(c); c.mais(bola(0.3, 20), i % 3 ? verde : verde2, [0, 0.12, 0.12 + k * 0.56], [-62 + k * 54 - 20, 0, 0], [0.62 + k * 0.2, 0.24, 0.72 + k * 0.72]); }
    },
    'organizador-modular'(P, M) {
        P.mais(caixa(3.0, 0.18, 1.5, 0.07), M.media, [0, 0.09, 0]);
        P.mais(casca((t, a) => poligono(4, 0.72, 0.18)(t, a), 1.65, { parede: 0.08, n: 120, m: 24 }), M.cor, [-0.92, 0.16, -0.05], [0, 45, 0]); caneta(P, M, [-1.05, 0.34, -0.1], [2, 0, 6], M.vermelho); caneta(P, M, [-0.75, 0.34, 0.05], [-4, 0, -6], M.escuro); caneta(P, M, [-0.92, 0.28, -0.2], [-6, 0, 0], M.papel);
        P.mais(caixa(1.62, 0.62, 0.62, 0.07), M.clara, [0.56, 0.48, 0.32]); P.mais(caixa(1.62, 1.05, 0.5, 0.07), M.cor, [0.56, 0.7, -0.3]); for (let i = 0; i < 6; i++) P.mais(caixa(1.36, 0.78, 0.022, 0.008), M.papel, [0.56, 1.5, -0.4 + i * 0.045], [-9, 0, 0]);
        P.mais(caixa(0.62, 0.62, 0.09, 0.02), M.laranja, [0.18, 1.02, 0.3], [-14, 8, 0]); simbolo(0.34, 0.03).forEach((g) => P.mais(g, M.media, [1.0, 0.32, 0.635]));
    },
    'vaso-espiral'(P, M) {
        P.mais(casca((t, a) => (0.62 + 0.42 * Math.sin(t * PI * 0.86 + 0.32)) * (1 + 0.075 * Math.cos(a * 9)), 2.5, { torcao: 1.9, parede: 0.07, n: 260, m: 130 }), M.cor);
    },
};
function caneta(P, M, pos, giro, m) {
    const c = new Peca(); c.position.set(...pos); c.rotation.set(...giro.map((g) => (g * PI) / 180)); P.add(c);
    c.mais(cil(0.085, 0.085, 2.3, 24), m, [0, 1.35, 0]); c.mais(cil(0.09, 0.09, 0.12, 24), M.metal, [0, 1.9, 0]); c.mais(cil(0.05, 0.075, 0.12, 24), M.metal, [0, 2.55, 0]); c.mais(caixa(0.04, 0.6, 0.05, 0.015), M.metal, [0, 2.2, 0.11]);
}

export { Peca, caixa, cil, bola, aro, torno, lamina, forma, anelPlano, casca };

/** cores de cada peça na foto do catálogo: [principal, clara, média, base] */
export const PALETAS = {
    'alca-para-sacolas': ['#e2517b', '#fff', '#b43a5f', '#222'], 'anel-giratorio': ['#e5482f', '#f5c33b', '#333', '#222'], 'aparador-de-livros': ['#2d3135', '#5d8f7a', '#c9b28a', '#222'],
    'cachepo-facetado': ['#d9d3c7', '#cda56b', '#8d7a5e', '#3c2c21'], 'chaveiro-plaquinha': ['#23272b', '#ffffff', '#555', '#111'], 'escultura-coruja': ['#8a5a3a', '#f0dfc4', '#5d3b27', '#2b211b'],
    'escultura-no': ['#c07a45', '#eee', '#7d4c2a', '#26211e'], 'espatula-multiuso': ['#ee7d23', '#fff3e2', '#444', '#222'], 'estojo-cartoes-de-memoria': ['#b7272f', '#dfe3e6', '#3b3f43', '#1d1f22'],
    'helice-de-puxar': ['#3fa35b', '#f7c93f', '#e4572e', '#222'], 'organizador-de-cabos': ['#3a3e43', '#e8e8e8', '#d33', '#222'], 'piao-de-mesa': ['#d43b2f', '#f6c544', '#333', '#222'],
    'porta-canetas-colmeia': ['#f0a81f', '#2f2a24', '#c4761a', '#222'], 'porta-canetas-mochilinha': ['#2f6f73', '#f3e3c1', '#d9793a', '#222'], 'porta-canetas-torcido': ['#8fbfa8', '#e3b04b', '#5d8f7a', '#222'],
    'porta-cartoes-de-visita': ['#a9794e', '#f4efe6', '#30343a', '#222'], 'porta-copos-folhas': ['#5f7f52', '#e9dfca', '#3f5836', '#222'], 'suporte-para-celular': ['#ece8e1', '#bbb', '#888', '#222'],
    'suporte-para-headset': ['#efeae1', '#b9bdc1', '#888', '#a9794e'], 'tampas-usb-c': ['#2b2f33', '#f2f2f0', '#d6402f', '#222'], 'trio-de-fantasminhas': ['#f08a2c', '#f7f5f0', '#7d5aa6', '#222'], 'luminaria-gomos': ['#c79a63', '#f3e6d2', '#8b5e3c', '#222'], 'relogio-de-mesa': ['#2f6f73', '#f7f2e8', '#444', '#222'], 'porta-retrato-moldura': ['#b98a56', '#f3e9d8', '#6b4a2e', '#222'], 'castical-trio': ['#2c3136', '#d9d3c7', '#b5633f', '#222'],
    'calendario-perpetuo': ['#c3834f', '#f6f2e9', '#a9b8a0', '#222'], 'bandeja-organizadora': ['#50636f', '#f0e7d6', '#d9793a', '#222'], 'jogo-da-velha': ['#d9b27c', '#2f6f73', '#8b5e3c', '#222'], 'lagarto-articulado': ['#4c9a4f', '#c8d94a', '#e98a2e', '#222'],
    'porta-guardanapo-onda': ['#e8e2d6', '#d98f6a', '#888', '#222'], 'porta-oculos': ['#d9a08a', '#f3e9d8', '#8b5e3c', '#222'], 'vaso-com-suculenta': ['#efe9df', '#c5623c', '#888', '#3b2b20'], 'organizador-modular': ['#e4dccb', '#8fa9a0', '#3a3f44', '#222'], 'vaso-espiral': ['#c5623c', '#f1d9c8', '#8e4327', '#222'],
};

/** monta um modelo pronto */
export function montar(slug, op = {}) {
    const [cor, clara, media, base] = op.paleta || PALETAS[slug] || [];
    const P = new Peca(), M = materiais(op.cor || cor, op.clara || clara, op.media || media, op.base || base);
    MODELOS[slug](P, M, op);
    P.userData.materiais = M;
    return P;
}
export const SLUGS = Object.keys(MODELOS);
