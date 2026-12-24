'use strict';

// Un AudioContext falso para probar en Node el código que arma grafos de Web Audio.
// No suena nada: cada nodo, parámetro y conexión que se crea o se toca queda anotado en `registro`
// (una línea de texto por hecho), para comparar el grafo exacto que arma el sintetizador antes y
// después de reordenar su código.

const crypto = require('node:crypto');

const PARAMETROS = {
  oscilador: ['frequency', 'detune'],
  fuente: ['playbackRate', 'detune'],
  ganancia: ['gain'],
  filtro: ['frequency', 'detune', 'Q', 'gain'],
  panoramico: ['pan'],
};

function crear(opciones) {
  const registro = [];
  let contador = 0;
  const sampleRate = (opciones && opciones.sampleRate) || 22050;

  function anotar(t) {
    registro.push(t);
  }

  function parametro(dueno, nombre) {
    let valor = 0;
    const id = dueno + '.' + nombre;
    return new Proxy({}, {
      get: function (_, k) {
        if (k === 'value') return valor;
        return function () {
          anotar(id + '.' + String(k) + '(' + Array.prototype.join.call(arguments, ',') + ')');
        };
      },
      set: function (_, k, v) {
        if (k === 'value') {
          valor = v;
          anotar(id + '=' + v);
        }
        return true;
      },
    });
  }

  function nodo(tipo, clase) {
    const id = tipo + '#' + contador++;
    const params = {};
    const propios = {};
    for (const p of PARAMETROS[clase] || []) params[p] = parametro(id, p);
    anotar('crear ' + id);
    return new Proxy(propios, {
      get: function (t, k) {
        if (k === '_id') return id;
        if (params[k]) return params[k];
        if (k in t) return t[k];
        if (k === 'connect') {
          return function (destino, a, b) {
            anotar(id + '.connect(' + (destino && destino._id ? destino._id : '?') + (a === undefined ? '' : ',' + a) + (b === undefined ? '' : ',' + b) + ')');
          };
        }
        if (k === 'start' || k === 'stop' || k === 'disconnect' || k === 'setPeriodicWave') {
          return function (x) {
            anotar(id + '.' + k + '(' + (x && x._id ? x._id : x === undefined ? '' : x) + ')');
          };
        }
        return undefined;
      },
      set: function (t, k, v) {
        t[k] = v;
        anotar(id + '.' + String(k) + '=' + (v && v._id ? v._id : v));
        return true;
      },
    });
  }

  const ctx = {
    sampleRate: sampleRate,
    currentTime: 0,
    createGain: function () { return nodo('gain', 'ganancia'); },
    createOscillator: function () { return nodo('osc', 'oscilador'); },
    createBiquadFilter: function () { return nodo('filtro', 'filtro'); },
    createStereoPanner: function () { return nodo('pan', 'panoramico'); },
    createBufferSource: function () { return nodo('fuente', 'fuente'); },
    createPeriodicWave: function (re, im) {
      let suma = 0;
      for (let i = 0; i < im.length; i++) suma += im[i] * (i + 1) + re[i];
      anotar('onda(' + im.length + ',' + suma.toFixed(9) + ')');
      return { _id: 'onda#' + contador++ };
    },
    createBuffer: function (canales, largo, sr) {
      const datos = new Float32Array(largo);
      const b = {
        _id: 'buffer#' + contador++,
        sampleRate: sr,
        duration: largo / sr,
        length: largo,
        getChannelData: function () { return datos; },
        copyToChannel: function (x) { datos.set(x); },
      };
      anotar('buffer(' + canales + ',' + largo + ',' + sr + ')');
      return b;
    },
  };

  return { ctx: ctx, registro: registro };
}

/**
 * El mínimo de un Sintetizador para probar sus métodos por separado: `piezas` son los métodos y lo
 * que cada prueba agregue. Anota cada voz registrada (con los `campos` pedidos) y cada una apagada.
 */
function motor(registro, ctx, campos, piezas) {
  const m = {
    ctx: ctx,
    buffers: new Map(),
    ondas: {},
    voces: [],
    registrar: function (v) {
      const datos = campos.map(function (k) { return k + '=' + v[k]; }).join(',');
      registro.push('registrar(' + datos + ',gain=' + v.gain._id + ',fuentes=' + v.fuentes.map(function (f) { return f._id; }).join('|') + ')');
      this.voces.push(v);
    },
    apagar: function (v, t, d) {
      registro.push('apagar(' + v.clase + ',' + t + ',' + d + ')');
    },
  };
  return Object.assign(m, piezas);
}

/** Un hash corto de todo lo anotado: si no cambia, el grafo de audio es el mismo. */
function hash(registro) {
  return crypto.createHash('sha256').update(registro.join('\n')).digest('hex').slice(0, 16);
}

module.exports = { crear: crear, motor: motor, hash: hash };
