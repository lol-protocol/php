// Navegación por movimiento y autor, y filtros.
/* --- Navegación --- */
function chipsMovimientos() {
  $("#movimientos").replaceChildren(...DATOS.movimientos.map(m => {
    const corr = DATOS.piezas.filter(p => p.m === m.id && estado.rev[p.id]?.estado === "corregir").length;
    return el("button", { class: "chip", type: "button", "aria-pressed": String(m.id === estado.mov),
      onclick: () => { estado.mov = m.id; estado.autor = null; recordar(); pintar(); } },
      m.nombre, corr ? el("span", { class: "n", text: corr + " ✎" }) : null);
  }));
}
function chipsAutores() {
  const lista = DATOS.autores.filter(a => a.m === estado.mov);
  if (!estado.autor || !lista.some(a => a.id === estado.autor)) estado.autor = lista[0].id;
  $("#autores").replaceChildren(...lista.map(a => {
    const ps = piezasPorAutor[claveAutor(a)] || [];
    const hechas = ps.filter(p => estado.rev[p.id]?.estado).length;
    return el("button", { class: "chip", type: "button", "aria-pressed": String(a.id === estado.autor),
      onclick: () => { estado.autor = a.id; recordar(); pintar(); } },
      a.nombre, el("span", { class: "n", text: `${hechas}/${ps.length}` }));
  }));
}
function recordar() { try { localStorage.setItem("revision-nav", JSON.stringify({ mov: estado.mov, autor: estado.autor })); } catch (e) {} }

function filtradas() {
  const q = $("#buscar").value.trim().toLowerCase();
  const soloC = $("#solo-corregir").checked, soloP = $("#solo-pendientes").checked;
  if (!q && !soloC && !soloP) return null;
  const norm = s => s.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase();
  const nq = norm(q);
  return DATOS.piezas.filter(p => {
    const r = estado.rev[p.id];
    if (soloC && r?.estado !== "corregir") return false;
    if (soloP && r?.estado) return false;
    if (!nq) return true;
    const a = autorDe[claveAutor(p)];
    return norm(`${p.t} ${p.de} ${a.nombre} ${DATOS.motivos[p.mo] || p.mo} ${p.tp}`).includes(nq);
  });
}
