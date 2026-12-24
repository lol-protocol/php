// Plantilla `cuello`: collares, gargantillas, bufandas, corbatas, gorgueras, pieles y otros adornos del cuello.
// `tipo` elige el adorno; `cuentas`, `colgante` y `rayas` lo detallan.
import { espejo, poligono, suavizar } from '../../nucleo/trazos.js';
import { lerp } from '../../nucleo/numeros.js';
import { aclarar, oscurecer } from '../../nucleo/color.js';
import { arco, cinta, esquinas, franja, linea, parte, pieza, recta, sombraDe } from './formas.js';
import { flecos } from './adornos.js';

function cuelloGorguera({ k, H, cx, w, yn }, partes, det) {
  const pts = [];
  const n = 22, rx = w.cuello * 2.5, ry = H * 0.026;
  for (let i = 0; i < n; i++) {
    const a = (i / n) * Math.PI * 2, r = i % 2 ? 1 : 1.13;
    pts.push([cx + Math.cos(a) * rx * r, yn + H * 0.02 + Math.sin(a) * ry * r]);
  }
  partes.push(parte(suavizar(pts, true), k.principal, k, { volumen: true }));
  det.push(linea(arco(cx, rx * 0.8, yn + H * 0.026, yn + H * 0.05), sombraDe(k.principal), 1.2, 0.5));
}

function cuelloAlto({ k, H, y, cx, w }, partes, det) {
  const top = y.menton + (y.cuello - y.menton) * 0.4;
  partes.push(parte(franja(cx, w.cuello * 1.02, top, w.cuello * 1.2, y.hombro - H * 0.01), k.principal, k));
  det.push(cinta(recta(cx, w.cuello * 1.02, top + 2), k.ribete ?? sombraDe(k.principal), 2.5));
}

/** La vuelta de tela de una bufanda: `a` y `b` son sus semianchos (en cuellos) y sube y baja `sube` y `baja` desde `yn`. */
const vueltaDeTela = ({ k, H, cx, w, yn }, a, b, sube, baja) =>
  parte(suavizar(esquinas(cx, w.cuello * a, yn - H * sube, w.cuello * b, yn + H * baja), true, 0.7), k.principal, k);

function cuelloBufanda(c, partes, det) {
  const { k, H, cx, w, yn } = c;
  partes.push(vueltaDeTela(c, 1.4, 1.7, 0.005, 0.045));
  const lx = cx + w.cuello * 0.9;
  partes.push(parte(poligono([[lx - 7, yn + H * 0.03], [lx + 9, yn + H * 0.03], [lx + 11, yn + H * 0.19], [lx - 5, yn + H * 0.19]]), k.principal, k));
  det.push(cinta(`M${lx - 5} ${yn + H * 0.17}L${lx + 11} ${yn + H * 0.17}`, k.ribete ?? k.secundario, 4));
}

// collar ancho egipcio
function cuelloPectoral({ k, H, y, w, arc }, partes, det) {
  for (let i = 0; i < 4; i++) {
    const yy = y.hombro - H * 0.005, aw = w.cuello * (1.5 + i * 0.55), pr = H * (0.045 + i * 0.026);
    det.push(linea(arc(yy, aw, pr), [k.principal, k.secundario, k.detalle, k.ribete ?? k.principal][i], H * 0.0125, 1, { cap: 'butt',
      dash: i % 2 ? '1 4' : undefined, contorno: oscurecer(k.principal, 0.5) }));
  }
}

function cuelloTrapelacucha({ k, H, y, cx, w, arc }, partes, det) {
  det.push(linea(arc(y.hombro - H * 0.004, w.cuello * 1.5, H * 0.07), k.principal, 1.8, 1));
  det.push(pieza(poligono([[cx - 10, y.pecho + H * 0.035], [cx + 10, y.pecho + H * 0.035], [cx + 14, y.pecho + H * 0.085], [cx, y.pecho + H * 0.1],
    [cx - 14, y.pecho + H * 0.085]]), k.principal, 1.2));
  for (const dx of [-8, 0, 8]) det.push({ d: suavizar([[cx + dx - 2.5, y.pecho + H * 0.1], [cx + dx, y.pecho + H * 0.115], [cx + dx + 2.5,
    y.pecho + H * 0.1], [cx + dx, y.pecho + H * 0.095]]), fill: k.secundario });
}

