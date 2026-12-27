// Tipos del paquete (a mano: el código es JavaScript puro y no se compila). Los exporta `package.json` con "types".
// La prueba pruebas/entrega/tipos.test.js comprueba que cada nombre exportado por src/index.js esté declarado aquí.

export type Sexo = 'f' | 'm';
export type Detalle = 'minimo' | 'medio' | 'alto';
export type Saludo = 'derecha' | 'izquierda' | 'ambas' | 'ambos' | 'ninguno' | 'ninguna';
export type Vista = 'frente' | 'espalda';
export type Contorno = 'ninguno' | 'suave';
export type Confianza = 'alta' | 'media' | 'baja';

/** Colores de la persona: A, B, C y D en hexadecimal (#rrggbb). */
export interface Paleta { A: string; B: string; C: string; D: string }

export interface Pose {
  brazoLibre?: 'abajo' | 'cintura' | 'bolsillo' | 'pecho' | 'espalda' | 'menton' | 'visera' | 'extendido';
  manos?: 'juntas' | 'plegaria' | 'cruzados' | 'jarras' | 'espalda' | 'muneca' | 'pecho' | 'abiertas' | 'pensativo';
  carga?: unknown;
  cabeza?: unknown;
  saludoEstilo?: 'alto' | 'medio' | 'bajo' | 'inclinado';
  [clave: string]: unknown;
}

/** Opciones de `generarPersona` y `generarSVG`; una opción mal escrita lanza un Error. */
export interface OpcionesPersona {
  semilla?: number | string;
  sexo?: Sexo;
  /** De 2 a 100. */
  edad?: number;
  corpulencia?: string | number;
  /** Altura en centímetros. */
  altura?: number;
  postura?: string | number;
  atuendo?: string;
  region?: string;
  anio?: number;
  clase?: 'baja' | 'media' | 'alta';
  etnia?: string | string[] | Record<string, number>;
  piel?: string;
  cabello?: string;
  barba?: boolean | string;
  peinado?: string;
  tocado?: string;
  calzado?: string;
  paleta?: Partial<Paleta>;
  /** De 0 a 1. */
  variacion?: number;
  colores?: 'atuendo' | 'prenda';
  vestir?: string[] | Record<string, string>;
  saludo?: Saludo;
  pose?: 'casual' | 'firme' | 'infantil' | 'mayor' | 'segun-edad' | Pose;
  vista?: Vista;
  detalle?: Detalle;
  contorno?: Contorno;
  rasgos?: boolean;
  fondo?: string;
  prendas?: unknown[];
  /** `generarSVG` inventa la ropa si `ropaNueva` es true o si se da `estilo`. */
  ropaNueva?: boolean;
  estilo?: 'sobrio' | 'trabajo' | 'festivo' | 'ceremonial';
  esquema?: 'analogo' | 'complementario' | 'triada' | 'monocromo' | 'tierra' | 'festivo';
  /** Solo lo usan `generarSVG`, `generarFamilia` y `generarHoja`: un SVG más liviano. */
  compacto?: boolean;
}

export interface Persona {
  semilla: number | string;
  titulo: string;
  descripcion: string;
  sexo: Sexo;
  edad: number;
  atuendo: string | null;
  region: string;
  epoca: [number, number];
  /** El año de la ropa: el pedido o, sin él, el de mediados del traje. */
  anioRopa: number;
  clase: string;
  cuerpo: unknown;
  rostro: unknown;
  piel: string;
  cabello: { estilo: string; color: string };
  barba: { estilo: string; color: string };
  tocado: { id: string; colores: Record<string, string> } | null;
  prendas: unknown[];
  paleta: Paleta;
  nombresPaleta: Partial<Paleta> | null;
  coloresPrendas?: Array<{ prenda: string; nombre: string; roles: ColorPorPapel }>;
  etnia: Array<{ id: string; nombre: string; peso: number }> | null;
  estimaciones?: string[];
  avisos?: string[];
  confianza: Confianza;
  notas?: string[];
  fuentes?: unknown[];
  detalle: Detalle;
  contorno: Contorno;
  fondo?: string;
  /** Solo está si se pidió `vista: 'espalda'`. */
  vista?: 'espalda';
}

export interface Atuendo {
  id: string;
  nombre: string;
  region: string;
  /** [año desde, año hasta]; negativo = antes de nuestra era. */
  epoca: [number, number];
  sexo: Sexo;
  clase: string;
  /** Ids de prendas. */
  prendas: string[];
  /** Tintes posibles de cada letra. */
  paleta: Record<string, string[]>;
  peinados: string[];
  barbas: string[];
  tocados: string[];
  pieles: string[] | null;
  nota?: string;
  fuente?: string;
  edades: [number, number] | null;
  confianza: Confianza;
}

export interface FiltroAtuendos {
  region?: string;
  regiones?: string[];
  prefijos?: string[];
  excluirPrefijos?: string[];
  anio?: number;
  /** [desde, hasta] */
  epoca?: [number, number];
  sexo?: Sexo;
  clase?: 'baja' | 'media' | 'alta';
  edad?: number;
}
export interface ColorConPeso { id: string; nombre: string; hex: string; pct: number; origen: string }
export interface OpcionesMuestreo { anio?: number; preferidos?: string[]; refuerzo?: number }

