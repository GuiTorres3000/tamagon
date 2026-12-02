// Um único WebGLRenderer para todas as criaturas da tela. Cada card tem um <canvas> 2D comum;
// o palco renderiza a criatura numa região do canvas WebGL e copia para o card. Assim a página
// não estoura o limite de contextos WebGL do navegador, mesmo com muitas criaturas.
import * as THREE from 'three';
import { criarModelo, descartar } from './modelos.js';

export function suportaWebGL() {
  try { const c = document.createElement('canvas'); return !!(c.getContext('webgl2') || c.getContext('webgl')); } catch { return false; }
}

export function prepararCena(cena) {
  cena.add(new THREE.HemisphereLight(0xffffff, 0x9fae86, 1.7));
  const sol = new THREE.DirectionalLight(0xffffff, 1.8);
  sol.position.set(2.5, 4, 3.5);
  cena.add(sol);
}

export function enquadrar(camera, aspecto, zoom = 1) {
  camera.fov = 26;
  camera.aspect = aspecto;
  const dist = (5.3 / Math.min(aspecto, 1)) / zoom;
  camera.position.set(0, 1.2, dist);
  camera.lookAt(0, 0.86, 0);
  camera.updateProjectionMatrix();
}

const reduzMovimento = typeof window !== 'undefined' && window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export class Vista {
  constructor(canvas, chave, { lado = 'a', zoom = 1 } = {}) {
    this.canvas = canvas;
    this.ctx = canvas.getContext('2d');
    this.modelo = criarModelo(chave);
    this.corpo = this.modelo.getObjectByName('corpo');
    this.zoom = zoom;
    this.fase = Math.random() * 6;
    this.base = lado === 'b' ? -0.35 : 0.35;
    this.visivel = true;
    this.desmaiado = false;
    this.queda = 0;
    this.acaoAtual = null;
    this.materiais = [];
    this.asas = [];
    this.orbes = [];
    this.modelo.traverse((o) => {
      if (o.isMesh && o.userData.colorivel) this.materiais.push(o.material);
      if (o.userData.asa) this.asas.push(o);
      if (o.userData.orbita !== undefined) this.orbes.push(o);
    });
  }

  acao(tipo) { this.acaoAtual = { tipo, inicio: null }; }

  animar(t) {
    const c = this.corpo;
    const calmo = reduzMovimento ? 0 : 1;
    let y = Math.sin(t * 2.2 + this.fase) * 0.035 * calmo;
    let rotY = this.base + Math.sin(t * 0.8 + this.fase) * 0.16 * calmo;
    let x = 0, z = 0, esc = 1, brilho = 0, corBrilho = 0xff3b3b;

    const a = this.acaoAtual;
    if (a) {
      if (a.inicio === null) a.inicio = t;
      const dur = { atacar: 0.45, dano: 0.5, cura: 0.6, vitoria: 1.2 }[a.tipo] || 0.5;
      const p = Math.min(1, (t - a.inicio) / dur);
      const s = Math.sin(p * Math.PI);
      if (a.tipo === 'atacar') { z = s * 0.55; esc = 1 + s * 0.08; rotY = this.base * (1 - s); }
      if (a.tipo === 'dano') { x = Math.sin(p * Math.PI * 7) * 0.09 * (1 - p); brilho = 1 - p; }
      if (a.tipo === 'cura') { y += s * 0.22; esc = 1 + s * 0.06; brilho = s * 0.7; corBrilho = 0x5bd16b; }
      if (a.tipo === 'escudo') { esc = 1 + s * 0.07; brilho = s * 0.6; corBrilho = 0x6c7bff; }
      if (a.tipo === 'vitoria') { y += Math.abs(Math.sin(p * Math.PI * 3)) * 0.28; }
      if (p >= 1) this.acaoAtual = null;
    }
    // queda ao desmaiar (e volta suave se reviver)
    this.queda += ((this.desmaiado ? 1 : 0) - this.queda) * 0.12;
    c.position.set(x, y - this.queda * 0.18, z);
    c.rotation.set(0, rotY * (1 - this.queda), this.queda * 1.35);
    c.scale.setScalar(esc);
    for (const m of this.materiais) { m.emissive.setHex(corBrilho); m.emissiveIntensity = brilho * 0.55; }
    for (const asa of this.asas) asa.rotation.z = asa.userData.asa * (0.5 + Math.sin(t * 9) * 0.35 * calmo);
    this.orbes.forEach((o, i) => {
      const ang = t * 1.6 + (i * Math.PI * 2) / 3;
      o.position.set(Math.cos(ang) * 0.85, 1.25 + Math.sin(t * 2 + i) * 0.12, Math.sin(ang) * 0.85);
    });
  }

  descartar() { descartar(this.modelo); }
}

class Palco {
  constructor() {
    this.renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    this.renderer.setClearColor(0x000000, 0);
    this.renderer.setPixelRatio(1);
    this.dpr = Math.min(window.devicePixelRatio || 1, 2);
    this.largura = 0;
    this.altura = 0;
    this.cena = new THREE.Scene();
    prepararCena(this.cena);
    this.camera = new THREE.PerspectiveCamera(26, 1, 0.1, 60);
    this.vistas = new Set();
    this.relogio = new THREE.Clock();
    this.ultimo = 0;
    this.loop = this.loop.bind(this);
    requestAnimationFrame(this.loop);
  }

  registrar(vista) { this.vistas.add(vista); }
  remover(vista) { this.vistas.delete(vista); }

  garantirTamanho(largura, altura) {
    if (largura > this.largura || altura > this.altura) {
      this.largura = Math.max(largura, this.largura);
      this.altura = Math.max(altura, this.altura);
      this.renderer.setSize(this.largura, this.altura, false);
    }
  }

  loop() {
    requestAnimationFrame(this.loop);
    if (document.hidden || !this.vistas.size) return;
    const tempo = this.relogio.getElapsedTime();
    if (tempo - this.ultimo < 1 / 40) return; // ~40 quadros por segundo bastam e economizam bateria
    this.ultimo = tempo;
    for (const vista of this.vistas) if (vista.visivel) this.desenhar(vista, tempo);
  }

  // Renderiza a criatura no canto do canvas WebGL e copia esse pedaço para o canvas do cartão
  desenhar(vista, tempo) {
    const largura = Math.round(vista.canvas.clientWidth * this.dpr);
    const altura = Math.round(vista.canvas.clientHeight * this.dpr);
    if (!largura || !altura) return;
    if (vista.canvas.width !== largura) vista.canvas.width = largura;
    if (vista.canvas.height !== altura) vista.canvas.height = altura;
    this.garantirTamanho(largura, altura);
    vista.animar(tempo);
    enquadrar(this.camera, largura / altura, vista.zoom);
    this.cena.add(vista.modelo);
    this.renderer.setViewport(0, 0, largura, altura);
    this.renderer.setScissor(0, 0, largura, altura);
    this.renderer.setScissorTest(true);
    this.renderer.clear();
    this.renderer.render(this.cena, this.camera);
    this.cena.remove(vista.modelo);
    vista.ctx.clearRect(0, 0, largura, altura);
    vista.ctx.drawImage(this.renderer.domElement, 0, this.altura - altura, largura, altura, 0, 0, largura, altura);
  }
}

let instancia = null;
export function palco() {
  if (!instancia) instancia = new Palco();
  return instancia;
}
