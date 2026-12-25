import { test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync, readdirSync } from "node:fs";
import { join } from "node:path";
import { fileURLToPath } from "node:url";
import "./navegador-falso.mjs"; // simula localStorage y window.location, que los módulos de interfaz/js/ leen al importarse

const { mensajeDeError, motivoDelFallo } = await import("../../interfaz/js/errores.js");
const { state } = await import("../../interfaz/js/nucleo.js");
const { default: ES } = await import("../../interfaz/js/i18n/es.js");
const { default: EN } = await import("../../interfaz/js/i18n/en.js");

const RAIZ_PHP = fileURLToPath(new URL("../../servidor-php/", import.meta.url));

function archivosPhp(dir) {
  return readdirSync(dir, { withFileTypes: true }).flatMap((e) =>
    e.isDirectory() ? archivosPhp(join(dir, e.name)) : e.name.endsWith(".php") ? [join(dir, e.name)] : []
  );
}

/** Los códigos de error que el backend puede mandar: Respuestas::error(<status>, '<codigo>', ...) o el ['fallo' => ['<codigo>', ...]] de un validador. */
function codigosDelBackend() {
  const codigos = new Set();
  for (const archivo of archivosPhp(RAIZ_PHP)) {
    for (const m of readFileSync(archivo, "utf8").matchAll(/(?:(?:Respuestas|self)::error\(\s*\d+\s*,\s*|'fallo' => \[)'([a-z_]+)'/g)) codigos.add(m[1]);
  }
  return codigos;
}

const claves = (diccionario) => Object.keys(diccionario).filter((k) => k.startsWith("err_")).sort();

test("mensajeDeError: con un código conocido usa la traducción del idioma de la interfaz, no el texto del servidor", () => {
  const data = { error: "usuario o contraseña incorrectos", codigo: "credenciales_invalidas" };
  state.lang = "en";
  assert.equal(mensajeDeError(data, "genérico"), EN.err_credenciales_invalidas);
  assert.notEqual(mensajeDeError(data, "genérico"), data.error);
  state.lang = "es";
  assert.equal(mensajeDeError(data, "genérico"), ES.err_credenciales_invalidas);
});

test("mensajeDeError: un código que la interfaz no traduce (o sin código) cae al texto del servidor", () => {
  state.lang = "en";
  assert.equal(mensajeDeError({ error: "texto del servidor", codigo: "codigo_nuevo" }, "genérico"), "texto del servidor");
  assert.equal(mensajeDeError({ error: "texto del servidor" }, "genérico"), "texto del servidor");
  state.lang = "es";
});

test("mensajeDeError: sin código ni texto (cuerpo vacío o no JSON) usa el mensaje genérico", () => {
  assert.equal(mensajeDeError({}, "genérico"), "genérico");
  assert.equal(mensajeDeError(undefined, "genérico"), "genérico");
});

test("todo código de error que manda el backend está traducido al español y al inglés", () => {
  const codigos = codigosDelBackend();
  assert.ok(codigos.size >= 10, `códigos encontrados en el backend: ${codigos.size}`); // que el regex no pase en vacío
  for (const codigo of codigos) {
    for (const [idioma, diccionario] of [["es", ES], ["en", EN]]) {
      assert.ok(diccionario[`err_${codigo}`], `falta err_${codigo} en ${idioma}`);
    }
  }
});

test("no quedan traducciones de errores que el backend ya no manda, y es y en tienen las mismas", () => {
  const codigos = [...codigosDelBackend()].map((c) => `err_${c}`).sort();
  assert.deepEqual(claves(ES), codigos);
  assert.deepEqual(claves(EN), codigos);
});

test("esFuncionApagada: solo los dos códigos de una función apagada, no un interruptor ilegible ni otro error", async () => {
  const { esFuncionApagada } = await import("../../interfaz/js/errores.js");
  assert.equal(esFuncionApagada({ codigo: "funcion_apagada" }), true);
  assert.equal(esFuncionApagada({ codigo: "funcion_no_disponible" }), true);
  assert.equal(esFuncionApagada({ codigo: "interruptores_ilegibles" }), false);
  assert.equal(esFuncionApagada({ codigo: "no_autenticado" }), false);
  assert.equal(esFuncionApagada(new Error("sin código")), false);
  assert.equal(esFuncionApagada(undefined), false);
});

test("motivoDelFallo: el motivo del servidor si rechazó lo mandado (4xx con código); si no, el aviso genérico", () => {
  const rechazo = Object.assign(new Error("el nombre es largo"), { status: 400, codigo: "filtro_nombre_largo" });
  assert.equal(motivoDelFallo(rechazo, "toast_error_guardar"), "el nombre es largo");
  const interno = Object.assign(new Error("error interno"), { status: 500, codigo: "error_interno" });
  assert.equal(motivoDelFallo(interno, "toast_error_guardar"), ES.toast_error_guardar);
  assert.equal(motivoDelFallo(new TypeError("Failed to fetch"), "toast_error_guardar"), ES.toast_error_guardar);
});
