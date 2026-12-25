// Datos de la página, nombres en pantalla, estado y ayudas para crear elementos.
const ANIMOS = { nocturno: "nocturno", tormentoso: "tormentoso", melancolico: "melancólico", crepuscular: "crepuscular",
  auroral: "auroral", sentimental: "sentimental", pastoral: "pastoral", sublime: "sublime", otonal: "otoñal",
  macabro: "macabro", lugubre: "lúgubre", espectral: "espectral", onirico: "onírico", exuberante: "exuberante", seco: "seco",
  urbano: "urbano", provinciano: "provinciano", crudo: "crudo", sordido: "sórdido", exotico: "exótico", elegiaco: "elegíaco",
  frenetico: "frenético", ludico: "lúdico", fastuoso: "fastuoso", vanitas: "vanitas", sereno: "sereno", heroico: "heroico",
  tragico: "trágico", mistico: "místico", decadente: "decadente", ensueno: "ensueño" };
const ESCENAS = { colinas: "colinas", montanas: "montañas", llanura: "llanura", marina: "marina", bosque: "bosque" };
const GUTENBERG = { sin_verificar: "sin verificar", verificado: "verificado", no_disponible: "no disponible" };

const estado = { mov: DATOS.movimientos[0].id, autor: null, rev: {}, aut: {}, db: null, uid: null, puedeEscribir: true };
const claveAutor = x => x.m + "~" + (x.a || x.id);  // de una pieza o de un autor: el id de su marca
const piezasPorAutor = {};
for (const p of DATOS.piezas) (piezasPorAutor[claveAutor(p)] ||= []).push(p);
const autorDe = Object.fromEntries(DATOS.autores.map(a => [claveAutor(a), a]));
const nombreMov = Object.fromEntries(DATOS.movimientos.map(m => [m.id, m.nombre]));
const $ = s => document.querySelector(s);
const el = (tag, attrs = {}, ...hijos) => {
  const n = document.createElement(tag);
  for (const [k, v] of Object.entries(attrs)) {
    if (k === "class") n.className = v; else if (k === "text") n.textContent = v;
    else if (k.startsWith("on")) n.addEventListener(k.slice(2), v); else n.setAttribute(k, v);
  }
  for (const h of hijos) if (h != null) n.append(h);
  return n;
};
try { const g = JSON.parse(localStorage.getItem("revision-nav") || "{}"); if (g.mov && nombreMov[g.mov]) { estado.mov = g.mov; estado.autor = g.autor || null; } } catch (e) {}
