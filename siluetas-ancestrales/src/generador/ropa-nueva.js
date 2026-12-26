// Ropa nueva elegida al azar.
import { LADOS } from '../ropa/tipos.js';
import { crearAzar } from '../nucleo/azar.js';
import { oscurecer } from '../nucleo/color.js';
import { redondear } from '../nucleo/numeros.js';
import { PATRONES_ID } from '../nucleo/patrones.js';
import { LETRAS_PALETA, validarNombres, validarOpciones } from './validacion.js';
import { TIPOS } from '../ropa/tipos.js';
import { generarPaleta } from './paleta.js';

// Las variantes salen de ropa/tipos.js, la fuente única que también valida las prendas.
// 'trapelacucha' es un adorno de un pueblo concreto (mapuche): no se mezcla al azar con otros estilos.
const sinEspecificos = (lista) => lista.filter((x) => x !== 'trapelacucha');

const MANGAS = TIPOS.manga, ESCOTES = TIPOS.escote, BAJOS = TIPOS.bajo, ANCHOS_PANTALON = TIPOS.anchoPantalon;

const CALZADOS = TIPOS.calzado, CUELLOS = sinEspecificos(TIPOS.cuello);

const ROLES_PATRON = PATRONES_ID.filter((p) => !['piel', 'jaspe', 'malla', 'escamas'].includes(p));

function patronAzar(azar, prob) {
  return azar.bool(prob) ? { tipo: azar.elegir(ROLES_PATRON), escala: redondear(azar.entre(0.7, 1.4)), rol: 'secundario' } : undefined;
}

/** Parámetros de la túnica o vestido. El azar de `extra` es propio: no altera los valores de arriba. */
function paramsTorso(azar, { estilo, vestido, festivo, ornato }) {
  const torso = {
    largo: vestido ? azar.elegir(['pantorrilla', 'tobillo', 'suelo']) : azar.elegir(['cadera', 'muslo-alto', 'muslo', 'rodilla']),
    manga: estilo === 'trabajo' ? azar.elegir(['corta', 'tres-cuartos', 'larga']) : azar.elegir(MANGAS.filter((m) => m !== 'sin' || azar.bool(0.5))),
    escote: azar.elegir(ESCOTES), prof: redondear(azar.entre(0.5, 1.4)),
    cintura: vestido ? azar.elegir([0, 0.3, 0.6, 1]) : azar.elegir([0.7, 0.9, 1]),
    holgura: redondear(azar.entre(0.006, 0.03), 3), vuelo: vestido ? redondear(azar.entre(0.02, 0.18), 2) : 0.02,
    bajo: azar.elegir(BAJOS), ribete: azar.bool(0.6), puños: azar.bool(ornato),
    pliegues: azar.bool(0.5) ? azar.int(2, 8) : 0,
    ribeteBajo: azar.bool(ornato) ? redondear(azar.entre(0.015, 0.035), 3) : false,
    bandas: azar.bool(ornato * 0.5) ? azar.elegir(['central', 'lateral']) : undefined,
    botones: azar.bool(0.3) ? azar.int(3, 8) : 0,
    cruzada: azar.bool(0.12) ? azar.elegir(LADOS) : undefined,
    volantes: vestido && azar.bool(festivo ? 0.4 : 0.1) ? azar.int(1, 3) : 0,
    patron: patronAzar(azar, festivo ? 0.35 : 0.15),
    bandaPatron: azar.bool(ornato * 0.5) ? azar.elegir(ROLES_PATRON) : undefined,
  };
  // Variantes extra con su propio azar: no cambian los valores de arriba.
  const extra = azar.hijo('variantes');
  if (extra.bool(0.2)) torso.forma = extra.elegir(TIPOS.forma);
  if (extra.bool(0.12)) torso.capucha = true;
  if (extra.bool(0.15)) torso.bolsillos = extra.elegir(TIPOS.bolsillosTorso);
  if (extra.bool(0.15)) torso.cuelloCamisa = true;
  if (extra.bool(0.15)) torso.cinturon = true;
  if (extra.bool(0.1)) torso.pieles = extra.elegir(TIPOS.pieles);
  return torso;
}

/** Parámetros de un manto: capa, poncho, drapeado o chal (el tipo se elige primero, igual que antes). */
function paramsManto(azar, ornato) {
  const tipo = azar.elegir(['capa', 'poncho', 'drapeado', 'chal']);
  const params = { capa: { largo: azar.elegir(['cadera', 'muslo', 'pantorrilla', 'tobillo', 'suelo']), ancho: redondear(azar.entre(0.6, 1.3)), cierre: 'broche', ribete: azar.bool(0.6), ribeteBajo: azar.bool(ornato) },
      poncho: { largo: azar.elegir(['cadera', 'muslo-alto', 'muslo']), ancho: redondear(azar.entre(0.8, 1.2)), listas: azar.int(0, 4), punta: redondear(azar.entre(0.02, 0.09), 2), patron: patronAzar(azar, 0.35) },
      drapeado: { largo: azar.elegir(['pantorrilla', 'tobillo', 'suelo']), lado: azar.elegir(LADOS), pliegues: azar.int(3, 7), orla: azar.bool(0.6), patron: patronAzar(azar, 0.25) },
      chal: { largo: azar.elegir(['pecho', 'cintura', 'cadera']), flecos: azar.bool(0.5), patron: patronAzar(azar, 0.3) } }[tipo];
  return { tipo, params };
}

/**
 * Inventa una ropa que no está en el catálogo: combina plantillas con parámetros al azar.
 * estilo: 'sobrio' | 'trabajo' | 'festivo' | 'ceremonial'. Devuelve { prendas, paleta, nombre }.
 */
