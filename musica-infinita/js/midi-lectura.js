/*
 * MIDI: lectura de un archivo completo: cabecera, pistas, notas emparejadas, tempos y compases.
 *
 * Navegador y Node. midi.js junta todas las piezas y expone la API pública.
 */
(function (raiz) {
  'use strict';

  const enNode = typeof module !== 'undefined' && module.exports;
  const { TEMPO_POR_OMISION, leerAscii, textoMeta, buscarTexto, u16, u32 } = enNode ? require('./midi-bytes.js') : raiz.MidiBytes;
  const { leerPista, crearReloj } = enNode ? require('./midi-pista.js') : raiz.MidiPista;
  const { aBytes } = enNode ? require('./utilidades.js') : raiz.Utilidades;

  /** Lee un MIDI. Lanza un Error con un mensaje claro si el archivo no es un MIDI o está dañado. */
  function leer(datos) {
    const b = aBytes(datos);
    try {
      return leerBytes(b);
    } catch (e) {
      // un archivo dañado puede hacer que el lector se salga de sus límites: se dice como lo que es
      if (e instanceof RangeError || e instanceof TypeError) throw new Error('El archivo MIDI está dañado o incompleto', { cause: e });
      throw e;
    }
  }

  /** La cabecera MThd: formato, número de pistas, división de tiempo y dónde empiezan las pistas. */
  function leerCabecera(b) {
    let pos = 0;
    // Algunos .mid vienen envueltos en RIFF (RMID): se busca el trozo MThd.
    if (leerAscii(b, 0, 4) === 'RIFF') {
      const i = buscarTexto(b, 'MThd');
      if (i < 0) throw new Error('Archivo RIFF sin datos MIDI');
      pos = i;
    }
    if (leerAscii(b, pos, 4) !== 'MThd') throw new Error('No es un archivo MIDI (falta la cabecera MThd)');
    const largoCab = u32(b, pos + 4);
    const formato = u16(b, pos + 8);
    const nPistas = u16(b, pos + 10);
    let division = u16(b, pos + 12);
    if (division & 0x8000) division = division - 0x10000; // SMPTE: negativo
    // SMPTE con 0 ticks por fotograma: no hay forma de pasar ticks a segundos (saldría Infinity y NaN)
    if (division === 0 || (division < 0 && (division & 0xff) === 0)) throw new Error('División de tiempo inválida');
    return { formato: formato, nPistas: nPistas, division: division, inicioPistas: pos + 8 + largoCab };
  }

  /** Los eventos de cada pista MTrk, tal como vienen (sin emparejar notas). */
  function leerPistas(b, inicio, nPistas) {
    let pos = inicio;
    const pistasCrudas = [];
    while (pos + 8 <= b.length && pistasCrudas.length < nPistas) {
      const id = leerAscii(b, pos, 4);
      const largo = u32(b, pos + 4);
      const ini = pos + 8;
      const fin = Math.min(b.length, ini + largo);
      if (id === 'MTrk') pistasCrudas.push(leerPista(b, ini, fin, pistasCrudas.length));
      pos = ini + largo;
    }
    if (!pistasCrudas.length) throw new Error('El MIDI no tiene pistas');
    return pistasCrudas;
  }

  /** Tempos, compases y nombres de pista (en formato 1 suelen estar en la pista 0, pero se aceptan en todas). */
  function leerMetas(pistasCrudas) {
    const tempos = [];
    const compases = [];
    const nombres = [];
    for (let p = 0; p < pistasCrudas.length; p++) {
      nombres[p] = '';
      for (const e of pistasCrudas[p]) {
        if (e.tipo !== 'meta') continue;
        if (e.meta === 0x51 && e.datos.length >= 3) {
          const uspq = (e.datos[0] << 16) | (e.datos[1] << 8) | e.datos[2];
          if (uspq > 0) tempos.push({ tick: e.tick, uspq: uspq });
        } else if (e.meta === 0x58 && e.datos.length >= 2 && e.datos[0] >= 1 && e.datos[0] <= 64 && e.datos[1] <= 6) {
          // un compás imposible (0 pulsos, o una figura de 2^192) es un archivo dañado: se ignora
          compases.push({ tick: e.tick, num: e.datos[0], den: Math.pow(2, e.datos[1]) });
        } else if (e.meta === 0x03 && !nombres[p]) {
          nombres[p] = textoMeta(e.datos).replace(/\0/g, '').trim();
        }
      }
    }
    tempos.sort(function (a, c) { return a.tick - c.tick; });
    compases.sort(function (a, c) { return a.tick - c.tick; });
    return { tempos: tempos, compases: compases, nombres: nombres };
  }

  /** Una nota ya emparejada, con su inicio y su duración en ticks, en segundos y en pulsos. */
  function crearNota(on, tickFin, canal, nota, pista, aSegundos, ppq) {
    const durTicks = Math.max(1, tickFin - on.tick);
    const ini = aSegundos(on.tick);
    return {
      nota: nota,
      vel: on.vel,
      canal: canal,
      programa: on.programa,
      pista: pista,
      inicioTick: on.tick,
      durTicks: durTicks,
      inicio: ini,
      dur: aSegundos(on.tick + durTicks) - ini,
      inicioPulso: on.tick / ppq,
      durPulsos: durTicks / ppq,
    };
  }

  /** Notas: se empareja cada encendido con su apagado (FIFO por canal y nota). También da los cambios de programa y el último tick. */
  function emparejarNotas(pistasCrudas, aSegundos, ppq) {
    const notas = [];
    let ultimoTick = 0;
    const programas = []; // [{tick, canal, programa, pista}]
    for (let p = 0; p < pistasCrudas.length; p++) {
      const abiertas = new Map();
      const programaCanal = new Array(16).fill(0);
      const eventosPista = pistasCrudas[p];
      const finDePista = eventosPista.length ? eventosPista[eventosPista.length - 1].tick : 0;
      for (const e of pistasCrudas[p]) {
        if (e.tick > ultimoTick) ultimoTick = e.tick;
        if (e.tipo === 0xc0) {
          programaCanal[e.canal] = e.d1;
          programas.push({ tick: e.tick, canal: e.canal, programa: e.d1, pista: p });
          continue;
        }
        const esOn = e.tipo === 0x90 && e.d2 > 0;
        const esOff = e.tipo === 0x80 || (e.tipo === 0x90 && e.d2 === 0);
        if (!esOn && !esOff) continue;
        const clave = e.canal * 128 + e.d1;
        if (esOn) {
          if (!abiertas.has(clave)) abiertas.set(clave, []);
          abiertas.get(clave).push({ tick: e.tick, vel: e.d2, programa: programaCanal[e.canal] });
        } else {
          const cola = abiertas.get(clave);
          if (cola && cola.length) {
            const on = cola.shift();
            notas.push(crearNota(on, e.tick, e.canal, e.d1, p, aSegundos, ppq));
          }
        }
      }
      // Notas que nunca se apagaron: se cierran al final de la pista.
      abiertas.forEach(function (cola, clave) {
        for (const on of cola) {
          const fin = Math.max(on.tick + 1, finDePista);
          notas.push(crearNota(on, fin, clave >> 7, clave & 127, p, aSegundos, ppq));
        }
      });
    }
    notas.sort(function (a, c) { return a.inicioTick - c.inicioTick || a.nota - c.nota; });
    return { notas: notas, programas: programas, ultimoTick: ultimoTick };
  }

  function leerBytes(b) {
    const cab = leerCabecera(b);
    const pistasCrudas = leerPistas(b, cab.inicioPistas, cab.nPistas);
    const { tempos, compases, nombres } = leerMetas(pistasCrudas);
    const aSegundos = crearReloj(tempos, cab.division);
    const ppq = cab.division > 0 ? cab.division : 480;
    const { notas, programas, ultimoTick } = emparejarNotas(pistasCrudas, aSegundos, ppq);

    return {
      formato: cab.formato,
      division: cab.division,
      ppq: ppq,
      pistas: nombres.map(function (n, i) { return { nombre: n, eventos: pistasCrudas[i].length }; }),
      tempos: tempos.length ? tempos : [{ tick: 0, uspq: TEMPO_POR_OMISION }],
      compases: compases.length ? compases : [{ tick: 0, num: 4, den: 4 }],
      programas: programas,
      notas: notas,
      duracion: aSegundos(ultimoTick),
      aSegundos: aSegundos,
    };
  }

  const API = {
    leer: leer,
  };

  if (enNode) {
    module.exports = API;
  } else {
    raiz.MidiLectura = API;
  }
})(typeof globalThis !== 'undefined' ? globalThis : this);
