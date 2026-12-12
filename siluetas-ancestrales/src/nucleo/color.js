// Color: conversiones hex, RGB y HSL, mezclas, luminancia y variaciones.

import { limitar, lerp } from './numeros.js';

export function hexARgb(hex) {
  const h = hex.replace('#', '');
  const t = h.length === 3 ? h.split('').map((c) => c + c).join('') : h;
  return [parseInt(t.slice(0, 2), 16), parseInt(t.slice(2, 4), 16), parseInt(t.slice(4, 6), 16)];
}
export function rgbAHex(r, g, b) {
  const c = (v) => limitar(Math.round(v), 0, 255).toString(16).padStart(2, '0');
  return `#${c(r)}${c(g)}${c(b)}`;
}
export function rgbAHsl(r, g, b) {
  r /= 255; g /= 255; b /= 255;
  const mx = Math.max(r, g, b), mn = Math.min(r, g, b), l = (mx + mn) / 2;
  if (mx === mn) return [0, 0, l];
  const d = mx - mn, s = l > 0.5 ? d / (2 - mx - mn) : d / (mx + mn);
  let h = mx === r ? (g - b) / d + (g < b ? 6 : 0) : mx === g ? (b - r) / d + 2 : (r - g) / d + 4;
  return [h * 60, s, l];
}
export function hslARgb(h, s, l) {
  h = ((h % 360) + 360) % 360 / 360;
  if (s === 0) return [l * 255, l * 255, l * 255];
  const q = l < 0.5 ? l * (1 + s) : l + s - l * s, p = 2 * l - q;
  const f = (t) => {
    t = (t + 1) % 1;
    if (t < 1 / 6) return p + (q - p) * 6 * t;
    if (t < 1 / 2) return q;
    if (t < 2 / 3) return p + (q - p) * (2 / 3 - t) * 6;
    return p;
  };
  return [f(h + 1 / 3) * 255, f(h) * 255, f(h - 1 / 3) * 255];
}
export const hexAHsl = (hex) => rgbAHsl(...hexARgb(hex));
export const hslAHex = (h, s, l) => rgbAHex(...hslARgb(h, limitar(s, 0, 1), limitar(l, 0, 1)));

export function mezclar(a, b, t) {
  const A = hexARgb(a), B = hexARgb(b);
  return rgbAHex(lerp(A[0], B[0], t), lerp(A[1], B[1], t), lerp(A[2], B[2], t));
}
export const oscurecer = (hex, t) => mezclar(hex, '#000000', t);
export const aclarar = (hex, t) => mezclar(hex, '#ffffff', t);
export function luminancia(hex) {
  const [r, g, b] = hexARgb(hex).map((v) => { v /= 255; return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4; });
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
}
/** Cambia un color un poco (tono en grados, saturación y luminosidad en 0..1), para que dos prendas del mismo tinte no sean idénticas. */
export function variar(hex, azar, { tono = 6, sat = 0.06, luz = 0.05 } = {}) {
  const [h, s, l] = hexAHsl(hex);
  return hslAHex(h + azar.entre(-tono, tono), s + azar.entre(-sat, sat), l + azar.entre(-luz, luz));
}
export const esHex = (v) => typeof v === 'string' && /^#[0-9a-f]{6}$/i.test(v);
