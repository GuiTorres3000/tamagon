// Criaturas 3D montadas com primitivas (sem arquivos de modelo). Estilo: toon com contorno escuro,
// igual aos adesivos 2D do site. Cada função devolve um THREE.Group com os pés em y = 0, olhando para +z.
import * as THREE from 'three';

const TINTA = 0x263026;

// Rampa de 3 tons para o MeshToonMaterial (sombra dura, cara de desenho)
const GRAD = (() => {
  const t = new THREE.DataTexture(new Uint8Array([90, 90, 90, 255, 180, 180, 180, 255, 255, 255, 255, 255]), 3, 1);
  t.minFilter = t.magFilter = THREE.NearestFilter;
  t.needsUpdate = true;
  return t;
})();

const mat = (cor, extra = {}) => new THREE.MeshToonMaterial({ color: cor, gradientMap: GRAD, ...extra });
const matContorno = new THREE.MeshBasicMaterial({ color: TINTA, side: THREE.BackSide });

// Peça com contorno (casca invertida um pouco maior)
function peca(geo, cor, { pos = [0, 0, 0], rot = [0, 0, 0], esc = [1, 1, 1], contorno = 0.045, flat = false } = {}) {
  const g = new THREE.Group();
  const m = new THREE.Mesh(geo, mat(cor, flat ? { flatShading: true } : {}));
  m.userData.colorivel = true;
  g.add(m);
  if (contorno > 0) {
    const o = new THREE.Mesh(geo, matContorno);
    o.scale.setScalar(1 + contorno);
    g.add(o);
  }
  g.position.set(...pos);
  g.rotation.set(...rot);
  g.scale.set(...esc);
  return g;
}

const esfera = (r, seg = 32) => new THREE.SphereGeometry(r, seg, Math.round(seg * 0.75));
const cone = (r, h, seg = 20) => new THREE.ConeGeometry(r, h, seg);
const cilindro = (r1, r2, h, seg = 20) => new THREE.CylinderGeometry(r1, r2, h, seg);

// Olhos grandes e brilhantes: o que deixa tudo fofo
function olhos(g, { y, z, dx = 0.2, r = 0.13, cor = 0xffffff, pupila = TINTA }) {
  for (const s of [-1, 1]) {
    g.add(peca(esfera(r), cor, { pos: [s * dx, y, z], contorno: 0.12 }));
    g.add(peca(esfera(r * 0.62), pupila, { pos: [s * dx, y - r * 0.08, z + r * 0.5], contorno: 0 }));
    g.add(peca(esfera(r * 0.2), 0xffffff, { pos: [s * dx + r * 0.25, y + r * 0.22, z + r * 0.92], contorno: 0 }));
  }
}

function bochechas(g, { y, z, dx = 0.34, r = 0.07 }) {
  for (const s of [-1, 1]) g.add(peca(esfera(r, 16), 0xf6a3b5, { pos: [s * dx, y, z], esc: [1, 0.6, 0.3], contorno: 0 }));
}

function sorriso(g, { y, z, r = 0.07 }) {
  const geo = new THREE.TorusGeometry(r, 0.018, 8, 20, Math.PI);
  const m = new THREE.Mesh(geo, new THREE.MeshBasicMaterial({ color: TINTA }));
  m.position.set(0, y, z);
  m.rotation.z = Math.PI;
  g.add(m);
}

// Raio (símbolo de eletricidade)
function raio(cor = 0xffd84d, escala = 1) {
  const s = new THREE.Shape();
  [[0.05, 0.5], [-0.2, 0.02], [0.0, 0.02], [-0.08, -0.5], [0.22, 0.08], [0.02, 0.08], [0.15, 0.5]].forEach(([x, y], i) => (i ? s.lineTo(x, y) : s.moveTo(x, y)));
  const geo = new THREE.ExtrudeGeometry(s, { depth: 0.08, bevelEnabled: true, bevelThickness: 0.02, bevelSize: 0.02, bevelSegments: 2 });
  geo.center();
  const g = peca(geo, cor, { contorno: 0.08 });
  g.scale.setScalar(escala);
  return g;
}

