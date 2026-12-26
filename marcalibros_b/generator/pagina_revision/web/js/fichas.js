// Los controles de revisión (obra o autor) y la ficha de una obra.
/* --- Controles de revisión (obra o autor) --- */
function controles(coleccion, id, etiqueta) {
  const marca = () => (coleccion === "revision" ? estado.rev : estado.aut)[id] || {};  // la de ahora, no la de cuando se pintó
  const r = marca();
  const aviso = el("span", { class: "guardado", "aria-live": "polite" });
  const nota = el("textarea", { id: "nota-" + coleccion + "-" + id, "aria-label": "Nota para " + etiqueta,
    placeholder: "Qué hay que cambiar: título, tipo, motivo, ánimo, autor…" });
  nota.value = r.nota || "";
  nota.hidden = r.estado !== "corregir" && !r.nota;
  const boton = (v, texto) => el("button", { class: "btn", type: "button", "data-v": v, "aria-pressed": String(r.estado === v),
    onclick: () => {
      const actual = marca();
      const nuevo = actual.estado === v ? "" : v;
      if (v === "corregir" && nuevo) { nota.hidden = false; nota.focus(); }
      guardar(coleccion, id, { estado: nuevo, nota: nota.value.trim() }, aviso);
    } }, texto);
  let espera;
  nota.addEventListener("input", () => {
    clearTimeout(espera); aviso.textContent = "…";
    espera = setTimeout(() => {
      const actual = marca();
      if ((actual.nota || "") === nota.value.trim()) { aviso.textContent = ""; return; }
      guardar(coleccion, id, { estado: actual.estado || "corregir", nota: nota.value.trim() }, aviso);
    }, 900);
  });
  const caja = el("div", { class: "botones" }, boton("bien", "Bien"), boton("corregir", "Corregir"));
  if (!estado.db || !estado.puedeEscribir) { caja.querySelectorAll("button").forEach(b => b.disabled = true); nota.readOnly = true; }
  return { caja, nota, aviso };
}

/* --- Ficha de una obra --- */
function ficha(p) {
  const r = estado.rev[p.id] || {};
  const [cw, ch] = DATOS.celda, cols = DATOS.columnas, escala = 60 / cw;
  const col = p.s[1] % cols, fila = Math.floor(p.s[1] / cols);
  const tira = el("div", { class: "tira", role: "img", "aria-label": "Marcalibro de " + p.t });
  tira.style.backgroundImage = `url("sprites/${DATOS.movimientos[p.s[0]].id}.jpg")`;
  tira.style.backgroundSize = `${cols * cw * escala}px auto`;
  tira.style.backgroundPosition = `-${col * cw * escala}px -${fila * ch * escala}px`;
  const c = controles("revision", p.id, p.t);
  const rasgos = el("dl", { class: "rasgos" },
    el("dt", { text: "Tipo" }), el("dd", { text: p.tp }),
    el("dt", { text: "Motivo" }), el("dd", { text: DATOS.motivos[p.mo] || p.mo }),
    el("dt", { text: "Ánimo" }), el("dd", { text: ANIMOS[p.an] || p.an }),
    el("dt", { text: "Escena" }), el("dd", { text: `${ESCENAS[p.es] || p.es} · paleta ${p.pa}` }),
    el("dt", { text: "Gutenberg" }), el("dd", { text: GUTENBERG[p.g] || p.g }),
    p.fr ? el("dt", { text: "Frase" }) : null, p.fr ? el("dd", { text: `«${p.fr}» — ${p.fa}` }) : null);
  return el("article", { class: "ficha", "data-estado": r.estado || "", "data-id": p.id },
    tira,
    el("div", { class: "datos" },
      el("span", { class: "num", text: `${String(p.v).padStart(2, "0")} · ${p.f}` }),
      el("h3", { class: "titulo", text: p.t }),
      p.de ? el("p", { class: "de", text: "de " + p.de }) : null,
      rasgos, c.caja, c.nota, c.aviso));
}
