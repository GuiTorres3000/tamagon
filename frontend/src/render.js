import * as THREE from 'three';
import { criarModelo, MODELOS } from './3d/modelos.js';
import { prepararCena, enquadrar } from './3d/palco.js';

// ?k=modelo -> um canvas 512x512 transparente | sem k -> grade com todos (revisão)
const params = new URLSearchParams(location.search);
const chave = params.get('k');
const tam = chave ? 512 : 200;
const lista = chave ? [chave] : MODELOS;
const raiz = document.getElementById('raiz');
const grade = document.createElement('div');
if (!chave) grade.className = 'grade';
raiz.appendChild(grade);
for (const k of lista) {
  const r = new THREE.WebGLRenderer({ antialias: true, alpha: true, preserveDrawingBuffer: true });
  r.setPixelRatio(1);
  r.setSize(tam, tam);
  r.setClearColor(0x000000, 0);
  const cena = new THREE.Scene();
  prepararCena(cena);
  const m = criarModelo(k);
  m.getObjectByName('corpo').rotation.y = 0.35;
  m.traverse((o) => { if (o.userData.orbita !== undefined) { const i = o.userData.orbita, a = 0.6 + (i * Math.PI * 2) / 3; o.position.set(Math.cos(a) * 0.85, 1.25, Math.sin(a) * 0.85); } });
  cena.add(m);
  const cam = new THREE.PerspectiveCamera(26, 1, 0.1, 60);
  enquadrar(cam, 1, 1);
  r.render(cena, cam);
  const d = document.createElement('div');
  r.domElement.id = 'c-' + k;
  d.appendChild(r.domElement);
  if (!chave) d.appendChild(Object.assign(document.createElement('span'), { textContent: k }));
  grade.appendChild(d);
}
window.pronto = true;
