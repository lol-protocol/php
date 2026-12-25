'use strict';

// Un DOM falso para fijar el cableado de la interfaz sin navegador: cada elemento (por id) anota
// en un registro común lo que se le hace (propiedades que se escriben, clases, escuchas, foco,
// elementos añadidos) y guarda sus escuchas para poder dispararlos después. No imita el DOM:
// solo lo que usan los módulos de interfaz de la aplicación.

function crear() {
  const registro = [];
  const escuchas = []; // { donde, evento, fn, opciones }
  const elementos = new Map();
  const creados = []; // los que salen de createElement, en orden
  const temporizadores = [];
  let contador = 0;

  function texto(v) {
    if (typeof v === 'function') return '[fn]';
    if (v && typeof v === 'object' && v.nombre) return '<' + v.nombre + '>';
    return JSON.stringify(v);
  }

  /** Un elemento falso; `tipo` decide qué selectores cumple (text, number, range, select u otro). */
  function elemento(nombre, tipo, valores) {
    const base = Object.assign({
      nombre: nombre,
      tipo: tipo || 'otro',
      value: '',
      checked: false,
      hidden: false,
      textContent: '',
      children: [],
      classList: {
        add: function (c) { registro.push(nombre + '.classList.add(' + c + ')'); },
        remove: function (c) { registro.push(nombre + '.classList.remove(' + c + ')'); },
        toggle: function (c, f) { registro.push(nombre + '.classList.toggle(' + c + ',' + f + ')'); },
        contains: function () { return false; },
      },
      style: new Proxy({}, { set: function (t, k, v) { t[k] = v; registro.push(nombre + '.style.' + String(k) + '=' + texto(v)); return true; } }),
      addEventListener: function (evento, fn, opciones) {
        registro.push(nombre + '.addEventListener(' + evento + (opciones ? ',' + JSON.stringify(opciones) : '') + ')');
        escuchas.push({ donde: nombre, evento: evento, fn: fn, opciones: opciones });
      },
      // como el real, acepta varios hijos, y textos sueltos entre ellos
      append: function () {
        const hijos = Array.from(arguments);
        registro.push(nombre + '.append(' + hijos.map(function (h) {
          return typeof h === 'string' ? 'texto=' + JSON.stringify(h) : h.nombre + ' value=' + texto(h.value) + ' text=' + texto(h.textContent);
        }).join(' + ') + ')');
        for (const h of hijos) base.children.push(h);
      },
      setAttribute: function (k, v) { registro.push(nombre + '.setAttribute(' + k + ',' + texto(v) + ')'); },
      focus: function () { registro.push(nombre + '.focus()'); },
      matches: function (sel) {
        return sel.indexOf('input[type="' + base.tipo + '"]') >= 0 || (base.tipo === 'select' && /(^|, )select$/.test(sel));
      },
    }, valores);
    return new Proxy(base, {
      set: function (t, k, v) {
        t[k] = v;
        registro.push(nombre + '.' + String(k) + '=' + texto(v));
        return true;
      },
    });
  }

  const documento = {
    getElementById: function (id) {
      if (!elementos.has(id)) elementos.set(id, elemento(id, TIPOS[id]));
      return elementos.get(id);
    },
    createElement: function (etiqueta) {
      const el = elemento(etiqueta + '#' + (++contador));
      creados.push(el);
      return el;
    },
    body: elemento('body'),
    addEventListener: function (evento, fn, opciones) {
      registro.push('document.addEventListener(' + evento + ')');
      escuchas.push({ donde: 'document', evento: evento, fn: fn, opciones: opciones });
    },
  };

  const TIPOS = { estilo: 'select', 'modo-visual': 'select', semilla: 'text', 'bits-grabacion': 'select', minutos: 'number', formato: 'select', volumen: 'range', tempo: 'range', reverb: 'range' };

  return {
    registro: registro,
    escuchas: escuchas,
    elementos: elementos,
    creados: creados,
    temporizadores: temporizadores,
    documento: documento,
    elemento: elemento,
    texto: texto,
    /** Los escuchas ya registrados, en el orden en que se registraron. */
    registrados: function (donde, evento) {
      return escuchas.filter(function (e) { return (!donde || e.donde === donde) && (!evento || e.evento === evento); });
    },
    /** Funciones de ventana para el contexto: temporizadores falsos que solo se guardan. */
    temporizadoresFalsos: function () {
      return {
        setTimeout: function (fn, ms) { temporizadores.push({ fn: fn, ms: ms }); registro.push('setTimeout(' + ms + ')'); return temporizadores.length; },
        clearTimeout: function (id) { registro.push('clearTimeout(' + id + ')'); },
        setInterval: function (fn, ms) { temporizadores.push({ fn: fn, ms: ms, repetido: true }); registro.push('setInterval(' + ms + ')'); return temporizadores.length; },
        clearInterval: function (id) { registro.push('clearInterval(' + id + ')'); },
      };
    },
  };
}

module.exports = { crear: crear };
