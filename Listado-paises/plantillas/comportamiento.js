const DATOS = /*DATOS*/null;
const MAPA = /*MAPA*/null;
const ANIOS = /*ANIOS*/null;
// Nombre de cada escenario de ranking por modo; el primero es la regla vigente. El puntaje y la
// exclusión de cada uno vienen calculados en cada país (d.eg, d.ep), desde generar_tabla.py.
// ESCENARIOS.umbral: los IO e IP local con los que excluye la regla vigente. ESCENARIOS.pos_sin_io: por cada
// escenario de POS, si excluye sin mirar el IO.
const ESCENARIOS = /*ESCENARIOS*/null;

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
const TRAMOS = [[3, "--q1", "1–3"], [6, "--q2", "4–6"], [10, "--q3", "8–10"], [16, "--q4", "12–16"], [25, "--q5", "20–25"]];
// En otro escenario el puntaje puede pasar de 25 (IG² × IO llega a 125): se lleva a la escala 1–25.
const tramo = (p) => TRAMOS.find(([max]) => p * 25 / maximo <= max);

// formula, bajada y regla describen la regla vigente; en otro escenario se muestran los valores y su nombre.
const MODOS = {
  gen: {
    prioridad: (d) => d.eg[escenario][0], excluido: (d) => d.eg[escenario][1], nota: (d) => d.cg,
    indices: { ig: "IG", io: "IO" },
    motivo: (d) => `IO ${d.io}`, formula: (d) => `IG ${d.ig} × IO ${d.io}`,
    bajada: "Prioridad para operar un servicio de genealogía: interés en la genealogía (IG) por operabilidad (IO).",
    regla: `Se excluye con IO ≤ ${ESCENARIOS.umbral.io}.`, valores: (d) => `IG ${d.ig}, IO ${d.io}`,
    columnas: [
      ["pais", "País", false], ["r", "Región", false], ["pob", `Población ${ANIOS.pob} (M)`, true, decimalesPob],
      ["nac", "Nacidos en la historia (M)", true, decimalesNac], ["idh", `IDH ${ANIOS.idh}`, true, 3], ["net", "Internet (%)", true, 1],
      ["emi", "Emigrantes (%)", true, 1], ["fh", "Libertad (FH)", false], ["eiu", "Democracia (EIU)", true, 1], ["cpi", "Corrupción (CPI)", true, 0],
      ["ig", "IG", true, 0], ["io", "IO", true, 0], ["prio", "Prioridad", true, 0],
      ["excl", "Excluido", false],
    ],
    tip: (d) => [[`Población ${ANIOS.pob}`, conUnidad(d.pob, decimalesPob(d.pob), "M")],
      ["Nacidos en la historia", conUnidad(d.nac, decimalesNac(d.nac), "M" + (sinDato(d.nmin) ? "" :
        ` (${fmt(d.nmin, decimalesNac(d.nac))}–${fmt(d.nmax, decimalesNac(d.nac))})`))],
      [`IDH ${ANIOS.idh}`, fmt(d.idh, 3)], ["Internet", conUnidad(d.net, 1, "%")], ["Emigrantes", conUnidad(d.emi, 1, "%")],
      ["Libertad (Freedom House)", d.fh], ["Democracia (EIU)", fmt(d.eiu, 1)], ["Corrupción (CPI, 100 = limpio)", fmt(d.cpi, 0)]],
  },
  pos: {
    prioridad: (d) => d.ep[escenario][0], excluido: (d) => d.ep[escenario][1], nota: (d) => d.cp,
    indices: { il: "IL" },
    motivo: (d) => `IP local ${d.ipl}` + (ESCENARIOS.pos_sin_io[escenario] ? "" : ` e IO ${d.io}`),
    formula: (d) => `IL ${d.il} × IP local ${d.ipl}`,
    bajada: "Prioridad para un etiquetador gramatical (POS): interés en la lectura (IL) por los recursos de la lengua local (IP local).",
    regla: `Se excluye si la lengua local no tiene corpus anotado (IP local ≤ ${ESCENARIOS.umbral.ipl}) y el país es inviable para operar (IO ≤ ${ESCENARIOS.umbral.io}).`,
    valores: (d) => `IL ${d.il}, IP local ${d.ipl}, IP ${d.ip}`,
    columnas: [
      ["pais", "País", false], ["local", "Lengua local", false], ["alf", "Alfabetización (%)", true, 1],
      ["net", "Internet (%)", true, 1], ["pal", "Palabras anotadas", true, 0], ["web", "Texto web (%)", true, 4],
      ["il", "IL", true, 0], ["ipl", "IP local", true, 0], ["prio", "Prioridad", true, 0], ["excl", "Excluido", false],
    ],
    tip: (d) => [["Lenguas", d.lenguas], ["Palabras anotadas (local)", fmt(d.pal, 0)], ["Texto web (local)", conUnidad(d.web, 4, "%")],
      ["Alfabetización", conUnidad(d.alf, 1, "%")], ["Internet", conUnidad(d.net, 1, "%")]],
  },
};

