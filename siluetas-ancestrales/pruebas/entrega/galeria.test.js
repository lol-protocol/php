// La lógica de galeria.html que no necesita navegador: se carga `galeria/base.js` con una ventana de mentira.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const ventana = {};
vm.runInNewContext(readFileSync(new URL('../../galeria/base.js', import.meta.url), 'utf8'), { window: ventana, document: {} });

test('las variantes de una variante siguen siendo distintas, por muchas veces que se encadenen', () => {
  const { semillaDeVariante } = ventana.Galeria;
  let semilla = 90001;
  for (let vuelta = 0; vuelta < 30; vuelta++) {
    const variantes = Array.from({ length: 12 }, (_, i) => semillaDeVariante(semilla, i + 1));
    assert.equal(new Set(variantes).size, 12, `vuelta ${vuelta}`);
    for (const v of variantes) assert.ok(Number.isSafeInteger(v), String(v));
    semilla = variantes[2];
  }
});
