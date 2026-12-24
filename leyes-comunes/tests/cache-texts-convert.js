import { test } from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { join } from "node:path";

/** ctx: what is each module's own (fixtures, php, skip). */
export function defineCacheTextsConvert({ fixtures, php, skip }) {
  test("--convert keeps the essential text as Markdown and drops the page furniture", { skip }, () => {
    const html = readFileSync(join(fixtures, "law-page.html"), "utf-8");
    const { stdout, status } = php(["--convert"], { input: html });
    assert.equal(status, 0);
    assert.equal(
      stdout,
      [
        "# Ley Orgánica 3/2018, de 5 de diciembre",
        "",
        "Protección de datos personales y garantía de los derechos digitales. Aplica a todas las entidades & organismos.",
        "",
        "## Artículo 1 — Objeto",
        "",
        "- Adaptar el ordenamiento al RGPD",
        "- Garantizar derechos digitales",
        "  - Neutralidad de Internet",
        "  - Acceso universal",
        "",
        "1. Primero",
        "2. Segundo",
        "",
        "| Infracción | Sanción |",
        "| --- | --- |",
        "| Muy grave | Hasta 20 M€ \\| o 4 % |",
        "",
        "> La dignidad de la persona es inviolable.",
        "",
        "```",
        'art_1 = "Objeto"',
        "  indent kept",
        "```",
        "",
        "Texto con script incrustado y sin icono.",
        "",
      ].join("\n")
    );
    for (const noise of ["Menú", "cookies", "Contenido oculto", "Otro oculto", "Publicidad", "Aviso legal", "track", "alert(", "<"]) {
      assert.ok(!stdout.includes(noise), `"${noise}" should not survive`);
    }
  });

  test("--convert decodes the declared charset and survives broken markup", { skip }, () => {
    const latin1 = Buffer.concat([
      Buffer.from('<html><head><meta charset="iso-8859-1"></head><body><main><p>'),
      Buffer.from("Protección de datos: niño, año", "latin1"),
      Buffer.from("</p></main></body></html>"),
    ]);
    assert.match(php(["--convert"], { input: latin1 }).stdout, /Protección de datos: niño, año/);

    // Charsets mbstring lacks (Arabic, Thai) and the ones browsers read as a larger set (curly quotes in "iso-8859-1").
    const page = (charset, hex) => Buffer.concat([Buffer.from(`<html><head><meta charset="${charset}"></head><body><main><p>`), Buffer.from(hex, "hex"), Buffer.from("</p></main></body></html>")]);
    for (const [charset, hex, text] of [
      ["windows-1256", "c7e1dec7e4e6e4", "القانون"],
      ["windows-1250", "70f8656470697379", "předpisy"],
      ["tis-620", "a1aecbc1d2c2", "กฎหมาย"],
      ["ks_c_5601-1987", "b9fd", "법"],
      ["iso-8859-1", "936c657994", "“ley”"],
    ]) assert.equal(php(["--convert"], { input: page(charset, hex) }).stdout.trim(), text, charset);

    const broken = php(["--convert"], { input: "<div><p>Unclosed <b>bold<p>second <ul><li>one<li>two</div>" });
    assert.equal(broken.status, 0);
    assert.match(broken.stdout, /Unclosed bold/);
    assert.match(broken.stdout, /- one\n- two/);
  });

  test("usage errors exit with status 2", { skip }, () => {
    assert.equal(php(["--only=usa"]).status, 2);
    assert.equal(php(["--nope"]).status, 2);
    assert.equal(php(["--help"]).status, 0);
  });

  test("--convert keeps cells, nested tables, inline blocks and form-wrapped pages readable", { skip }, () => {
    const convert = (html) => php(["--convert"], { input: html }).stdout.trim();

    assert.equal(
      convert("<main><table><tr><td><p>Serious breach.</p><p>Repeated offence.</p></td><td><ul><li>Up to 20M</li><li>or 4 percent</li></ul></td></tr></table></main>"),
      "| Serious breach. Repeated offence. | Up to 20M or 4 percent |"
    );
    // a nested table belongs to its cell: its rows are not emitted a second time
    assert.equal(
      convert("<main><table><tr><td><table><tr><td>Inner A</td><td>Inner B</td></tr></table></td><td>Outer</td></tr></table></main>"),
      "| Inner A Inner B | Outer |"
    );
    assert.equal(convert("<main><p>Intro</p><a><div>Block A</div><div>Block B</div></a></main>"), "Intro\n\nBlock A Block B");
    // ASP.NET-style pages wrap everything in one <form>; small search/login forms are still dropped
    assert.equal(convert("<html><body><form><main><h1>Law</h1><p>Body of the law.</p></main></form></body></html>"), "# Law\n\nBody of the law.");
    assert.equal(convert('<html><body><main><p>Law text.</p></main><form><label>Search</label><input></form></body></html>'), "Law text.");
  });
}
