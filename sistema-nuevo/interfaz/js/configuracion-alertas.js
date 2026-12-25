import { fetchJson, postJson } from "./sesion.js";
import { intentar } from "./nucleo.js";
import { mostrarError } from "./notificaciones.js";
import { t } from "./idioma.js";
import { TIPOS_DE_ALERTA } from "./alertas.js";
import { motivoDelFallo } from "./errores.js";

let ultimaPeticionConfig = 0;

const casilla = (clave) => document.getElementById(`config-alerta-${clave}`);

/** Devuelve si se pudo leer: sin la configuración real, el panel mostraría todo apagado y guardar lo apagaría de verdad. */
export async function cargarConfigAlertas() {
  const peticionId = ++ultimaPeticionConfig;
  const config = await intentar(
    () => fetchJson("/api/alerts-config"),
    "Error cargando configuración de alertas:",
    () => mostrarError(t("toast_error_cargar"))
  );
  if (!config) return false;
  if (peticionId !== ultimaPeticionConfig) return true; // una carga más nueva ya ganó

  for (const { clave } of TIPOS_DE_ALERTA) casilla(clave).checked = config.alertas[clave];
  document.getElementById("config-umbral").value = config.umbral;
  document.getElementById("config-umbral-valor").textContent = config.umbral;
  return true;
}

export function toggleConfigPanel() {
  const panel = document.getElementById("alerts-config-panel");
  panel.hidden = !panel.hidden;
}

export async function guardarConfigAlertas(onGuardado) {
  const alertas = Object.fromEntries(TIPOS_DE_ALERTA.map(({ clave }) => [clave, casilla(clave).checked]));
  const umbral = parseInt(document.getElementById("config-umbral").value, 10);

  const guardado = await intentar(
    () => postJson("/api/alerts-config", { alertas, umbral }),
    "Error guardando configuración de alertas:",
    (err) => mostrarError(motivoDelFallo(err, "toast_error_guardar"))
  );
  if (guardado && onGuardado) {
    await intentar(onGuardado, "Error recargando las alertas:", () => mostrarError(t("toast_error_cargar")));
  }
}
