// El mapa: las formas de cada país y su tooltip.
const svg = porId("svg");
const tip = porId("tip");
const NS = "http://www.w3.org/2000/svg";
const formas = {};  // código -> sus formas en el mapa: el trazado, el punto o los dos
const cadaForma = (hacer) => { for (const [c, fs] of Object.entries(formas)) for (const f of fs) hacer(f, c); };

function agregarForma(capa, etiqueta, atributos) {
  const forma = document.createElementNS(NS, etiqueta);
  for (const [nombre, v] of Object.entries(atributos)) forma.setAttribute(nombre, v);
  return capa.appendChild(forma);
}

// Un país que casi no se ve lleva además un punto.
function esChica(forma) {
  const { width, height } = forma.getBBox();
  return width * height < 18;
}

// El tooltip sigue al puntero; un clic en el país lo fija o lo suelta.
function atender(forma, codigo) {
  forma.dataset.codigo = codigo;
  for (const evento of ["pointerenter", "pointermove"]) forma.addEventListener(evento, (e) => mostrarTip(codigo, e));
  forma.addEventListener("pointerleave", () => { if (!fijo) ocultarTip(); });
  forma.addEventListener("click", (e) => { e.stopPropagation(); fijo = fijo === codigo ? null : codigo; mostrarTip(codigo, e); });
}

function dibujarMapa() {
  const capa = porId("capa-paises");
  const marcas = porId("capa-marcas");
  for (const [codigo, trazado, x, y] of MAPA) {
    const partes = [];
    if (trazado) partes.push(agregarForma(capa, "path", { d: trazado, class: codigo ? "pais" : "fuera" }));
    if (!codigo) continue;
    if (!trazado || esChica(partes[0])) partes.push(agregarForma(marcas, "circle", { cx: x, cy: y, r: 3.2, class: "marca" }));
    formas[codigo] = partes;
    for (const forma of partes) atender(forma, codigo);
  }
  document.addEventListener("click", soltar);
  document.addEventListener("keydown", (e) => { if (e.key === "Escape") soltar(); });
}

function contenidoTip(d) {
  const m = MODOS[modo];
  const estado = m.excluido(d) ? `Excluido (${m.motivo(d)})` : `Prioridad ${m.prioridad(d)} · ${escenario ? m.valores(d) : m.formula(d)}`;
  const filas = [["Índice", estado], ...m.tip(d), ["Según los datos", desvios(d).join("; ")]].filter(([, v]) => v);
  return `<h3>${esc(d.n)}</h3><dl>${filas.map(([k, v]) => `<dt>${esc(k)}</dt><dd>${esc(v)}</dd>`).join("")}</dl>` +
    (m.nota(d) ? `<p>${esc(m.nota(d))}</p>` : "");
}

// Dónde empieza el tooltip en un eje: después del puntero o, si no cabe, antes; nunca fuera de la caja.
const lugar = (puntero, largo, disponible) =>
  puntero + 14 + largo > disponible - 8 ? Math.max(8, puntero - largo - 14) : puntero + 14;

function mostrarTip(codigo, e) {
  if (fijo && fijo !== codigo) return;
  tip.innerHTML = contenidoTip(porCodigo[codigo]);
  tip.hidden = false;
  const caja = svg.parentElement.getBoundingClientRect();
  tip.style.left = `${lugar(e.clientX - caja.left, tip.offsetWidth, caja.width)}px`;
  tip.style.top = `${lugar(e.clientY - caja.top, tip.offsetHeight, caja.height)}px`;
  resaltar(codigo);
}

function ocultarTip() { tip.hidden = true; resaltar(null); }

// Suelta el país fijado con un clic y esconde su tooltip.
function soltar() { fijo = null; ocultarTip(); }

function resaltar(codigo) {
  cadaForma((f, c) => f.classList.toggle("activo", c === codigo));
}