// Espiral (testa do pato)
function espiral(cor, raioMax = 0.22, grosso = 0.035) {
  const pts = [];
  for (let i = 0; i <= 80; i++) {
    const t = (i / 80) * Math.PI * 4.2;
    const r = (raioMax * i) / 80;
    pts.push(new THREE.Vector3(Math.cos(t) * r, Math.sin(t) * r, 0));
  }
  const geo = new THREE.TubeGeometry(new THREE.CatmullRomCurve3(pts), 120, grosso, 8, false);
  return peca(geo, cor, { contorno: 0.0 });
}

function relogio() {
  const g = new THREE.Group();
  g.add(peca(cilindro(0.22, 0.22, 0.06, 32), 0xfff6d8, { rot: [Math.PI / 2, 0, 0], contorno: 0.08 }));
  const ponteiro = (comp, ang) => {
    const m = new THREE.Mesh(new THREE.BoxGeometry(0.03, comp, 0.02), new THREE.MeshBasicMaterial({ color: TINTA }));
    m.position.set(Math.sin(ang) * comp / 2, Math.cos(ang) * comp / 2, 0.045);
    m.rotation.z = -ang;
    g.add(m);
  };
  ponteiro(0.14, 0.6);
  ponteiro(0.1, 2.4);
  return g;
}

function nuvem() {
  const g = new THREE.Group();
  [[-0.14, 0, 0.12], [0.02, 0.06, 0.15], [0.17, 0, 0.11]].forEach(([x, y, r]) => g.add(peca(esfera(r, 20), 0xd9dde6, { pos: [x, y, 0], contorno: 0.06 })));
  const r = raio(0xffd84d, 0.35);
  r.position.set(0.02, -0.2, 0);
  g.add(r);
  return g;
}

// ---------------- Tartaruga (Voltuga e formas) ----------------
function tartaruga(forma) {
  const cores = {
    base:   { pele: 0x8fd6a0, casco: 0x3fb8af, borda: 0xf3e9c6 },
    tempo:  { pele: 0xa6e3c4, casco: 0x6c6fd8, borda: 0xe9e3ff },
    trovao: { pele: 0x7cc9a8, casco: 0x2f4a7a, borda: 0xffe28a },
  }[forma];
  const g = new THREE.Group();
  for (const [x, z] of [[-0.42, 0.3], [0.42, 0.3], [-0.42, -0.3], [0.42, -0.3]]) g.add(peca(cilindro(0.13, 0.15, 0.28), cores.pele, { pos: [x, 0.14, z] }));
  g.add(peca(esfera(0.62), cores.borda, { pos: [0, 0.42, 0], esc: [1.05, 0.38, 1.05] }));
  g.add(peca(new THREE.SphereGeometry(0.6, 32, 16, 0, Math.PI * 2, 0, Math.PI / 2), cores.casco, { pos: [0, 0.48, -0.02], esc: [1, 0.95, 1] }));
  // placas do casco
  for (let i = 0; i < 6; i++) {
    const a = (i / 6) * Math.PI * 2;
    g.add(peca(esfera(0.11, 12), cores.borda, { pos: [Math.cos(a) * 0.36, 0.86, Math.sin(a) * 0.36], esc: [1, 0.35, 1], contorno: 0 }));
  }
  // cabeça
  const cab = new THREE.Group();
  cab.add(peca(esfera(0.36), cores.pele));
  olhos(cab, { y: 0.06, z: 0.27, dx: 0.14, r: 0.1 });
  bochechas(cab, { y: -0.08, z: 0.28, dx: 0.24, r: 0.05 });
  sorriso(cab, { y: -0.08, z: 0.355, r: 0.05 });
  cab.position.set(0, 0.62, 0.62);
  g.add(cab);
  if (forma === 'base') {
    const r = raio(0xffd84d, 0.55);
    r.position.set(0, 1.07, 0.6);
    g.add(r);
  }
  if (forma === 'tempo') {
    const rel = relogio();
    rel.scale.setScalar(1.25);
    rel.position.set(0, 1.0, 0.12);
    rel.rotation.x = -0.15;
    g.add(rel);
    const mini = relogio();
    mini.scale.setScalar(0.45);
    mini.position.set(0, 1.0, 0.62);
    g.add(mini);
  }
  if (forma === 'trovao') {
    for (const [x, z, rz] of [[-0.28, -0.05, 0.35], [0, -0.15, 0], [0.28, -0.05, -0.35]]) {
      const r = raio(0xffd84d, 0.6);
      r.position.set(x, 1.12, z);
      r.rotation.z = rz;
      g.add(r);
    }
    const n = nuvem();
    n.position.set(0.0, 1.62, 0.45);
    g.add(n);
  }
  return g;
}

