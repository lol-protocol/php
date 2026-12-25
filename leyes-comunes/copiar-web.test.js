// Pruebas de copiar-web.js: la fuente única de la web y la API, y sus copias en los dos módulos.
import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import { mkdirSync, mkdtempSync, readFileSync, readdirSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { dirname, join, sep } from "node:path";
import test from "node:test";
import { fileURLToPath } from "node:url";
import { copiar, desactualizadas } from "./copiar-web.js";
import { COPIAS } from "./comprobar-copias.js";

/** Una raíz de mentira con los archivos dados: { ruta: texto }. */
async function conRaiz(archivos, probar) {
  const raiz = mkdtempSync(join(tmpdir(), "web-"));
  try {
    for (const [ruta, texto] of Object.entries(archivos)) {
      mkdirSync(dirname(join(raiz, ruta)), { recursive: true });
      writeFileSync(join(raiz, ruta), texto);
    }
    await probar(raiz);
  } finally {
    rmSync(raiz, { recursive: true });
  }
}
const copias = async (raiz) => (await desactualizadas(raiz)).map(({ copia }) => copia);

test("nombra la copia que cambió y la que falta, y al copiar quedan al día", async () => {
  await conRaiz(
    { "leyes-comunes/web/app/lib/a.js": "a", "leyes-comunes/web/api/b.php": "b", "privacy-laws/app/lib/a.js": "a // editada", "copyright-laws/app/lib/a.js": "a", "privacy-laws/api/b.php": "b" },
    async (raiz) => {
      assert.deepEqual(await copias(raiz), ["copyright-laws/api/b.php", "privacy-laws/app/lib/a.js"]);
      assert.equal((await copiar(raiz)).length, 2);
      assert.deepEqual(await copias(raiz), []);
      assert.equal(readFileSync(join(raiz, "privacy-laws/app/lib/a.js"), "utf-8"), "a");
    }
  );
});

test("lo que un módulo tiene de más no se toca", async () => {
  await conRaiz({ "leyes-comunes/web/app/a.js": "a", "privacy-laws/app/a.js": "a", "copyright-laws/app/a.js": "a", "privacy-laws/app/propio.js": "x" }, async (raiz) => {
    assert.deepEqual(await copiar(raiz), []);
    assert.equal(readFileSync(join(raiz, "privacy-laws/app/propio.js"), "utf-8"), "x");
  });
});

test("la página sale de la plantilla, con lo propio del módulo y los textos ya copiados de su catálogo", async () => {
  await conRaiz(
    {
      "leyes-comunes/web/app/translations/eng/index.js": 'export default { "page.title": "Laws & <more>", "table.effective": "In force", "table.enacted": "", "table.authority": "", "table.penalties": "", "table.term": "Term", "table.author": "", "table.moral": "", "table.treaties": "" };',
      "leyes-comunes/plantillas/index.html": '<title data-i18n="page.title"></title>{{columnas}}<script src="{{modulo}}.js"></script>',
      "privacy-laws/package.json": '{ "type": "module" }',
      "copyright-laws/package.json": '{ "type": "module" }',
    },
    async (raiz) => {
      assert.equal((await copiar(raiz)).length, 4);
      assert.deepEqual(await copias(raiz), []);
      const html = readFileSync(join(raiz, "copyright-laws/app/index.html"), "utf-8");
      assert.match(html, /^<title data-i18n="page.title">Laws &amp; &lt;more><\/title><th scope="col" data-i18n="table.term">Term<\/th>/);
      assert.match(html, /<script src="copyright-laws.js">/);
      writeFileSync(join(raiz, "leyes-comunes/plantillas/index.html"), '<p data-i18n="page.falta"></p>');
      await assert.rejects(desactualizadas(raiz), /«page.falta» no existe para/);
    }
  );
});

test("una opción mal escrita no escribe nada", () => {
  const { status, stderr } = spawnSync(process.execPath, [fileURLToPath(new URL("copiar-web.js", import.meta.url)), "--comprovar"], { encoding: "utf-8" });
  assert.equal(status, 2);
  assert.match(stderr, /Uso:/);
});

test("las copias del repositorio están al día, y ninguna se vigila además en comprobar-copias.js", async () => {
  assert.deepEqual(await desactualizadas(), []);
  assert.deepEqual(COPIAS.filter((ruta) => /^(app|api)\//.test(ruta)), []);
});

test("la plantilla enlaza cada hoja de estilos de web/, y solo esas", () => {
  const estilos = fileURLToPath(new URL("web/app/styles", import.meta.url));
  const archivos = readdirSync(estilos, { recursive: true }).filter((ruta) => ruta.endsWith(".css")).map((ruta) => ruta.split(sep).join("/"));
  const plantilla = readFileSync(new URL("plantillas/index.html", import.meta.url), "utf-8");
  assert.deepEqual([...plantilla.matchAll(/href="styles\/([^"]+)"/g)].map(([, ruta]) => ruta).sort(), archivos.sort());
});