export function generarRopaNueva(opc = {}) {
  validarNombres(opc, ['semilla', 'sexo', 'estilo', 'esquema', 'paleta']);
  const { semilla = 1, sexo = 'f', estilo = 'sobrio', esquema, paleta } = opc;
  validarOpciones({ semilla, sexo, estilo, esquema, paleta });
  const azar = crearAzar(`ropa:${semilla}:${sexo}:${estilo}`);
  const festivo = estilo === 'festivo' || estilo === 'ceremonial';
  const completa = paleta && LETRAS_PALETA.every((k) => paleta[k]);
  const pal = completa ? paleta : { ...generarPaleta({ semilla, esquema: esquema ?? (estilo === 'trabajo' ? 'tierra' : festivo ? 'festivo' : azar.elegir(['analogo', 'monocromo', 'complementario'])) }), ...paleta };
  const col = (r = {}) => ({ principal: pal.A, secundario: pal.B, ribete: pal.C, detalle: pal.D, ...r });
  const out = [];
  const add = (ranura, plantilla, params, colores, nombre) => out.push({ id: `nueva-${plantilla}-${out.length}`, nombre, ranura, plantilla, params, colores: colores ?? col() });
  const largoLargo = sexo === 'f' ? azar.bool(0.6) : azar.bool(0.25);
  const ornato = festivo ? 0.8 : estilo === 'trabajo' ? 0.1 : 0.4;

  const vestido = largoLargo && azar.bool(0.55);
  const torso = paramsTorso(azar, { estilo, vestido, festivo, ornato });
  add('torso', 'tunica', torso, col(), vestido ? 'Vestido nuevo' : 'Túnica nueva');

  if (!vestido) {
    if (sexo === 'f' && azar.bool(0.55)) {
      add('inferior', 'falda', { largo: azar.elegir(['rodilla', 'pantorrilla', 'tobillo', 'suelo']), vuelo: redondear(azar.entre(0.03, 0.16), 2), cintura: azar.elegir(['natural', 'alta', 'baja']), pliegues: azar.int(2, 8), volantes: azar.bool(0.2) ? azar.int(1, 3) : 0, bajo: azar.elegir(['recto', 'curvo', 'ondulado']), ribeteBajo: azar.bool(ornato) ? 0.02 : false, patron: patronAzar(azar, 0.2) }, col({ principal: pal.B ?? pal.A, secundario: pal.A }), 'Falda nueva');
    } else {
      add('inferior', 'pantalon', { largo: azar.elegir(['bajo-rodilla', 'pantorrilla', 'tobillo']), ancho: azar.elegir(ANCHOS_PANTALON), cintura: azar.elegir(['natural', 'baja']), cordon: azar.bool(0.3), puños: azar.bool(0.3), patron: patronAzar(azar, 0.1) }, col({ principal: pal.C ?? pal.A, ribete: pal.A }), 'Pantalón nuevo');
    }
  }
  // Sobreprenda
  if (azar.bool(festivo ? 0.55 : 0.4)) {
    add('sobre', 'chaqueta', { largo: azar.elegir(['cintura', 'cadera', 'muslo-alto', 'muslo', 'rodilla', 'pantorrilla']), manga: azar.elegir(['sin', 'sin', 'corta', 'larga', 'ancha']), botones: azar.int(0, 8), cintura: azar.elegir([0.3, 0.6, 0.9]), solapa: azar.bool(0.4), abertura: 0.01, aberturaBajo: azar.elegir([0.012, 0.03, 0.05]), vuelo: 0.04, puños: azar.bool(0.3), pliegues: azar.bool(0.3) ? azar.int(2, 5) : 0, bordadoBorde: azar.bool(ornato * 0.5) }, col({ principal: pal.C ?? pal.A, ribete: pal.D }), 'Sobreprenda nueva');
  }
  // Capa o manto
  if (azar.bool(festivo ? 0.5 : 0.3)) {
    const { tipo, params } = paramsManto(azar, ornato);
    add('capa', tipo, params, col({ principal: pal.B ?? pal.A, secundario: pal.A }), 'Manto nuevo');
  }
  // Faja, cuello, calzado, accesorios
  if (azar.bool(vestido ? 0.45 : 0.55)) add('faja', 'faja', { y: azar.elegir(['cintura', 'cintura', 'cadera', 'pecho']), ancho: redondear(azar.entre(0.008, 0.05), 3), hebilla: azar.bool(0.4), cuelga: azar.bool(0.3) ? azar.elegir(LADOS) : undefined, doble: azar.bool(0.2), patron: patronAzar(azar, 0.2) }, col({ principal: pal.C ?? pal.A, ribete: pal.D }), 'Faja nueva');
  if (azar.bool(festivo ? 0.8 : 0.4)) add('cuello', 'cuello', { tipo: azar.elegir(CUELLOS), colgante: azar.bool(0.4) }, col({ principal: pal.D ?? pal.B, secundario: pal.B }), 'Adorno de cuello nuevo');
  add('calzado', 'calzado', { tipo: azar.elegir(CALZADOS), hebilla: azar.bool(0.2) }, col({ principal: oscurecer(pal.C ?? pal.A, 0.35), secundario: pal.B }), 'Calzado nuevo');
  if (azar.bool(ornato * 0.7)) add('accesorio', 'accesorio', { tipo: azar.elegir(['brazaletes', 'bolso']), alto: azar.bool(0.3), lado: azar.elegir(LADOS) }, col({ principal: pal.D }), 'Accesorio nuevo');
  return { prendas: out, paleta: pal, nombre: `Ropa nueva (${estilo}), semilla ${semilla}` };
}
