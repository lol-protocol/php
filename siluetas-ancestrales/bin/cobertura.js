#!/usr/bin/env node
// Informe de cobertura del catálogo por país, ordenado por la prioridad genealógica de Listado-paises/priorizacion.csv.
//   node bin/cobertura.js                      informe de los países no excluidos
//   node bin/cobertura.js --estado rojo        solo los países sin cobertura
//   node bin/cobertura.js --todos --desde 1500 --hasta 1900 -o cobertura.md
//   node bin/cobertura.js --csv ruta/priorizacion.csv

import { readFileSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { ejecutar, leerArgumentos } from './argumentos.js';
import { leerPrioridades, informeDeCobertura, DESDE, HASTA } from '../src/cobertura.js';

const RAIZ = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const ESTADOS = ['verde', 'amarillo', 'rojo'];
const AYUDA = `Uso: node bin/cobertura.js [--csv RUTA] [--estado ${ESTADOS.join('|')}] [--todos] [--desde ${DESDE}] [--hasta ${HASTA}] [-o archivo.md]
  --csv      priorizacion.csv de Listado-paises (por defecto ../Listado-paises/priorizacion.csv)
  --todos    incluye los países excluidos de la prioridad genealógica`;

ejecutar(() => {
  const { val, num, flag, pideAyuda } = leerArgumentos(process.argv.slice(2), { booleanas: ['todos'], conValor: ['csv', 'desde', 'estado', 'hasta', 'o'] });
  if (pideAyuda) { console.log(AYUDA); return; }
  const estado = val('estado');
  if (estado !== undefined && !ESTADOS.includes(estado)) throw new Error(`Estado no válido: ${JSON.stringify(estado)}. Valores posibles: ${ESTADOS.join(', ')}.`);
  const desde = num('desde', DESDE), hasta = num('hasta', HASTA);
  for (const [n, v] of [['desde', desde], ['hasta', hasta]]) if (!Number.isInteger(v)) throw new Error(`--${n} debe ser un año entero, no ${v}.`);
  if (desde > hasta) throw new Error(`--desde (${desde}) no puede ser mayor que --hasta (${hasta}).`);
  const csv = val('csv') ?? join(RAIZ, '..', 'Listado-paises', 'priorizacion.csv');
  let texto;
  try { texto = readFileSync(csv, 'utf8'); } catch (e) { throw new Error(`No se pudo leer ${csv}. Pasa la ruta con --csv (el archivo está en Listado-paises/).`, { cause: e }); }
  const mapa = JSON.parse(readFileSync(join(RAIZ, 'datos', 'paises-regiones.json'), 'utf8')).paises;
  const informe = informeDeCobertura(leerPrioridades(texto), mapa, { todos: flag('todos'), estado, desde, hasta });
  if (val('o')) { writeFileSync(val('o'), informe); console.error(`Escrito ${val('o')}`); } else process.stdout.write(informe);
});
