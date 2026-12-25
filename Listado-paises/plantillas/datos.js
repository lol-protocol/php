// Lo que escribe generar_tabla.py, y el estado de la página: lo que se eligió en los controles.
const DATOS = /*DATOS*/null;
const MAPA = /*MAPA*/null;
const ANIOS = /*ANIOS*/null;
// Nombre de cada escenario de ranking por modo; el primero es la regla vigente. El puntaje y la
// exclusión de cada uno vienen calculados en cada país (d.eg, d.ep), desde generar_tabla.py.
// ESCENARIOS.umbral: los IO e IP local con los que excluye la regla vigente. ESCENARIOS.pos_sin_io: por cada
// escenario de POS, si excluye sin mirar el IO.
const ESCENARIOS = /*ESCENARIOS*/null;

let modo = "gen";
let orden = { clave: "prio", desc: true };
let fijo = null;
let escenario = 0;
let maximo = 25;  // puntaje más alto del escenario elegido, para la escala de colores
const porCodigo = Object.fromEntries(DATOS.map((d) => [d.c, d]));
const porId = (id) => document.getElementById(id);