function cuelloCuentasLargas({ k, H, y, w, arc }, partes, det) {
  for (let i = 0; i < 3; i++) det.push(linea(arc(y.hombro - H * 0.002, w.cuello * 1.4, H * (0.1 + i * 0.045)), i % 2 ? k.secundario : k.principal, 4, 1,
    { dash: '0.1 7' }));
}

// cuello de piel: puntitos mullidos alrededor del cuello y sobre los hombros
function cuelloPiel({ k, H, y, cx, w }, partes, det) {
  det.push(linea(arco(cx, w.cuello * 2.6, y.hombro - H * 0.002, y.hombro + H * 0.085), k.principal, 15, 1, { dash: '0.1 7', cap: 'round' }));
  det.push(linea(arco(cx, w.cuello * 3.1, y.hombro + H * 0.012, y.hombro + H * 0.1), aclarar(k.principal, 0.1), 13, 1, { dash: '0.1 7.5', cap: 'round' }));
}

// capita corta sobre los hombros
function cuelloEsclavina({ k, H, y, cx, w }, partes, det) {
  const mitad = [[0, y.hombro + H * 0.036, true], [w.cuello * 1.3, y.hombro - H * 0.016], [w.hombro + H * 0.025, y.hombro + H * 0.008],
    [w.hombro + H * 0.045, y.axila + H * 0.03], [w.pecho * 0.85, y.pecho + H * 0.03], [0, y.pecho + H * 0.055, true]];
  partes.push(parte(suavizar(espejo(mitad, cx)), k.principal, k, { proyecta: true }));
  det.push(cinta(arco(cx, w.pecho * 0.85, y.pecho + H * 0.03, y.pecho + H * 0.075), k.ribete ?? k.secundario, 3));
}

// bufanda larga con dos puntas colgando
function cuelloChalina(c, partes, det) {
  const { M, k, H, cx, w, yn } = c;
  partes.push(vueltaDeTela(c, 1.5, 1.8, 0.004, 0.04));
  for (const [sg, largo] of [[-1, 0.15], [1, 0.2]]) {
    const x0 = cx + sg * w.cuello * 0.6;
    partes.push(parte(poligono([[x0 - 8, yn + H * 0.03], [x0 + 8, yn + H * 0.03], [x0 + 9, yn + H * largo], [x0 - 7, yn + H * largo]]), k.principal, k,
      { proyecta: true }));
    det.push(cinta(`M${x0 - 7} ${yn + H * largo - 4}L${x0 + 9} ${yn + H * largo - 4}`, k.secundario ?? k.ribete, 3));
    det.push(...flecos({ ...M, cx: x0 + 1 }, yn + H * largo, 8, k.secundario ?? k.principal).slice(0, 5));
  }
}

// pañuelo anudado al cuello
function cuelloTriangulo({ k, H, y, cx, w, yn }, partes, det) {
  partes.push(parte(poligono([[cx - w.cuello * 1.5, y.hombro - H * 0.014], [cx + w.cuello * 1.5, y.hombro - H * 0.014], [cx, y.pecho + H * 0.02]]),
    k.principal, k, { proyecta: true }));
  det.push({ d: suavizar([[cx - 6, yn + H * 0.03], [cx, yn + H * 0.045], [cx + 6, yn + H * 0.03], [cx, yn + H * 0.018]], true, 0.4),
    fill: aclarar(k.principal, 0.1), stroke: sombraDe(k.principal), sw: 0.8 });
}

