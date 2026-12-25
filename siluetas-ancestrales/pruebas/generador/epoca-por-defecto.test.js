// La época por defecto de las etnias cuyas regiones mezclan épocas: niños, adultos y mayores se visten de los mismos años.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { ATUENDOS, ETNIAS, buscarAtuendos, generarPersona } from '../../src/index.js';

const POR_ID = Object.fromEntries(ATUENDOS.map((a) => [a.id, a]));
const CON_EPOCA = ETNIAS.filter((e) => e.epoca);
const coinciden = ([a, b], [c, d]) => a <= d && b >= c;

test('las etnias con época visten a todas las edades de esa época, sin avisos de búsqueda, y lo dicen', () => {
  assert.equal(CON_EPOCA.length, 8);
  for (const e of CON_EPOCA) {
    assert.ok(e.epoca[0] < e.epoca[1], e.id);
    for (const sexo of ['f', 'm']) for (const edad of [7, 35, 75]) for (let semilla = 1; semilla <= 12; semilla++) {
      const p = generarPersona({ semilla, etnia: e.id, sexo, edad });
      const donde = `${e.id}/${sexo}/${edad}/${semilla}: ${p.atuendo}`;
      assert.ok(coinciden(POR_ID[p.atuendo].epoca, e.epoca), donde);
      assert.ok(!p.avisos.some((t) => /No hay atuendo/.test(t)), `${donde} ${p.avisos}`);
      assert.ok(p.estimaciones.some((t) => t.startsWith('Época: ')), donde);
    }
  }
});

test('ningún otro pueblo sin época mezcla trajes de niño o de mayor que no coincidan en el tiempo', () => {
  const ajenos = (id) => ETNIAS.filter((e) => e.id !== id).flatMap((e) => e.prefijos ?? []);
  for (const e of ETNIAS.filter((x) => !x.epoca)) for (const sexo of ['f', 'm']) for (const edad of [7, 75]) {
    const lista = buscarAtuendos({ regiones: e.regiones, prefijos: e.prefijos, excluirPrefijos: e.prefijos ? null : ajenos(e.id), sexo, edad }).filter((a) => a.edades);
    for (const a of lista) for (const b of lista) assert.ok(coinciden(a.epoca, b.epoca), `${e.id}: ${a.id} y ${b.id} no coinciden: necesita una epoca`);
  }
});

test('el año, la región y el atuendo pedidos mandan sobre la época por defecto', () => {
  const sinEpoca = (p) => assert.ok(!p.estimaciones.some((t) => t.startsWith('Época: ')));
  const medieval = generarPersona({ semilla: 1, etnia: 'espanol', anio: 1200, edad: 7, sexo: 'm' });
  assert.equal(medieval.atuendo, 'europa-medieval-nino'); sinEpoca(medieval);
  const colonial = generarPersona({ semilla: 1, etnia: 'espanol', region: 'hispanoamerica-colonial', edad: 7, sexo: 'm' });
  assert.equal(colonial.atuendo, 'colonial-nino'); sinEpoca(colonial);
  const pedido = generarPersona({ semilla: 1, etnia: 'espanol', atuendo: 'roma-senador' });
  assert.equal(pedido.atuendo, 'roma-senador'); sinEpoca(pedido);
});

test('la mujer celta, la askenazí y los bereberes adultos tienen traje de su pueblo', () => {
  for (const [etnia, sexo, atuendo] of [['celta', 'f', 'celta-mujer'], ['judio-askenazi', 'f', 'judia-askenazi-mujer'], ['bereber', 'f', 'maghreb-mujer'], ['bereber', 'm', 'maghreb-hombre']]) {
    for (let semilla = 1; semilla <= 10; semilla++) {
      const p = generarPersona({ semilla, etnia, sexo, edad: 35 });
      assert.equal(p.atuendo, atuendo);
      assert.ok(!p.avisos.some((t) => /No hay atuendo/.test(t)), p.avisos.join('|'));
    }
  }
  assert.match(generarPersona({ etnia: 'bereber', sexo: 'f', edad: 7 }).atuendo, /^africa-norte-/);
});
