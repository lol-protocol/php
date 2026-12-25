import { state, PER_PAGE } from "./nucleo.js";
import { fetchJson } from "./sesion.js";
import { populateScopeSelect, populateTypeSelect, renderUserOptions } from "./selectores.js";
import { mostrarAviso } from "./tarjeta-usuario.js";
import { leerFiltros } from "./controles-filtro.js";
import { renderRespuestaTimeline } from "./respuesta-timeline.js";
import { renderAlerts } from "./alertas.js";
import { renderKpis } from "./kpis.js";
import { esFuncionApagada } from "./errores.js";

let ultimaPeticionTimeline = 0;

async function loadTimeline() {
  if (!state.selectedUserId) return;

  const { scope, ageMin, ageMax, gender, type } = leerFiltros();

  const query = new URLSearchParams({
    user_id: state.selectedUserId, scope, age_min: ageMin || 0, age_max: ageMax || 150, gender, type,
    page: state.page, per_page: PER_PAGE,
  });
  const peticionId = ++ultimaPeticionTimeline;

  try {
    const data = await fetchJson(`/api/timeline?${query.toString()}`);
    if (peticionId !== ultimaPeticionTimeline) return; // una respuesta más nueva ya ganó
    state.lastTimeline = data;
    renderRespuestaTimeline(data, goToPage);
  } catch (err) {
    if (peticionId !== ultimaPeticionTimeline) return;
    mostrarAviso(`⚠ ${err.message}`);
  }
}

export function goToPage(page) {
  state.page = page;
  return loadTimeline();
}

// Cualquier cambio de filtro (usuario, universo, edad, género, tipo) vuelve a la página 1.
export function loadTimelineFromStart() {
  state.page = 1;
  return loadTimeline();
}

/** Selecciona un usuario desde afuera del selector (p. ej. un clic en el panel de alertas). */
export function selectUser(userId) {
  state.selectedUserId = userId;
  const buscador = document.getElementById("user-search");
  const select = document.getElementById("user-select");
  // Con algo escrito en el buscador, el usuario puede no estar entre las opciones y el selector quedaba en blanco.
  if (![...select.options].some((o) => o.value === userId) && state.users.some((u) => u.id === userId)) {
    buscador.value = "";
    renderUserOptions("", () => {});
  }
  select.value = userId;
  return loadTimelineFromStart();
}

/** Una sección que el servidor tiene apagada (interruptores) no es un error de carga: llega null y se omite. */
function sinFuncionApagada(peticion) {
  return peticion.catch((err) => {
    if (esFuncionApagada(err)) return null;
    throw err;
  });
}

/** Las alertas y los KPIs: van juntos porque "usuarios con alertas" (un KPI) sale de la configuración de alertas. */
function pedirResumen() {
  return Promise.all([sinFuncionApagada(fetchJson("/api/alerts")), sinFuncionApagada(fetchJson("/api/kpis"))]);
}

function mostrarResumen([alerts, kpis]) {
  state.lastAlerts = alerts;
  state.lastKpis = kpis;
  renderAlerts(alerts, selectUser);
  if (kpis !== null) renderKpis(kpis);
}

export async function recargarResumen() {
  mostrarResumen(await pedirResumen());
}

export async function loadAppData() {
  try {
    const [groups, actionTypes, users, resumen] = await Promise.all([
      fetchJson("/api/groups"), fetchJson("/api/action-types"), fetchJson("/api/users?per_page=100"),
      pedirResumen(),
    ]);
    state.groups = groups;
    state.actionTypes = actionTypes;
    state.users = users.items;

    populateScopeSelect();
    populateTypeSelect();
    renderUserOptions("", () => {}); // el bloque de abajo ya dispara la carga inicial; duplicaba el pedido
    mostrarResumen(resumen);

    if (state.users.length > 0) {
      state.selectedUserId = document.getElementById("user-select").value || state.users[0].id;
      await loadTimelineFromStart();
    }
  } catch (err) {
    mostrarAviso(`⚠ ${err.message}`);
  }
}
