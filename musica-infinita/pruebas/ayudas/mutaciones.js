'use strict';

// Mutaciones deterministas de archivos para las pruebas de robustez: a partir de un archivo válido
// (un MIDI, una SoundFont, un JSON) se fabrican variantes dañadas del modo en que se dañan los
// archivos de verdad (bits cambiados, cortes, bytes pisados, longitudes absurdas) y del modo en que
// los fabricaría alguien que quiere romper el lector. El mismo número de semilla da las mismas
// variantes, así un fallo se puede repetir.

const crypto = require('node:crypto');

function azar(semilla) {
  let s = semilla >>> 0 || 1;
  return function () {
    s = (Math.imul(s, 1664525) + 1013904223) >>> 0;
    return s / 4294967296;
  };
}

function entre(r, a, b) {
  return a + Math.floor(r() * (b - a + 1));
}

/** Una variante de `bytes` (Uint8Array), según la estrategia `k` (0..9). */
function mutar(bytes, r, k) {
  const b = Uint8Array.from(bytes);
  const n = b.length;
  switch (k) {
    case 0: { // unos pocos bits cambiados
      for (let i = entre(r, 1, 8); i > 0; i--) b[entre(r, 0, n - 1)] ^= 1 << entre(r, 0, 7);
      return b;
    }
    case 1: // cortado en cualquier punto
      return b.slice(0, entre(r, 0, n));
    case 2: { // un tramo pisado con 0x00, 0xFF o ruido
      const ini = entre(r, 0, n - 1);
      const largo = Math.min(n - ini, entre(r, 1, 64));
      const modo = entre(r, 0, 2);
      for (let i = 0; i < largo; i++) b[ini + i] = modo === 0 ? 0 : modo === 1 ? 255 : entre(r, 0, 255);
      return b;
    }
    case 3: { // bytes insertados en el medio
      const ini = entre(r, 0, n);
      const extra = new Uint8Array(entre(r, 1, 32)).map(function () { return entre(r, 0, 255); });
      const out = new Uint8Array(n + extra.length);
      out.set(b.subarray(0, ini), 0);
      out.set(extra, ini);
      out.set(b.subarray(ini), ini + extra.length);
      return out;
    }
    case 4: { // bytes borrados del medio
      const ini = entre(r, 0, n - 1);
      const largo = Math.min(n - ini, entre(r, 1, 32));
      const out = new Uint8Array(n - largo);
      out.set(b.subarray(0, ini), 0);
      out.set(b.subarray(ini + largo), ini);
      return out;
    }
    case 5: { // un campo de 4 bytes (una longitud) con un valor enorme, en las dos formas de ordenar bytes
      const i = entre(r, 0, Math.max(0, n - 4));
      const v = [0xffffffff, 0x7fffffff, 0x80000000, 0x10000000, 0x00ffffff][entre(r, 0, 4)];
      if (r() < 0.5) {
        b[i] = v >>> 24;
        b[i + 1] = (v >>> 16) & 255;
        b[i + 2] = (v >>> 8) & 255;
        b[i + 3] = v & 255;
      } else {
        b[i] = v & 255;
        b[i + 1] = (v >>> 8) & 255;
        b[i + 2] = (v >>> 16) & 255;
        b[i + 3] = v >>> 24;
      }
      return b;
    }
    case 6: { // un campo de 2 bytes con un valor extremo
      const i = entre(r, 0, Math.max(0, n - 2));
      const v = [0, 1, 0xffff, 0x8000, 0x7fff][entre(r, 0, 4)];
      b[i] = r() < 0.5 ? v >> 8 : v & 255;
      b[i + 1] = r() < 0.5 ? v & 255 : v >> 8;
      return b;
    }
    case 7: { // se repite un trozo (se duplican registros)
      const ini = entre(r, 0, n - 1);
      const largo = Math.min(n - ini, entre(r, 1, 128));
      const out = new Uint8Array(n + largo);
      out.set(b.subarray(0, ini + largo), 0);
      out.set(b.subarray(ini, ini + largo), ini + largo);
      out.set(b.subarray(ini + largo), ini + 2 * largo);
      return out;
    }
    case 8: // bytes al azar de largo cualquiera
      return new Uint8Array(entre(r, 0, 600)).map(function () { return entre(r, 0, 255); });
    default: { // la cabecera intacta y el resto al azar
      const conserva = Math.min(n, entre(r, 4, 24));
      const out = new Uint8Array(entre(r, conserva, conserva + 400));
      out.set(b.subarray(0, conserva), 0);
      for (let i = conserva; i < out.length; i++) out[i] = entre(r, 0, 255);
      return out;
    }
  }
}

/** Variantes de un texto (para los JSON): cortes, caracteres cambiados, anidado profundo, números enormes. */
function mutarTexto(texto, r, k) {
  const n = texto.length;
  switch (k % 6) {
    case 0:
      return texto.slice(0, entre(r, 0, n));
    case 1: {
      const i = entre(r, 0, Math.max(0, n - 1));
      return texto.slice(0, i) + String.fromCharCode(entre(r, 0, 255)) + texto.slice(i + 1);
    }
    case 2:
      return '['.repeat(entre(r, 1000, 200000)) + texto;
    case 3:
      return texto.replace(/-?\d+(\.\d+)?/g, function (m) { return r() < 0.3 ? ['1e999', '-1e999', 'NaN', '0.00000001', '99999999999999999999'][entre(r, 0, 4)] : m; });
    case 4:
      return texto.replace(/"([^"]*)"/g, function (m) { return r() < 0.2 ? '"' + '\u0000<>'.repeat(entre(r, 1, 40)) + '"' : m; });
    default:
      return texto.replace(/:\s*(\[|\{)/g, function (m) { return r() < 0.3 ? ': null' : m; });
  }
}

// Lee cada caso ([nombre, bytes]) y resume en un hash lo que sale: el texto de lo leído o el mensaje del error.
function huella(casos, leer) {
  const h = crypto.createHash('sha256');
  const total = { leidos: 0, rotos: 0 };
  for (const [nombre, bytes] of casos) {
    let texto;
    try {
      texto = leer(bytes);
      total.leidos++;
    } catch (e) {
      texto = e.constructor.name + ': ' + e.message;
      total.rotos++;
    }
    h.update(nombre + '\n' + texto + '\n');
  }
  return Object.assign(total, { hash: h.digest('hex').slice(0, 16) });
}

module.exports = { azar: azar, entre: entre, mutar: mutar, mutarTexto: mutarTexto, huella: huella };
