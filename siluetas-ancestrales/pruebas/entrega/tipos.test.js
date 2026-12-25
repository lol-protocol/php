// Los tipos de src/index.d.ts se escriben a mano: esta prueba evita que se queden atrás del código.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { join, dirname } from 'node:path';
import * as paquete from '../../src/index.js';

const RAIZ = join(dirname(fileURLToPath(import.meta.url)), '..', '..');
const tipos = readFileSync(join(RAIZ, 'src', 'index.d.ts'), 'utf8');
const declarados = new Map([...tipos.matchAll(/^export (const|function) (\w+)/gm)].map((m) => [m[2], m[1]]));

test('cada nombre exportado por src/index.js está declarado en index.d.ts, con su clase', () => {
  for (const [nombre, valor] of Object.entries(paquete)) {
    assert.ok(declarados.has(nombre), `falta declarar ${nombre} en src/index.d.ts`);
    assert.equal(declarados.get(nombre), typeof valor === 'function' ? 'function' : 'const', nombre);
  }
});

test('index.d.ts no declara nombres que el paquete ya no exporta', () => {
  for (const nombre of declarados.keys()) assert.ok(nombre in paquete, `${nombre} está en index.d.ts pero no en el paquete`);
});

test('package.json apunta a los tipos', () => {
  assert.equal(JSON.parse(readFileSync(join(RAIZ, 'package.json'), 'utf8')).types, 'src/index.d.ts');
});

test('las claves de una persona generada están todas en la interfaz Persona', () => {
  const interfaz = tipos.match(/export interface Persona \{([\s\S]*?)\n\}/)[1];
  const claves = new Set([...interfaz.matchAll(/^\s+(\w+)\??:/gm)].map((m) => m[1]));
  for (const k of Object.keys(paquete.generarPersona({ semilla: 3, etnia: 'maya' }))) assert.ok(claves.has(k), `Persona no declara «${k}»`);
});
