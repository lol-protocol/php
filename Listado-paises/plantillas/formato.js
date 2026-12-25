// Números y textos: con cuántos decimales, qué se muestra sin dato y cómo se compara al buscar.
const nf = (d) => new Intl.NumberFormat("es-ES", { minimumFractionDigits: d, maximumFractionDigits: d });
const sinDato = (v) => v === null || v === undefined || v === "";
const fmt = (v, d = 0) => sinDato(v) ? null : nf(d).format(v);
// Con su unidad («12,3 %»), o null si no hay dato: así el tooltip omite la fila.
const conUnidad = (v, d, unidad) => sinDato(v) ? null : `${fmt(v, d)} ${unidad}`;
const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[c]);
// Población en millones, con los decimales de paises.csv (formato_millones): 0,185, 4,00 y 67,5.
const decimalesPob = (v) => (v < 1 ? 3 : v < 10 ? 2 : 1);
// Nacidos en millones: enteros, salvo en los países pequeños, que saldrían con 0 o sin banda.
const decimalesNac = (v) => (v < 10 ? 2 : 0);
// Minúsculas y sin acentos: «peru» encuentra Perú.
const plano = (s) => String(s).normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
