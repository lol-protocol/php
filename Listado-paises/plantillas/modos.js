// Los dos índices (genealogía y etiquetador POS): sus columnas, su tooltip y sus textos.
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

// Índices de un país que se apartan de lo que predicen sus datos (informes/sugerencias_indices.md), en el modo actual.
const desvios = (d) => Object.entries(MODOS[modo].indices).filter(([k]) => d.sg[k] !== undefined)
  .map(([k, nombre]) => `${nombre} ${d[k]}, los datos sugieren ${fmt(d.sg[k], 1)}`);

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
