// Pinta la vista, sin perder lo que se está escribiendo.
function pintar() {
  recuento(); chipsMovimientos(); chipsAutores();
  const vista = $("#vista");
  const lista = filtradas();
  if (lista) {
    $("#autores").hidden = true;
    if (!lista.length) { vista.replaceChildren(el("p", { class: "vacio", text: "Ninguna obra coincide con la búsqueda o los filtros." })); return; }
    const grupos = {};
    for (const p of lista.slice(0, 120)) (grupos[claveAutor(p)] ||= []).push(p);
    vista.replaceChildren(
      el("p", { class: "aviso", text: lista.length > 120 ? `${lista.length} obras; se muestran las 120 primeras. Afina la búsqueda para ver el resto.` : `${lista.length} obras` }),
      ...Object.entries(grupos).map(([k, ps]) => {
        const a = autorDe[k];
        return el("section", { class: "grupo" }, el("h3", { text: `${a.nombre} · ${nombreMov[a.m]}` }),
          el("div", { class: "fichas" }, ...ps.map(ficha)));
      }));
    return;
  }
  $("#autores").hidden = false;
  const idAutor = estado.mov + "~" + estado.autor;
  const a = autorDe[idAutor];
  const c = controles("autores", idAutor, a.nombre);
  vista.replaceChildren(
    el("section", { class: "grupo" },
      el("div", { class: "autor" },
        el("div", {}, el("h2", { text: a.nombre }), el("p", { text: `${a.epoca} · ${a.region} · ${nombreMov[a.m]}` })),
        el("div", { class: "autor-rev" }, el("span", { class: "num", text: "¿El autor encaja en el movimiento?" }), c.caja, c.nota, c.aviso)),
      el("div", { class: "fichas" }, ...(piezasPorAutor[idAutor] || []).map(ficha))));
}

/* Repinta sin perder lo que se está escribiendo: si el foco está en una nota, espera. */
let pendiente = false;
function repintarSeguro() {
  const activo = document.activeElement;
  if (activo && activo.tagName === "TEXTAREA") { pendiente = true; return; }
  pintar();
}
document.addEventListener("focusout", e => { if (e.target.tagName === "TEXTAREA" && pendiente) { pendiente = false; setTimeout(pintar, 0); } });
for (const id of ["#buscar", "#solo-corregir", "#solo-pendientes"]) $(id).addEventListener("input", pintar);

pintar();