// De menos a más: ordenar por Libertad sigue esta escala, no el alfabeto («no libre» no va entre las otras dos).
const LIBERTADES = ["no libre", "parcial", "libre"];

let modo = "gen";
let orden = { clave: "prio", desc: true };
let fijo = null;
let escenario = 0;
let maximo = 25;  // puntaje más alto del escenario elegido, para la escala de colores
// Índices de un país que se apartan de lo que predicen sus datos (informes/sugerencias_indices.md), en el modo actual.
const desvios = (d) => Object.entries(MODOS[modo].indices).filter(([k]) => d.sg[k] !== undefined)
  .map(([k, nombre]) => `${nombre} ${d[k]}, los datos sugieren ${fmt(d.sg[k], 1)}`);
const porCodigo = Object.fromEntries(DATOS.map((d) => [d.c, d]));
const porId = (id) => document.getElementById(id);
const svg = porId("svg");
const tip = porId("tip");
const NS = "http://www.w3.org/2000/svg";
const formas = {};  // código -> sus formas en el mapa: el trazado, el punto o los dos
const cadaForma = (hacer) => { for (const [c, fs] of Object.entries(formas)) for (const f of fs) hacer(f, c); };

function valor(d, clave) {
  const m = MODOS[modo];
  if (clave === "pais") return d.n;
  if (clave === "prio") return m.excluido(d) ? null : m.prioridad(d);  // null: al final, en los dos sentidos
  if (clave === "excl") return m.excluido(d) ? 1 : 0;
  if (clave === "fh") return d.fh ? LIBERTADES.indexOf(d.fh) : null;
  return d[clave];
}

function relleno(d) {
  if (!d) return "var(--fuera)";
  const m = MODOS[modo];
  return m.excluido(d) ? "url(#rayas)" : `var(${tramo(m.prioridad(d))[1]})`;
}

function dibujarMapa() {
  const capa = porId("capa-paises");
  const marcas = porId("capa-marcas");
  for (const [codigo, trazado, x, y] of MAPA) {
    let forma = null;
    if (trazado) {
      forma = document.createElementNS(NS, "path");
      forma.setAttribute("d", trazado);
      forma.setAttribute("class", codigo ? "pais" : "fuera");
      capa.appendChild(forma);
    }
    if (!codigo) continue;
    const chico = !forma || (() => { const b = forma.getBBox(); return b.width * b.height < 18; })();
    if (chico) {
      const punto = document.createElementNS(NS, "circle");
      punto.setAttribute("cx", x); punto.setAttribute("cy", y); punto.setAttribute("r", 3.2);
      punto.setAttribute("class", "marca");
      marcas.appendChild(punto);
      forma = forma ? [forma, punto] : [punto];
    } else {
      forma = [forma];
    }
    formas[codigo] = forma;
    for (const f of forma) {
      f.dataset.codigo = codigo;
      f.addEventListener("pointerenter", (e) => mostrarTip(codigo, e));
      f.addEventListener("pointermove", (e) => mostrarTip(codigo, e));
      f.addEventListener("pointerleave", () => { if (!fijo) ocultarTip(); });
      f.addEventListener("click", (e) => { e.stopPropagation(); fijo = fijo === codigo ? null : codigo; mostrarTip(codigo, e); });
    }
  }
  document.addEventListener("click", soltar);
  document.addEventListener("keydown", (e) => { if (e.key === "Escape") { soltar(); } });
}

function mostrarTip(codigo, e) {
  if (fijo && fijo !== codigo) return;
  const d = porCodigo[codigo];
  const m = MODOS[modo];
  const filas = [...m.tip(d), ["Según los datos", desvios(d).join("; ")]].filter(([, v]) => v).map(([k, v]) => `<dt>${esc(k)}</dt><dd>${esc(v)}</dd>`).join("");
  const estado = m.excluido(d) ? `Excluido (${m.motivo(d)})` : `Prioridad ${m.prioridad(d)} · ${escenario ? m.valores(d) : m.formula(d)}`;
  tip.innerHTML = `<h3>${esc(d.n)}</h3><dl><dt>Índice</dt><dd>${esc(estado)}</dd>${filas}</dl>` +
    (m.nota(d) ? `<p>${esc(m.nota(d))}</p>` : "");
  tip.hidden = false;
  const caja = svg.parentElement.getBoundingClientRect();
  let x = e.clientX - caja.left + 14, y = e.clientY - caja.top + 14;
  if (x + tip.offsetWidth > caja.width - 8) x = Math.max(8, e.clientX - caja.left - tip.offsetWidth - 14);
  if (y + tip.offsetHeight > caja.height - 8) y = Math.max(8, e.clientY - caja.top - tip.offsetHeight - 14);
  tip.style.left = x + "px"; tip.style.top = y + "px";
  resaltar(codigo);
}

