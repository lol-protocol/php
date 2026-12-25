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

// La tierra dibujada de un trazado («M1,2 3,4Z…»), en unidades² del mapa. No sirve el rectángulo que lo
// encierra: el de Cabo Verde es grande, pero sus islas apenas se ven.
function superficie(trazado) {
  let total = 0;
  for (const anillo of trazado.split("Z").filter(Boolean)) {
    const puntos = anillo.slice(1).split(" ").map((p) => p.split(",").map(Number));
    total += Math.abs(puntos.reduce((suma, [x, y], i) => {
      const [x2, y2] = puntos[(i + 1) % puntos.length];
      return suma + x * y2 - x2 * y;
    }, 0)) / 2;
  }
  return total;
}

const RADIO_PUNTO = 3.2;
const TIERRA_MINIMA = 10;  // con menos, el país casi no se ve y lleva además un punto

// Aparta por igual los puntos que se pisan (Guernsey y Jersey, Hong Kong y Macao…), para poder tocar cada uno.
function separar(puntos) {
  for (let vuelta = 0, movidos = true; movidos && vuelta < 100; vuelta++) {
    movidos = false;
    puntos.forEach((a, i) => puntos.slice(i + 1).forEach((b) => {
      const dx = b.x - a.x || 0.01, dy = b.y - a.y, distancia = Math.hypot(dx, dy);
      if (distancia >= 2 * RADIO_PUNTO - 0.05) return;
      const paso = (RADIO_PUNTO - distancia / 2) / distancia;
      a.x -= dx * paso; a.y -= dy * paso; b.x += dx * paso; b.y += dy * paso;
      movidos = true;
    }));
  }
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
  const puntos = [];
  for (const [codigo, trazado, x, y] of MAPA) {
    const partes = trazado ? [agregarForma(capa, "path", { d: trazado, class: codigo ? "pais" : "fuera" })] : [];
    if (!codigo) continue;
    formas[codigo] = partes;
    if (superficie(trazado) < TIERRA_MINIMA) puntos.push({ codigo, x: Number(x), y: Number(y) });
  }
  separar(puntos);
  for (const { codigo, x, y } of puntos) {
    formas[codigo].push(agregarForma(marcas, "circle", { cx: x, cy: y, r: RADIO_PUNTO, class: "marca" }));
  }
  cadaForma(atender);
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
