// desplegar-vps.sh contra un «VPS» de mentira: ssh y sudo son scripts que corren el comando en carpetas temporales.
import { after, before, test } from "node:test";
import assert from "node:assert/strict";
import { spawnSync } from "node:child_process";
import { existsSync, mkdirSync, mkdtempSync, readdirSync, readFileSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { fileURLToPath } from "node:url";

const script = fileURLToPath(new URL("./despliegue/desplegar-vps.sh", import.meta.url));
let dir, home, destino;

const _correr = (args, vars = {}) => {
	const env = { ...process.env, HOME: home, PATH: `${join(dir, "bin")}:${process.env.PATH}`, LEYES_ENV: join(dir, "no-hay.env"), ...vars };
	return spawnSync("bash", [script, ...args], { encoding: "utf-8", env });
};
const _config = (mas = {}) => ({ VPS_HOST: "vps.example", VPS_USER: "prueba", LEYES_DESTINO: destino, ...mas });

before(() => {
	dir = mkdtempSync(join(tmpdir(), "leyes-vps-"));
	home = join(dir, "home");
	destino = join(dir, "sitio", "leyes");
	mkdirSync(home);
	mkdirSync(join(dir, "bin"));
	writeFileSync(join(dir, "bin", "ssh"), '#!/bin/bash\necho llamado >> "$HOME/ssh.log"\nexec bash -c "${@: -1}"\n', { mode: 0o755 });
	writeFileSync(join(dir, "bin", "sudo"), '#!/bin/bash\nexec "$@"\n', { mode: 0o755 });
});
after(() => rmSync(dir, { recursive: true, force: true }));

test("sin argumentos solo simula, aunque falte la configuración", () => {
	const { status, stdout } = _correr([]);
	assert.equal(status, 0);
	assert.match(stdout, /simulacro[\s\S]*<<COMPLETAR_LEYES_DESTINO>>/);
	assert.ok(!existsSync(join(home, "ssh.log")), "no llama a ssh");
});

test("--aplicar no sigue con un valor sin completar o peligroso", () => {
	for (const mal of [{ VPS_HOST: "" }, { VPS_HOST: "-oProxyCommand=x" }, { LEYES_DESTINO: "/" }, { LEYES_DESTINO: "/var/../etc" }, { LEYES_MODULOS: "otra" }]) {
		const { status, stderr } = _correr(["--aplicar"], _config(mal));
		assert.equal(status, 1, JSON.stringify(mal));
		assert.match(stderr, /falta o no es válido/);
	}
	assert.ok(!existsSync(join(home, "ssh.log")));
});

test("--aplicar publica solo la web, la API y los datos; la segunda vez respalda y no borra nada", () => {
	const primera = _correr(["--aplicar"], _config());
	assert.equal(primera.status, 0, primera.stderr);
	assert.match(primera.stdout, /nada que respaldar/);
	assert.deepEqual(readdirSync(join(destino, "privacy-laws")).sort(), ["api", "api.php", "app", "countries"]);
	assert.deepEqual(readdirSync(join(destino, "copyright-laws", "jurisdictions")), ["built"]);

	const pagina = join(destino, "privacy-laws", "app", "index.html");
	writeFileSync(pagina, "versión anterior");
	writeFileSync(join(destino, "privacy-laws", "ajeno.txt"), "no es nuestro");
	const segunda = _correr(["--aplicar"], _config());
	assert.equal(segunda.status, 0, segunda.stderr);
	assert.match(readFileSync(pagina, "utf-8"), /<!doctype html>/i);
	assert.equal(readFileSync(join(destino, "privacy-laws", "ajeno.txt"), "utf-8"), "no es nuestro");
	const [respaldo] = readdirSync(join(home, "respaldos"));
	const viejo = spawnSync("tar", ["-xzOf", join(home, "respaldos", respaldo), "privacy-laws/app/index.html"], { encoding: "utf-8" });
	assert.equal(viejo.stdout, "versión anterior");
	assert.deepEqual(readdirSync(home).filter((f) => f.endsWith(".gz")), [], "el paquete subido no queda suelto");
});

test("si el respaldo falla, no se copia nada", () => {
	const pagina = join(destino, "privacy-laws", "app", "index.html");
	writeFileSync(pagina, "versión anterior");
	rmSync(join(home, "respaldos"), { recursive: true });
	writeFileSync(join(home, "respaldos"), "estorba");
	assert.notEqual(_correr(["--aplicar"], _config()).status, 0);
	assert.equal(readFileSync(pagina, "utf-8"), "versión anterior");
});
