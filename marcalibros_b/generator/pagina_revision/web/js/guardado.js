// Guardado de las marcas, avisos y recuento.
/* --- Guardado: una escritura a la vez por documento --- */
const colas = {};
function guardar(coleccion, id, cuerpo, aviso) {
  if (!estado.db) return;
  const anterior = colas[coleccion + id] || Promise.resolve();
  colas[coleccion + id] = anterior.then(async () => {
    try {
      await estado.db.collection(coleccion).doc(id).set({ ...cuerpo, fecha: new Date().toISOString(), por: estado.uid || "" });
      if (aviso) aviso.textContent = "Guardado";
    } catch (e) {
      if (e && e.code === "invalid_argument") { estado.puedeEscribir = false; mostrarAviso("No tienes permiso para guardar marcas en esta página: la ves en modo lectura.", true); pintar(); }
      else if (aviso) aviso.textContent = "No se pudo guardar. Vuelve a intentarlo.";
    }
  });
}
function mostrarAviso(t, error) { const a = $("#aviso"); a.textContent = t; a.classList.toggle("error", !!error); a.hidden = !t; }

/* --- Recuento --- */
function recuento() {
  const total = DATOS.piezas.length;
  let bien = 0, corregir = 0;
  for (const p of DATOS.piezas) { const r = estado.rev[p.id]; if (r?.estado === "bien") bien++; else if (r?.estado === "corregir") corregir++; }
  const autC = Object.values(estado.aut).filter(r => r.estado === "corregir").length;
  $("#total-piezas").textContent = `${total} piezas · ${DATOS.autores.length} autores`;
  $("#recuento").replaceChildren(
    el("span", {}, el("b", { text: String(bien + corregir) }), ` de ${total} revisadas`),
    el("span", { class: "c-bien" }, el("b", { text: String(bien) }), " bien"),
    el("span", { class: "c-corregir" }, el("b", { text: String(corregir) }), " obras y ", el("b", { text: String(autC) }), " autores a corregir"),
  );
  const [b, c] = $("#barra").children;
  b.style.width = (100 * bien / total) + "%"; c.style.width = (100 * corregir / total) + "%";
}
