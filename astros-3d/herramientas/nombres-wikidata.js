#!/usr/bin/env node
'use strict';

// Vuelve a bajar de Wikidata (CC0) los nombres de los astros y reescribe datos/estatico/nombres.json. Necesita red: la
// corre una persona, no la CI. Los astros se piden por su identificador (Q…), que está en ese mismo archivo.
//
//   node herramientas/nombres-wikidata.js        (detrás de un proxy: NODE_USE_ENV_PROXY=1 node …)
//
// Después, revisa el diff y corre node herramientas/generar.js.

const fs = require('fs');
const path = require('path');
const { limpiar } = require('./nombres/limpiar.js');

const RUTA = path.join(__dirname, '..', 'datos', 'estatico', 'nombres.json');
const API = 'https://www.wikidata.org/w/api.php';
const POR_CONSULTA = 50;   // el máximo de la API
const INTENTOS = 5;

const esperar = segundos => new Promise(listo => setTimeout(listo, segundos * 1000));

async function pedir(ids, idiomas) {
  const consulta = new URLSearchParams({ action: 'wbgetentities', ids: ids.join('|'), props: 'labels', languages: idiomas.join('|'), format: 'json' });
  for (let i = 0; i < INTENTOS; i++) {
    const r = await fetch(API + '?' + consulta, { headers: { 'User-Agent': 'nombres-de-astros/1.0' } });
    if (r.ok) {
      const datos = await r.json();
      if (datos.error) throw new Error(datos.error.info);
      return datos.entities;
    }
    if (r.status !== 429) throw new Error('Wikidata respondió ' + r.status);
    await esperar(Number(r.headers.get('retry-after')) || 30);   // pide esperar: se respeta
  }
  throw new Error('Wikidata sigue pidiendo esperar: prueba más tarde');
}

async function principal() {
  const datos = JSON.parse(fs.readFileSync(RUTA, 'utf8'));
  const idiomas = Object.keys(datos.idiomas).filter(i => i !== 'es');   // el español sale de astros.json
  const pares = Object.entries(datos.wikidata);
  const entidades = {};
  for (let i = 0; i < pares.length; i += POR_CONSULTA) {
    Object.assign(entidades, await pedir(pares.slice(i, i + POR_CONSULTA).map(p => p[1]), idiomas));
  }
  for (const [id, q] of pares) {
    const nombres = {};
    for (const idioma of idiomas) {
      const etiqueta = entidades[q].labels[idioma];
      const nombre = limpiar(id, idioma, etiqueta && etiqueta.value, datos.nombres[id].en);
      if (nombre) nombres[idioma] = nombre;
    }
    datos.nombres[id] = nombres;
  }
  datos.consultado = new Date().toISOString().slice(0, 10);
  fs.writeFileSync(RUTA, JSON.stringify(datos, null, 2) + '\n');
  console.log('Escrito: datos/estatico/nombres.json (' + pares.length + ' astros)');
}

principal().catch(e => {
  console.error(e.message);
  process.exit(1);
});
