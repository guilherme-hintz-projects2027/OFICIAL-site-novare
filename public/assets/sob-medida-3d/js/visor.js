/** Visualizador 3D dos modelos prontos. Só é baixado quando a pessoa abre um modelo. */
import * as THREE from 'three';
import { OrbitControls } from 'three/orbita';
import { montar } from 'sob3d/pecas';

function ambiente(R) {
    const s = new THREE.Scene();
    s.background = new THREE.Color('#8d8f92');
    const luz = (w, h, x, y, z, c, i) => {
        const m = new THREE.Mesh(new THREE.PlaneGeometry(w, h), new THREE.MeshBasicMaterial({ color: new THREE.Color(c).multiplyScalar(i), side: THREE.DoubleSide }));
        m.position.set(x, y, z); m.lookAt(0, 1, 0); s.add(m);
    };
    luz(7, 9, -9, 8, 5, '#ffffff', 8); luz(3, 10, 10, 4, -3, '#ffffff', 5); luz(8, 4, 2, 12, 0, '#ffffff', 5);
    const g = new THREE.PMREMGenerator(R), t = g.fromScene(s, 0.03).texture;
    g.dispose();
    return t;
}

export class Palco {
    constructor(el) {
        this.el = el;
        this.R = new THREE.WebGLRenderer({ antialias: true, alpha: true });
        this.R.setPixelRatio(Math.min(devicePixelRatio, 2));
        this.R.toneMapping = THREE.ACESFilmicToneMapping;
        this.R.shadowMap.enabled = true;
        this.R.shadowMap.type = THREE.PCFSoftShadowMap;
        el.append(this.R.domElement);
        this.cena = new THREE.Scene();
        this.cena.environment = ambiente(this.R);
        this.cena.environmentIntensity = 0.75;
        const sol = new THREE.DirectionalLight('#fff6ea', 2.6);
        sol.position.set(-5, 9, 7); sol.castShadow = true; sol.shadow.mapSize.set(1024, 1024); sol.shadow.normalBias = 0.03; sol.shadow.radius = 6;
        Object.assign(sol.shadow.camera, { left: -4, right: 4, top: 4, bottom: -4, near: 1, far: 25 });
        this.cena.add(sol, new THREE.HemisphereLight('#ffffff', '#c9c9c9', 0.7));
        const chao = new THREE.Mesh(new THREE.CircleGeometry(9, 48), new THREE.ShadowMaterial({ opacity: 0.2 }));
        chao.rotation.x = -Math.PI / 2; chao.receiveShadow = true; this.cena.add(chao);
        this.cam = new THREE.PerspectiveCamera(30, 1, 0.1, 100);
        this.ctl = new OrbitControls(this.cam, this.R.domElement);
        Object.assign(this.ctl, { enablePan: false, enableDamping: true, minPolarAngle: 0.5, maxPolarAngle: 1.62, autoRotate: !matchMedia('(prefers-reduced-motion: reduce)').matches, autoRotateSpeed: 1.1 });
        this.ctl.addEventListener('start', () => { this.ctl.autoRotate = false; });
        this.obs = new ResizeObserver(() => this.medir());
        this.obs.observe(el);
        this.medir();
        this.R.setAnimationLoop(() => { this.ctl.update(); this.R.render(this.cena, this.cam); });
    }
    medir() {
        const w = this.el.clientWidth || 1, h = this.el.clientHeight || 1;
        this.R.setSize(w, h, false);
        this.cam.aspect = w / h; this.cam.updateProjectionMatrix();
        if (this.obj) this.enquadrar();
    }
    enquadrar() {
        const b = new THREE.Box3().setFromObject(this.obj), t = b.getSize(new THREE.Vector3()), m = b.getCenter(new THREE.Vector3());
        const r = this.obj.userData.raio || Math.max(t.y * 0.56, Math.hypot(t.x, t.z) * 0.5, 0.6);
        const d = (r / Math.tan((15 * Math.PI) / 180)) * 1.24 * Math.max(1, 1 / this.cam.aspect);
        this.ctl.target.set(0, m.y, 0);
        const dir = this.dir || new THREE.Vector3(0.26, 0.26, 0.93).normalize();
        this.cam.position.copy(dir).multiplyScalar(d).add(this.ctl.target);
        this.ctl.minDistance = d * 0.55; this.ctl.maxDistance = d * 1.5;
    }
    trocar(o) {
        if (this.obj) { this.cena.remove(this.obj); this.obj.traverse((x) => x.geometry?.dispose()); }
        this.obj = o; this.cena.add(o); this.enquadrar();
    }
    mostrar(slug, { cor }) { this.trocar(montar(slug, { cor })); }
    pintar(cor) { this.obj?.userData.materiais?.cor.color.set(cor); }
    fim() {
        this.R.setAnimationLoop(null); this.obs.disconnect(); this.ctl.dispose();
        this.obj?.traverse((x) => x.geometry?.dispose());
        this.R.dispose(); this.R.forceContextLoss(); this.R.domElement.remove(); this.R = null;
    }
}