export interface Prenda { id: string; nombre: string; ranura: string; plantilla: string; params: unknown; col: unknown }
/** De qué tinte salió el color de cada papel de una prenda; `pct` es su probabilidad. */
export type ColorPorPapel = Record<string, { id: string; nombre: string; pct?: number | null; origen?: string }>;
/** Una prenda ya armada, como las de `persona.prendas`. */
export interface PrendaVestida { id: string; nombre: string; ranura: string; plantilla: string; params: Record<string, unknown>; colores: Record<string, string>; colorInfo?: ColorPorPapel }
export interface Etnia {
  id: string; nombre: string; grupo: string; regiones: string[]; prefijos: string[] | null; epoca: [number, number] | null; pieles: string[]; cabellos: Array<[string, number]>;
  peinados: string[]; barba: number; altura: [number, number]; corpulencia: Array<[string, number]>; nota?: string; fuente?: string; confianza: Confianza;
}
export interface Piel { id: string; nombre: string; hex: string }
export interface Tinte { id: string; nombre: string; hex: string; familia: string; origen: string; /** De 1 (barato) a 5. */ costo: number; desde?: number; hasta?: number }

export interface OpcionesRenderizado { detalle?: Detalle; fondo?: string; contorno?: Contorno; vista?: Vista; compacto?: boolean }

export interface OpcionesFamilia extends OpcionesPersona {
  /** De 1 a 4 (por defecto 3). */
  generaciones?: number;
  linaje?: Linaje;
}
export interface Linaje { etnia?: OpcionesPersona['etnia']; nombre?: string; padre?: Linaje; madre?: Linaje }
export interface Familia {
  svg: string;
  titulo: string;
  personas: Array<{ ruta: string; rol: string; generacion: number; sexo: Sexo; edad: number; anio: number; nacimiento: number; etnia: Persona['etnia']; nombre: string | null; persona: Persona }>;
}

export interface OpcionesHoja {
  semilla?: number | string;
  personas?: number | OpcionesPersona[];
  comun?: OpcionesPersona;
  columnas?: number;
  titulo?: string;
  etiquetas?: boolean;
  agrupar?: 'region' | 'epoca';
  detalle?: Detalle;
  compacto?: boolean;
}
export interface Hoja { svg: string; titulo: string; columnas: number; filas: number; personas: Array<{ indice: number; persona: Persona }>; grupos: Array<{ titulo: string; indices: number[] }> }
export const PERSONAS_MIN: number;
export const PERSONAS_MAX: number;
export const COLUMNAS_MIN: number;
export const COLUMNAS_MAX: number;

export const GENERACIONES_MIN: number;
export const GENERACIONES_MAX: number;
export const ATUENDOS: Atuendo[];
export const PRENDAS: Prenda[];
export const ETNIAS: Etnia[];
export const PIELES: Piel[];
export const CABELLOS: Array<{ id: string; nombre: string; hex: string }>;
export const TINTES: Tinte[];
export const TINTES_POR_ID: Record<string, Tinte>;
export const PATRONES_ID: string[];
export const REGIONES: Record<string, string>;
export const CORPULENCIAS: Record<string, number>;
export const POSTURAS: Record<string, number>;
export const PEINADOS: Record<string, unknown>;
export const BARBAS: Record<string, unknown>;
export const TOCADOS: Record<string, unknown>;
export const PERFILES: Record<string, unknown>;
export const POSE_FIRME: Pose;

export function generarPersona(opc?: OpcionesPersona): Persona;
export function generarPersonaConRopaNueva(opc?: OpcionesPersona): Persona;
export function generarSVG(opc?: OpcionesPersona): string;
export function renderizar(persona: Persona, opciones?: OpcionesRenderizado): string;
export function generarFamilia(opc?: OpcionesFamilia): Familia;
export function generarHoja(opc?: OpcionesHoja): Hoja;
export function textoDeAnio(anio: number): string;
export function nombreDeRuta(ruta: string): string;
export function buscarAtuendos(filtro?: FiltroAtuendos): Atuendo[];
/** Cuántas entradas tiene cada parte del catálogo. */
export function listarCatalogo(): Record<'perfilesDeColor' | 'atuendos' | 'prendas' | 'tintes' | 'pieles' | 'cabellos' | 'etnias' | 'peinados' | 'barbas' | 'tocados' | 'patrones', number>;
export function listarRegiones(): Record<string, string>;
export function edadesDe(atuendo: Atuendo): [number, number];
export function generarPaleta(opc?: { esquema?: string; semilla?: number | string; base?: string }): Paleta;
export function generarRopaNueva(opc?: Pick<OpcionesPersona, 'semilla' | 'sexo' | 'estilo' | 'esquema' | 'paleta'>): { prendas: PrendaVestida[]; paleta: Paleta; nombre: string };
export function tintesDelAnio(ids: string[], anio?: number): { ok: string[]; sustituye: Tinte | null };
export function catalogoColores(prenda: string, opc?: { anio?: number; atuendo?: string }): Record<string, ColorConPeso[]>;
export function distribucionColor(prenda: string, rol?: string, opc?: { anio?: number; atuendo?: string }): ColorConPeso[];
/** `azar` es el generador aleatorio interno de la biblioteca. */
export function muestrearColor(prenda: string, rol: string, azar: unknown, opc?: OpcionesMuestreo): Omit<ColorConPeso, 'origen'> | null;
export function muestrearColorLibre(prenda: string, rol: string, azar: unknown, opc?: OpcionesMuestreo): ColorConPeso | null;
export function perfilDe(prenda: string, rol?: string): { nombre: string; pesos: Array<[string, number]> } | null;
export function poseAleatoria(azar: unknown, intensidad?: number, perfil?: 'infantil' | 'mayor'): Pose;
