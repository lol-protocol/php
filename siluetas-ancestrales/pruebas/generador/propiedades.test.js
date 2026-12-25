// Pruebas de propiedades: en vez de casos escogidos, se barren muchas combinaciones de opciones con un generador
// determinista (sin dependencias) y se exigen invariantes que valen siempre.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { generarPersona, generarSVG, generarFamilia, ETNIAS, ATUENDOS } from '../../src/index.js';
import { comprobarXml } from '../ayuda.js';

// LCG pequeño y fijo: la misma secuencia en cada corrida, así un fallo se puede repetir.
const crear = (semilla) => { let s = semilla >>> 0; return () => ((s = (Math.imul(s, 1664525) + 1013904223) >>> 0) / 2 ** 32); };
const elegir = (az, lista) => lista[Math.floor(az() * lista.length)];

function opcionesAlAzar(az) {
  const o = { semilla: Math.floor(az() * 1e6), sexo: elegir(az, ['f', 'm']), edad: 2 + Math.floor(az() * 98) };
  if (az() < 0.6) o.etnia = elegir(az, ETNIAS).id;
  if (az() < 0.5) o.anio = Math.floor(az() * 3000) - 1000;
  if (az() < 0.3) o.atuendo = elegir(az, ATUENDOS.filter((a) => a.sexo === o.sexo)).id;
  o.saludo = elegir(az, ['derecha', 'izquierda', 'ambas', 'ninguno']);
  o.vista = elegir(az, ['frente', 'espalda']);
  o.detalle = elegir(az, ['minimo', 'medio', 'alto']);
  o.pose = elegir(az, ['casual', 'firme', 'infantil', 'mayor', 'segun-edad']);
  o.corpulencia = elegir(az, ['delgada', 'media', 'robusta', 'corpulenta']);
  if (az() < 0.3) o.rasgos = true;
  return o;
}

test('300 combinaciones al azar: el SVG es XML válido, sin NaN y la misma semilla da lo mismo', () => {
  const az = crear(2024);
  for (let i = 0; i < 300; i++) {
    const o = opcionesAlAzar(az);
    const svg = generarSVG(o);
    const donde = JSON.stringify(o);
    assert.ok(!/NaN|undefined|Infinity/.test(svg), donde);
    comprobarXml(svg);
    assert.equal(generarSVG(o), svg, `no es determinista: ${donde}`);
  }
});

test('300 combinaciones al azar: la persona respeta sexo y edad pedidos y trae paleta, descripción y confianza', () => {
  const az = crear(77);
  for (let i = 0; i < 300; i++) {
    const o = opcionesAlAzar(az);
    const p = generarPersona(o);
    const donde = JSON.stringify(o);
    assert.equal(p.sexo, o.sexo, donde);
    assert.equal(p.edad, o.edad, donde);
    assert.ok(p.descripcion.length > 0, donde);
    assert.match(p.paleta.A, /^#[0-9a-f]{6}$/i, donde);
    assert.ok(['alta', 'media', 'baja'].includes(p.confianza), donde);
    if (o.atuendo) assert.equal(p.atuendo, o.atuendo, donde);
  }
});

test('50 familias al azar: una figura por persona, 2^g - 1 personas y sin NaN', () => {
  const az = crear(5);
  for (let i = 0; i < 50; i++) {
    const g = 1 + Math.floor(az() * 4);
    const f = generarFamilia({ semilla: Math.floor(az() * 1e6), generaciones: g, anio: 1800 + Math.floor(az() * 200), etnia: elegir(az, ETNIAS).id });
    assert.equal(f.personas.length, 2 ** g - 1, `generaciones ${g}`);
    assert.ok(!/NaN|undefined|Infinity/.test(f.svg));
  }
});
