/*
 * Almacenamiento en el navegador: IndexedDB para los MIDI y la SoundFont del usuario.
 * Nada sale del navegador. Solo navegador. Parte del almacén (ver almacen.js): se carga antes de él.
 */
(function (raiz) {
  'use strict';

  const BD = {
    abrir: function () {
      if (this._p) return this._p;
      this._p = new Promise(function (ok, mal) {
        if (!raiz.indexedDB) return mal(new Error('Sin IndexedDB'));
        const r = raiz.indexedDB.open('musica-infinita', 1);
        r.onupgradeneeded = function () {
          const db = r.result;
          if (!db.objectStoreNames.contains('midis')) db.createObjectStore('midis', { keyPath: 'id' });
          if (!db.objectStoreNames.contains('cosas')) db.createObjectStore('cosas');
        };
        r.onsuccess = function () { ok(r.result); };
        r.onerror = function () { mal(r.error); };
      });
      // si no abrió, la próxima vez se vuelve a intentar (no se queda el fallo guardado para siempre)
      const yo = this;
      this._p.catch(function () { yo._p = null; });
      return this._p;
    },
    op: function (almacen, modo, fn) {
      return this.abrir().then(function (db) {
        return new Promise(function (ok, mal) {
          const tx = db.transaction(almacen, modo);
          const r = fn(tx.objectStore(almacen));
          tx.oncomplete = function () { ok(r && r.result); };
          tx.onerror = function () { mal(tx.error); };
          tx.onabort = function () { mal(tx.error); };
        });
      });
    },
    todosMidis: function () { return this.op('midis', 'readonly', function (s) { return s.getAll(); }); },
    guardarMidi: function (r) { return this.op('midis', 'readwrite', function (s) { return s.put(r); }); },
    borrarMidi: function (id) { return this.op('midis', 'readwrite', function (s) { return s.delete(id); }); },
    leer: function (k) { return this.op('cosas', 'readonly', function (s) { return s.get(k); }); },
    escribir: function (k, v) { return this.op('cosas', 'readwrite', function (s) { return s.put(v, k); }); },
    borrar: function (k) { return this.op('cosas', 'readwrite', function (s) { return s.delete(k); }); },
  };

  raiz.AlmacenBd = { BD: BD };
})(window);
