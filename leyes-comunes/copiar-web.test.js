// Pruebas de copiar-web.js: la fuente única de la web y la API, y sus copias en los dos módulos.
import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import { mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { dirname, join } from "node:path";
import test from "node:test";
import { fileURLToPath } from "node:url";
import { copiar, desactualizadas } from "./copiar-web.js";
import { COPIAS } from "./comprobar-copias.js";

/** Una raíz de mentira con los archivos dados: { ruta: texto }. */
function conRaiz(archivos, probar) {
  const raiz = mkdtempSync(join(tmpdir(), "web-"));
  try {
    for (const [ruta, texto] of Object.entries(archivos)) {
      mkdirSync(dirname(join(raiz, ruta)), { recursive: true });
      writeFileSync(join(raiz, ruta), texto);
    }
    probar(raiz);
  } finally {
    rmSync(raiz, { recursive: true });
  }
}
const copias = (raiz) => desactualizadas(raiz).map(({ copia }) => copia);

test("nombra la copia que cambió y la que falta, y al copiar quedan al día", () => {
  conRaiz(
    { "leyes-comunes/web/app/lib/a.js": "a", "leyes-comunes/web/api/b.php": "b", "privacy-laws/app/lib/a.js": "a // editada", "copyright-laws/app/lib/a.js": "a", "privacy-laws/api/b.php": "b" },
    (raiz) => {
      assert.deepEqual(copias(raiz), ["copyright-laws/api/b.php", "privacy-laws/app/lib/a.js"]);
      assert.equal(copiar(raiz).length, 2);
      assert.deepEqual(copias(raiz), []);
      assert.equal(readFileSync(join(raiz, "privacy-laws/app/lib/a.js"), "utf-8"), "a");
    }
  );
});

test("lo que un módulo tiene de más no se toca", () => {
  conRaiz({ "leyes-comunes/web/app/a.js": "a", "privacy-laws/app/a.js": "a", "copyright-laws/app/a.js": "a", "privacy-laws/app/propio.js": "x" }, (raiz) => {
    assert.deepEqual(copiar(raiz), []);
    assert.equal(readFileSync(join(raiz, "privacy-laws/app/propio.js"), "utf-8"), "x");
  });
});

test("una opción mal escrita no escribe nada", () => {
  const { status, stderr } = spawnSync(process.execPath, [fileURLToPath(new URL("copiar-web.js", import.meta.url)), "--comprovar"], { encoding: "utf-8" });
  assert.equal(status, 2);
  assert.match(stderr, /Uso:/);
});

test("las copias del repositorio están al día, y ninguna se vigila además en comprobar-copias.js", () => {
  assert.deepEqual(desactualizadas(), []);
  assert.deepEqual(COPIAS.filter((ruta) => /^(app|api)\//.test(ruta)), []);
});
