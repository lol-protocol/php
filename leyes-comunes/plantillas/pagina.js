// El app/index.html de cada módulo: la plantilla index.html con lo propio del módulo. Los textos no se escriben en ella:
// cada elemento con data-i18n sale con el texto de esa clave en el catálogo inglés del módulo.
import { readFileSync } from "node:fs";
import { join } from "node:path";
import { pathToFileURL } from "node:url";

/** `columnas`: las propias de la tabla de leyes; `opcional` es la que se esconde en pantallas chicas. */
const PROPIO = {
  "privacy-laws": { icono: "🔐", columnas: [{ clave: "enacted", opcional: true }, { clave: "effective" }, { clave: "authority" }, { clave: "penalties", opcional: true }] },
  "copyright-laws": { icono: "⚖️", columnas: [{ clave: "term" }, { clave: "author", opcional: true }, { clave: "moral", opcional: true }, { clave: "treaties" }] },
};

const enHtml = (texto) => texto.replace(/&/g, "&amp;").replace(/</g, "&lt;");

export async function pagina(raiz, modulo) {
  const { icono, columnas } = PROPIO[modulo];
  const { default: textos } = await import(pathToFileURL(join(raiz, modulo, "app/translations/eng/index.js")));
  const valores = {
    modulo,
    icono,
    iconoUrl: encodeURIComponent(icono),
    columnas: columnas.map(({ clave, opcional }) => `<th scope="col"${opcional ? ' class="col-optional"' : ""} data-i18n="table.${clave}"></th>`).join("\n                "),
  };
  const valor = (de, clave) => {
    if (!(clave in de)) throw new Error(`plantillas/index.html: «${clave}» no existe para ${modulo}`);
    return de[clave];
  };
  return readFileSync(join(raiz, "leyes-comunes/plantillas/index.html"), "utf-8")
    .replace(/\{\{(\w+)\}\}/g, (_, clave) => valor(valores, clave))
    .replace(/(data-i18n="([\w.]+)"[^>]*>)(?=<\/)/g, (_, inicio, clave) => inicio + enHtml(valor(textos, clave)));
}
