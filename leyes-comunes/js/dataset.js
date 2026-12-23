// Lo que comparten privacy-laws/scripts/lib/dataset.js y copyright-laws/scripts/lib/dataset.js: nombres de archivos,
// niveles de confianza, validación de fechas y URL, avisos de fuentes, y la escritura de CSV. El código vive en dataset/.
// Solo usa módulos de Node: no depende de ningún paquete. Lo que cambia entre módulos (columnas, regiones, reglas de
// cada fila, artefactos) se queda en cada dataset.js.
export * from "./dataset/names.js";
export * from "./dataset/checks.js";
export * from "./dataset/find-law.js";
export * from "./dataset/warnings.js";
export * from "./dataset/csv.js";
export * from "./dataset/side-data.js";
export * from "./dataset/create.js";
export * from "./dataset/artifacts.js";
export * from "./dataset/writes.js";
export * from "./dataset/validate-sources.js";
export * from "./dataset/check-identity.js";
export * from "./dataset/validate-records.js";
export * from "./dataset/check-reliability.js";
export * from "./dataset/check-memberships.js";
export * from "./dataset/parse-master.js";