// cuello ancho y redondeado
function cuelloBabero({ k, H, y, cx, w }, partes, det) {
  const mitad = [[0, y.hombro + H * 0.062, true], [w.cuello * 1.2, y.hombro + H * 0.04], [w.cuello * 2.6, y.hombro + H * 0.034], [w.cuello * 3.3,
    y.hombro + H * 0.006], [w.cuello * 1.3, y.hombro - H * 0.016], [0, y.hombro - H * 0.012, true]];
  partes.push(parte(suavizar(espejo(mitad, cx)), aclarar(k.principal, 0.1), k, { proyecta: true }));
}

function cuelloCorbata({ p, k, H, y, cx }, partes, det) {
  const yk = y.hombro + H * 0.035;
  partes.push(parte(franja(cx, 5, yk - 3, 3.5, yk + 5), k.principal, k, { volumen: false }));
  partes.push(parte(poligono([[cx - 3.5, yk + 4], [cx + 3.5, yk + 4], [cx + 7, yk + H * 0.12], [cx, yk + H * 0.135], [cx - 7, yk + H * 0.12]]),
    k.principal, k, { volumen: false }));
  if (p.rayas !== false) det.push(linea(`M${cx - 4} ${yk + H * 0.06}L${cx + 4} ${yk + H * 0.05}M${cx - 5} ${yk + H * 0.085}L${cx + 5} ${yk + H * 0.075}`, k.secundario, 1.6, 0.9));
}

function cuelloGargantilla({ k, H, w, yn, arc }, partes, det) {
  det.push(linea(arc(yn + H * 0.012, w.cuello * 1.05, H * 0.02), k.principal, 4, 1, { dash: '0.1 6' }));
}

function cuelloLazo({ k, H, cx, yn }, partes, det) {
  for (const s of [-1, 1]) det.push(pieza(suavizar([[cx, yn + H * 0.04], [cx + s * 18, yn + H * 0.02], [cx + s * 17, yn + H * 0.06]]), k.principal, 1));
  det.push({ d: suavizar(esquinas(cx, 3, yn + H * 0.032, 3, yn + H * 0.05)), fill: k.secundario });
}

function cuelloPorDefecto({ p, k, H, y, cx, w, arc }, partes, det) {
  det.push(linea(arc(y.hombro - H * 0.002, w.cuello * 1.45, H * 0.065), k.principal, 5, 1, { dash: p.cuentas === false ? undefined : '0.1 8' }));
  if (p.colgante) det.push(pieza(suavizar([[cx - 5, y.hombro + H * 0.062], [cx, y.hombro + H * 0.062 + 10], [cx + 5, y.hombro + H * 0.062], [cx,
    y.hombro + H * 0.062 - 5]]), k.secundario, 1));
}

const ADORNOS_CUELLO = {
  gorguera: cuelloGorguera,
  alto: cuelloAlto,
  bufanda: cuelloBufanda,
  pectoral: cuelloPectoral,
  trapelacucha: cuelloTrapelacucha,
  'cuentas-largas': cuelloCuentasLargas,
  piel: cuelloPiel,
  esclavina: cuelloEsclavina,
  chalina: cuelloChalina,
  triangulo: cuelloTriangulo,
  babero: cuelloBabero,
  corbata: cuelloCorbata,
  gargantilla: cuelloGargantilla,
  lazo: cuelloLazo,
};

/** Plantilla `cuello`: arma las partes y detalles del adorno que elige `p.tipo` (por defecto, un collar). */
export function cuello(M, p, k, ctx) {
  const { H, y, cx, w } = M;
  const yn = lerp(y.menton, y.hombro, 0.52);
  const arc = (yy, ancho, prof) => arco(cx, ancho, yy, yy + prof);
  const partes = [], det = [];
  (ADORNOS_CUELLO[p.tipo ?? 'collar'] ?? cuelloPorDefecto)({ M, p, k, H, y, cx, w, yn, arc }, partes, det);
  return { atras: [], partes, detalles: det };
}
