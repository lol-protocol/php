// Shared state of the page (the `app` object, the hooks each module registers) and tiny DOM helpers.
import { t } from "../../translations/i18n.js";
import { CONFIG } from "../domain.js";
import { emptyState } from "../filters.js";
import { escapeHtml } from "../util.js";

export const $ = (id) => document.getElementById(id);

export const esc = escapeHtml;

export const app = {
  onlyDiff: false,
  data: null,
  translations: {},
  state: emptyState(CONFIG),
  results: [],
  chips: [],
  options: {},
  selected: new Set(),
  chartAsTable: false,
  urlHasLang: new URLSearchParams(location.search).has("lang"),
};

export const regionLabel = (region) => t(`region.${region}`);

export const scrollBehavior = () =>
  matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth";

// Laws can be enacted with an effective date still ahead (ISO dates compare as strings).
export const TODAY = new Date().toISOString().slice(0, 10);

// Lo que cada módulo registra para que las piezas comunes de arriba lo llamen: la etiqueta de cada filtro activo,
// el HTML de una fila de la tabla y los criterios de la comparación que son listas de tratados o marcos.
export const hooks = { chipLabel: null, rowHtml: null, listCriteria: null };
