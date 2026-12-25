// Las marcas guardadas en la base de datos del Artifact.
/* --- Base de datos del Artifact --- */
const POR_CONSULTA = 1000;  // lo máximo que da una consulta de la base de datos
/* Hay 2000 piezas y una consulta da 1000: se escuchan las 1000 marcas más antiguas y las 1000 más recientes. */
function escuchar(db, coleccion, alCambiar, alFallar) {
  const mitades = {};
  for (const orden of ["asc", "desc"]) {
    db.collection(coleccion).orderBy("fecha", orden).limit(POR_CONSULTA).onSnapshot(s => {
      mitades[orden] = Object.fromEntries(s.docs.map(d => [d.id, d.data()]));
      alCambiar({ ...mitades.asc, ...mitades.desc });
    }, alFallar);
  }
}
(async () => {
  const db = window.claude ? await claude.use("db") : null;
  if (!db) { mostrarAviso("Las marcas no están disponibles en esta vista: puedes recorrer el catálogo, pero no guardar la revisión.", true); return; }
  estado.db = db;
  const user = window.claude ? await claude.use("user") : null;
  if (user) {
    estado.uid = await user.id();
    if ((await user.can("data.write")) === false) estado.puedeEscribir = false;
  }
  mostrarAviso(estado.puedeEscribir ? "" : "Ves esta revisión en modo lectura.");
  const perdida = () => mostrarAviso("Se perdió la conexión con las marcas. Recarga la página.", true);
  escuchar(db, "revision", m => { estado.rev = m; repintarSeguro(); }, perdida);
  escuchar(db, "autores", m => { estado.aut = m; repintarSeguro(); }, perdida);
  pintar();
})();
