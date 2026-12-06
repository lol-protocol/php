// Tests that run the importer's PHP without a database.
import { test } from "node:test";
import assert from "node:assert/strict";
import { join } from "node:path";
import { spawnSync } from "node:child_process";
import { hayPhp } from "./context.js";

export function defineCliTests({ root }) {
  test("borrar la base exige --yes, y se niega antes de conectarse", { skip: !hayPhp }, () => {
    for (const accion of ["--all", "--create-schema"]) {
      const r = spawnSync("php", ["import_database.php", accion], {
        cwd: root,
        encoding: "utf-8",
        env: { ...process.env, DB_HOST: "256.256.256.256", DB_PORT: "1" }, // si intentara conectarse, fallaría con otro mensaje
      });
      assert.equal(r.status, 2, `${accion} sin --yes debía salir con 2: ${r.stdout}`);
      assert.match(r.stdout, /--yes/);
      assert.doesNotMatch(r.stdout, /connection failed/i);
    }
  });

  test("parseFecha: AAAA-MM-DD pasa, vacío y N/A son NULL, lo demás es un error", { skip: !hayPhp }, () => {
    const probar = (valor) =>
      spawnSync(
        "php",
        ["-r", `require 'leyes-comunes/importador-core.php'; try { var_export(ImportadorLeyes::parseFecha(${JSON.stringify(valor)})); } catch (InvalidArgumentException $e) { echo 'ERROR'; }`],
        { cwd: join(root, ".."), encoding: "utf-8" }
      ).stdout;
    assert.equal(probar("2018-05-25"), "'2018-05-25'");
    assert.equal(probar(""), "NULL");
    assert.equal(probar("N/A"), "NULL");
    for (const mala of ["2018-02-30", "25/05/2018", "2018", "mañana", "2018-5-25"]) {
      assert.equal(probar(mala), "ERROR", `«${mala}» debía ser un error`);
    }
  });

  // «$valor» pegado a la comilla tipográfica era la variable `$valor»` (que no existe): el mensaje salía sin el valor y con un aviso.
  test("parseFecha: el mensaje de error nombra la fecha mala, sin avisos de PHP", { skip: !hayPhp }, () => {
    const r = spawnSync(
      "php",
      ["-d", "display_errors=1", "-r", "require 'leyes-comunes/importador-core.php'; try { ImportadorLeyes::parseFecha('2018-02-30'); } catch (InvalidArgumentException $e) { echo $e->getMessage(); }"],
      { cwd: join(root, ".."), encoding: "utf-8" }
    );
    assert.equal(r.stdout, "fecha no válida «2018-02-30» (se espera AAAA-MM-DD)");
    assert.equal(r.stderr, "");
  });
}
