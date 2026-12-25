// El resumen, la leyenda y los controles: junta las demás partes y dibuja la página.
function dibujarResumen() {
  const m = MODOS[modo];
  const excluidos = DATOS.filter(m.excluido).length;
  const maximos = DATOS.filter((d) => !m.excluido(d) && m.prioridad(d) === maximo).length;
  porId("bajada").textContent = `${m.bajada} ${escenario ? `Escenario elegido: ${ESCENARIOS[modo][escenario]}.` : m.regla}`;
  porId("resumen").innerHTML =
    `<span><b>${DATOS.length}</b> países y territorios</span><span><b>${DATOS.length - excluidos}</b> incluidos</span>` +
    `<span><b>${excluidos}</b> excluidos</span><span><b>${maximos}</b> con prioridad máxima (${maximo})</span>`;
  porId("leyenda").innerHTML = `<span class="titulo">Prioridad</span>` +
    TRAMOS.map(([, v, t]) => `<span class="muestra"><i style="background:var(${v})"></i>${t}</span>`).join("") +
    `<span class="muestra"><i class="rayado"></i>Excluido</span>` +
    (escenario ? `<span class="muestra">(escala relativa al máximo, ${maximo})</span>` : "") +
    `<span class="muestra"><i style="background:var(--fuera);border:1px solid var(--borde)"></i>Fuera de la tabla</span>`;
}

function todo() {
  const m = MODOS[modo];
  maximo = Math.max(1, ...DATOS.filter((d) => !m.excluido(d)).map(m.prioridad));  // 1: nunca dividir entre 0
  dibujarResumen(); dibujarTabla();
}

function llenarEscenarios() {
  porId("escenario").innerHTML =
    ESCENARIOS[modo].map((n, i) => `<option value="${i}">${esc(n)}</option>`).join("");
  escenario = 0;
}

for (const r of [...new Set(DATOS.map((d) => d.r))].sort((a, b) => a.localeCompare(b, "es"))) {
  porId("region").insertAdjacentHTML("beforeend", `<option>${esc(r)}</option>`);
}
document.querySelectorAll('input[name="modo"]').forEach((el) => el.addEventListener("change", () => {
  modo = el.value; orden = { clave: "prio", desc: true }; soltar(); llenarEscenarios(); todo();
}));
// Al filtrar se suelta el país fijado: podría haber quedado fuera de la selección.
porId("escenario").addEventListener("change", (e) => {
  escenario = Number(e.target.value); soltar(); todo();
});
["buscar", "region", "ver-excluidos", "solo-desvios"].forEach((id) => porId(id).addEventListener("input", () => {
  soltar(); dibujarTabla();
}));
document.querySelector("#tabla thead").addEventListener("click", (e) => {
  const b = e.target.closest("button[data-clave]");
  if (!b) return;
  const clave = b.dataset.clave;
  orden = { clave, desc: orden.clave === clave ? !orden.desc : !["pais", "r", "local"].includes(clave) };
  dibujarTabla();
});
const cuerpo = document.querySelector("#tabla tbody");
cuerpo.addEventListener("pointerover", (e) => { const tr = e.target.closest("tr"); if (tr && !fijo) resaltar(tr.dataset.codigo); });
cuerpo.addEventListener("pointerleave", () => { if (!fijo) resaltar(null); });
porId("pie").textContent = "Datos: Our World in Data, Gapminder, Banco Mundial, PNUD, UNESCO, ONU, " +
  "Freedom House, EIU, Transparencia Internacional, " +
  "Universal Dependencies, MasakhaPOS, Common Crawl y Natural Earth (mapa). IG, IO e IL son juicio propio. " +
  "Ver el README del proyecto Listado-paises.";
// Al volver con «atrás», el navegador repone los controles después de dibujar: sin esto quedaba marcado un
// índice y se veían los datos del otro.
window.addEventListener("pageshow", (e) => {
  if (e.persisted) return;  // la página vuelve tal como estaba, controles y tabla incluidos
  const selector = porId("escenario");
  const marcado = document.querySelector('input[name="modo"]:checked').value;
  const elegido = Number(selector.value);
  if (marcado !== modo) { modo = marcado; llenarEscenarios(); }
  escenario = elegido; selector.value = String(elegido);
  todo();
});
dibujarMapa();
llenarEscenarios();
todo();