function ocultarTip() { tip.hidden = true; resaltar(null); }

// Suelta el país fijado con un clic y esconde su tooltip.
function soltar() { fijo = null; ocultarTip(); }

function resaltar(codigo) {
  cadaForma((f, c) => f.classList.toggle("activo", c === codigo));
}

// Minúsculas y sin acentos: «peru» encuentra Perú.
const plano = (s) => String(s).normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();

function filtrados() {
  const texto = plano(porId("buscar").value.trim());
  const region = porId("region").value;
  const verExcluidos = porId("ver-excluidos").checked;
  const soloDesvios = porId("solo-desvios").checked;
  const m = MODOS[modo];
  return DATOS.filter((d) => (!region || d.r === region) && (verExcluidos || !m.excluido(d)) &&
    (!soloDesvios || desvios(d).length > 0) &&
    (!texto || plano([d.n, d.lenguas, m.nota(d)].join(" ")).includes(texto)));
}

function celda(d, [clave, , num, dec]) {
  const m = MODOS[modo];
  if (clave === "pais") {
    const nota = m.nota(d);
    const aviso = desvios(d);
    return `<td><span class="nombre">${esc(d.n)}</span>${d.t !== "estado" ? `<span class="ficha">${esc(d.t)}</span>` : ""}` +
      (aviso.length ? `<span class="ficha aviso" title="${esc(aviso.join("; "))}">≠ datos</span>` : "") +
      (nota ? `<span class="nota">${esc(nota)}</span>` : "") + "</td>";
  }
  if (clave === "prio") {
    if (m.excluido(d)) return `<td class="num"><span class="vacio">—</span></td>`;
    const p = m.prioridad(d);
    return `<td class="num"><span class="prioridad"><i style="width:${p * 40 / maximo}px;background:var(${tramo(p)[1]})"></i>${p}</span></td>`;
  }
  if (clave === "excl") {
    return m.excluido(d) ? `<td><span class="excl"><i class="rayado"></i>Sí · ${esc(m.motivo(d))}</span></td>`
      : `<td><span class="vacio">no</span></td>`;
  }
  const v = d[clave];
  if (num) return sinDato(v) ? `<td class="num"><span class="vacio">—</span></td>` : `<td class="num">${fmt(v, typeof dec === "function" ? dec(v) : dec)}</td>`;
  return `<td>${esc(v || "—")}</td>`;
}

function dibujarTabla() {
  const m = MODOS[modo];
  const lista = filtrados();
  const visibles = new Set(lista.map((d) => d.c));
  const { clave, desc } = orden;
  lista.sort((a, b) => {
    const va = valor(a, clave), vb = valor(b, clave);
    if (sinDato(va) !== sinDato(vb)) return sinDato(va) ? 1 : -1;
    const c = typeof va === "string" ? va.localeCompare(vb, "es") : va - vb;
    return (desc ? -c : c) || a.n.localeCompare(b.n, "es");
  });
  const thead = document.querySelector("#tabla thead");
  const enFoco = thead.contains(document.activeElement) ? document.activeElement.dataset.clave : null;
  thead.innerHTML = "<tr>" + m.columnas.map(([k, titulo, num]) =>
    `<th class="${num ? "num" : ""}" aria-sort="${k === clave ? (desc ? "descending" : "ascending") : "none"}">` +
    `<button type="button" data-clave="${k}">${esc(titulo)}</button></th>`).join("") + "</tr>";
  // Al rehacer el encabezado se pierde el botón enfocado: quien usa el teclado volvería al inicio de la página.
  if (enFoco) thead.querySelector(`[data-clave="${enFoco}"]`)?.focus({ preventScroll: true });
  document.querySelector("#tabla tbody").innerHTML = lista.map((d) =>
    `<tr data-codigo="${d.c}">` + m.columnas.map((col) => celda(d, col)).join("") + "</tr>").join("");
  document.querySelector(".tabla").scrollTop = 0;  // otra lista u otro orden: desde el principio
  porId("sin-resultados").hidden = lista.length > 0;
  porId("cuenta").textContent = `${lista.length} de ${DATOS.length}`;
  cadaForma((f, c) => {
    f.style.fill = relleno(porCodigo[c]);
    f.classList.toggle("apagado", !visibles.has(c));
  });
}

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