// ---------------- Macaco (Macaquito e formas) ----------------
function macaco(forma) {
  const cores = {
    base:  { pelo: 0xc98a4b, rosto: 0xf3d6b0 },
    grama: { pelo: 0x6dae4f, rosto: 0xdcefc4 },
    pedra: { pelo: 0x8c8a86, rosto: 0xd9d4c7 },
  }[forma];
  const g = new THREE.Group();
  const larg = forma === 'pedra' ? 1.15 : 1;
  for (const s of [-1, 1]) g.add(peca(esfera(0.16, 16), cores.pelo, { pos: [s * 0.22, 0.12, 0.08], esc: [1, 0.7, 1.3] }));
  g.add(peca(esfera(0.42), cores.pelo, { pos: [0, 0.52, 0], esc: [larg, 1, 0.9] }));
  g.add(peca(esfera(0.28), cores.rosto, { pos: [0, 0.48, 0.24], esc: [1, 1.05, 0.6], contorno: 0 }));
  for (const s of [-1, 1]) g.add(peca(esfera(0.11, 16), cores.pelo, { pos: [s * 0.42 * larg, 0.5, 0.12], esc: [0.9, 1.4, 0.9] }));
  // rabo enrolado
  const rabo = peca(new THREE.TorusGeometry(0.22, 0.05, 10, 30, Math.PI * 1.5), cores.pelo, { pos: [0.22, 0.55, -0.42], rot: [0, Math.PI / 2, 0.4], contorno: 0.12 });
  g.add(rabo);
  // cabeça
  const cab = new THREE.Group();
  cab.add(peca(esfera(0.42), cores.pelo));
  cab.add(peca(esfera(0.3), cores.rosto, { pos: [0, -0.05, 0.2], esc: [1.1, 0.95, 0.75], contorno: 0 }));
  for (const s of [-1, 1]) {
    cab.add(peca(esfera(0.15, 20), cores.pelo, { pos: [s * 0.44, 0.04, 0], esc: [0.6, 1, 1] }));
    cab.add(peca(esfera(0.09, 16), 0xf6a3b5, { pos: [s * 0.49, 0.04, 0.02], esc: [0.4, 1, 1], contorno: 0 }));
  }
  olhos(cab, { y: 0.07, z: 0.33, dx: 0.14, r: 0.1 });
  bochechas(cab, { y: -0.1, z: 0.36, dx: 0.22, r: 0.05 });
  sorriso(cab, { y: -0.12, z: 0.41, r: 0.06 });
  cab.position.set(0, 1.18, 0.05);
  g.add(cab);
  if (forma === 'grama') {
    [[-0.22, 0.4, 0.4], [0, 0.48, 0], [0.22, 0.4, -0.4]].forEach(([x, y, rz]) => cab.add(peca(esfera(0.16, 16), 0x3e8e3a, { pos: [x, y, 0], rot: [0, 0, rz], esc: [0.55, 1.4, 0.25] })));
    g.add(peca(esfera(0.14, 16), 0x3e8e3a, { pos: [0.38, 0.92, -0.42], esc: [0.5, 1.2, 0.25], rot: [0, 0, -0.5] }));
  }
  if (forma === 'pedra') {
    const rocha = (r, pos) => peca(new THREE.DodecahedronGeometry(r, 0), 0x6f6b66, { pos, flat: true, contorno: 0.06 });
    g.add(rocha(0.18, [-0.38, 0.78, 0.0]));
    g.add(rocha(0.16, [0.4, 0.76, -0.04]));
    cab.add(rocha(0.15, [0.0, 0.42, -0.05]));
    cab.add(rocha(0.09, [-0.24, 0.35, 0.0]));
    g.add(rocha(0.12, [0.0, 0.62, 0.36]));
  }
  return g;
}

// ---------------- Foca (Topeta e formas) ----------------
function topete(cor) {
  const g = new THREE.Group();
  [[-0.08, 0.0, -0.35], [0.0, 0.06, 0], [0.08, 0.0, 0.35]].forEach(([x, y, rz]) => g.add(peca(cone(0.08, 0.32, 16), cor, { pos: [x, y + 0.12, 0.05], rot: [0.55, 0, rz] })));
  return g;
}

