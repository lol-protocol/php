// La tabla: filtros, orden y celdas.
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

const VACIO = `<span class="vacio">—</span>`;

function celdaPais(d) {
  const nota = MODOS[modo].nota(d);
  const aviso = desvios(d).join("; ");
  return `<span class="nombre">${esc(d.n)}</span>` +
    (d.t !== "estado" ? `<span class="ficha">${esc(d.t)}</span>` : "") +
    (aviso ? `<span class="ficha aviso" title="${esc(aviso)}">≠ datos</span>` : "") +
    (nota ? `<span class="nota">${esc(nota)}</span>` : "");
}

function celdaPrioridad(d) {
  const m = MODOS[modo];
  if (m.excluido(d)) return VACIO;
  const p = m.prioridad(d);
  return `<span class="prioridad"><i style="width:${p * 40 / maximo}px;background:var(${tramo(p)[1]})"></i>${p}</span>`;
}

function celdaExcluido(d) {
  const m = MODOS[modo];
  return m.excluido(d) ? `<span class="excl"><i class="rayado"></i>Sí · ${esc(m.motivo(d))}</span>` : `<span class="vacio">no</span>`;
}

// Las columnas que no muestran un dato tal cual.
const CELDAS = { pais: celdaPais, prio: celdaPrioridad, excl: celdaExcluido };

function celda(d, [clave, , num, dec]) {
  const v = d[clave];
  const contenido = CELDAS[clave] ? CELDAS[clave](d) : sinDato(v) ? VACIO
    : num ? fmt(v, typeof dec === "function" ? dec(v) : dec) : esc(v);
  return `<td${num ? ' class="num"' : ""}>${contenido}</td>`;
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