function foca(forma) {
  const cores = {
    base:    { corpo: 0xa9c6e3, barriga: 0xe8f1fa, topete: 0x3d4a7a },
    baleia:  { corpo: 0x4f7fd9, barriga: 0xcfe0fa, topete: 0x2a3566 },
    voadora: { corpo: 0xb9d7ea, barriga: 0xf2f8fc, topete: 0x3d4a7a },
  }[forma];
  const g = new THREE.Group();
  const grande = forma === 'baleia';
  g.add(peca(esfera(grande ? 0.72 : 0.55), cores.corpo, { pos: [0, grande ? 0.62 : 0.5, 0], esc: grande ? [1.15, 0.88, 1.15] : [1, 1.05, 1.1] }));
  g.add(peca(esfera(grande ? 0.5 : 0.38), cores.barriga, { pos: [0, grande ? 0.5 : 0.42, grande ? 0.5 : 0.36], esc: [1, 1, 0.5], contorno: 0 }));
  if (!grande) for (const s of [-1, 1]) g.add(peca(esfera(0.16, 16), cores.corpo, { pos: [s * 0.52, 0.32, 0.18], rot: [0, 0, s * 0.9], esc: [0.5, 1.2, 0.8] }));
  // cauda
  if (grande) {
    for (const s of [-1, 1]) g.add(peca(esfera(0.2, 16), cores.corpo, { pos: [s * 0.2, 0.5, -0.86], rot: [0.3, 0, s * 0.6], esc: [1.3, 0.3, 0.8] }));
    // jato d'água
    [[0, 1.58, 0.05, 0.08], [-0.1, 1.72, 0.05, 0.06], [0.1, 1.72, 0.05, 0.06]].forEach(([x, y, z, r]) => g.add(peca(esfera(r, 14), 0x9fd8ff, { pos: [x, y, z], esc: [0.8, 1.2, 0.8], contorno: 0.1 })));
  } else {
    g.add(peca(esfera(0.16, 16), cores.corpo, { pos: [0, 0.12, -0.5], esc: [1.6, 0.4, 0.8] }));
  }
  // rosto
  const cab = new THREE.Group();
  if (!grande) cab.add(peca(esfera(0.38), cores.corpo));
  olhos(cab, { y: 0.08, z: grande ? 0.0 : 0.3, dx: 0.15, r: 0.1 });
  cab.add(peca(esfera(0.06, 14), TINTA, { pos: [0, -0.04, grande ? 0.04 : 0.37], esc: [1.3, 0.8, 0.8], contorno: 0 }));
  bochechas(cab, { y: -0.08, z: grande ? 0.0 : 0.32, dx: 0.25, r: 0.05 });
  sorriso(cab, { y: -0.12, z: grande ? 0.06 : 0.37, r: 0.05 });
  const t = topete(cores.topete);
  t.position.set(0, grande ? 0.32 : 0.3, grande ? -0.1 : 0.0);
  cab.add(t);
  cab.position.set(0, grande ? 0.78 : 1.06, grande ? 0.78 : 0.12);
  g.add(cab);
  if (forma === 'voadora') {
    for (const s of [-1, 1]) {
      const asa = new THREE.Group();
      asa.add(peca(esfera(0.3, 20), 0xffffff, { esc: [1.3, 0.55, 0.12] }));
      asa.add(peca(esfera(0.12, 14), 0x8fb3d9, { pos: [s * 0.33, -0.05, 0.01], esc: [1, 0.6, 0.14], contorno: 0 }));
      asa.position.set(s * 0.62, 0.86, -0.18);
      asa.rotation.set(0, s * -0.35, s * 0.5);
      asa.userData.asa = s;
      g.add(asa);
    }
    // óculos de aviador na testa
    cab.add(peca(new THREE.TorusGeometry(0.07, 0.025, 8, 20), 0x8a5a2b, { pos: [-0.12, 0.24, 0.26], contorno: 0 }));
    cab.add(peca(new THREE.TorusGeometry(0.07, 0.025, 8, 20), 0x8a5a2b, { pos: [0.12, 0.24, 0.26], contorno: 0 }));
  }
  return g;
}

// ---------------- Pato (Patocó e formas) ----------------
function pato(forma) {
  const cores = {
    base:     { corpo: 0xf2c94c, bico: 0xf28c38, espiral: 0x8e5cb8 },
    psiquico: { corpo: 0xc79be6, bico: 0xf28c38, espiral: 0xff6fb5 },
    coral:    { corpo: 0xf58c7b, bico: 0xf2b84b, espiral: 0xffffff },
  }[forma];
  const g = new THREE.Group();
  for (const s of [-1, 1]) g.add(peca(esfera(0.13, 16), cores.bico, { pos: [s * 0.2, 0.05, 0.2], esc: [1.1, 0.35, 1.5] }));
  g.add(peca(esfera(0.62), cores.corpo, { pos: [0, 0.6, 0], esc: [1.1, 0.95, 1] }));
  for (const s of [-1, 1]) g.add(peca(esfera(0.2, 16), cores.corpo, { pos: [s * 0.66, 0.62, -0.05], rot: [0, 0, s * 0.5], esc: [0.45, 1, 1] }));
  g.add(peca(cone(0.12, 0.3, 12), cores.corpo, { pos: [0, 0.72, -0.62], rot: [-1.2, 0, 0] }));
  const cab = new THREE.Group();
  cab.add(peca(esfera(0.38), cores.corpo));
  cab.add(peca(esfera(0.15, 20), cores.bico, { pos: [0, -0.08, 0.36], esc: [1.4, 0.45, 1] }));
  olhos(cab, { y: 0.08, z: 0.28, dx: 0.15, r: 0.1 });
  bochechas(cab, { y: -0.06, z: 0.3, dx: 0.27, r: 0.05 });
  const esp = espiral(cores.espiral, forma === 'psiquico' ? 0.18 : 0.13, 0.026);
  esp.position.set(0, 0.27, 0.27);
  esp.rotation.x = -0.45;
  cab.add(esp);
  cab.position.set(0, 1.28, 0.12);
  g.add(cab);
  if (forma === 'psiquico') {
    for (let i = 0; i < 3; i++) {
      const orbe = peca(esfera(0.08, 16), 0xff9fd2, { contorno: 0.1 });
      orbe.userData.orbita = i;
      g.add(orbe);
    }
  }
  if (forma === 'coral') {
    const galho = (pos, rot, h, cor) => cab.add(peca(cilindro(0.035, 0.05, h, 10), cor, { pos, rot, contorno: 0.12 }));
    galho([0, 0.48, -0.05], [0, 0, 0], 0.32, 0xff6f61);
    galho([-0.1, 0.56, -0.05], [0, 0, 0.7], 0.2, 0xff6f61);
    galho([0.11, 0.54, -0.05], [0, 0, -0.7], 0.2, 0xff6f61);
    [[0, 0.66], [-0.17, 0.61], [0.18, 0.6]].forEach(([x, y]) => cab.add(peca(esfera(0.045, 12), 0xffd1c2, { pos: [x, y, -0.05], contorno: 0.12 })));
    g.add(peca(new THREE.ConeGeometry(0.12, 0.18, 8), 0xffe6cc, { pos: [0.5, 0.95, 0.25], rot: [0.3, 0, -0.6], flat: true }));
  }
  return g;
}

const FABRICAS = {
  voltuga: () => tartaruga('base'), 'voltuga-tempo': () => tartaruga('tempo'), 'voltuga-trovao': () => tartaruga('trovao'),
  macaquito: () => macaco('base'), 'macaquito-grama': () => macaco('grama'), 'macaquito-pedra': () => macaco('pedra'),
  topeta: () => foca('base'), 'topeta-baleia': () => foca('baleia'), 'topeta-voadora': () => foca('voadora'),
  patoco: () => pato('base'), 'patoco-psiquico': () => pato('psiquico'), 'patoco-coral': () => pato('coral'),
};

export const MODELOS = Object.keys(FABRICAS);

export function criarModelo(chave) {
  const fab = FABRICAS[chave] || FABRICAS.voltuga;
  const raiz = new THREE.Group();
  const corpo = fab();
  corpo.name = 'corpo';
  raiz.add(corpo);
  // sombra no chão
  const sombra = new THREE.Mesh(new THREE.CircleGeometry(0.62, 32), new THREE.MeshBasicMaterial({ color: TINTA, transparent: true, opacity: 0.18, depthWrite: false }));
  sombra.rotation.x = -Math.PI / 2;
  sombra.position.y = 0.002;
  raiz.add(sombra);
  return raiz;
}

export function descartar(obj) {
  obj.traverse((o) => {
    if (o.geometry) o.geometry.dispose();
    if (o.material && o.material !== matContorno) o.material.dispose();
  });
}
