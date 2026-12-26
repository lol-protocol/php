# siluetas-ancestrales

Generador de **siluetas de frente de personas ancestrales** (nuestros antepasados), en **JavaScript y SVG**, sin dependencias. Son ilustraciones, no fotografías: cuerpo y cabeza con proporciones reales y ropa con pliegues, ribetes y telas, pero sin rostro (los rasgos son opcionales y apenas se insinúan). **Sin bordes negros ni grises:** el volumen sale de degradados propios de cada color (luz desde arriba a la izquierda, sombra cálida del otro lado) y de sombras suaves que cada capa proyecta sobre las de abajo (la manga sobre el torso, la cabeza sobre el cuello, el pelo sobre la frente). Cada figura tiene una **pose casual y distinta con cada semilla**, con hombros, columna, codos, muñecas, manos y cuello levemente inclinados.

Cada figura **saluda con una mano** (por defecto la derecha de la persona, que de frente queda a la izquierda de quien mira).

Trae un **catálogo grande de ropa** organizado por región, época, sexo y clase social, y un **generador de ropa y colores nuevos** para cuando el catálogo no alcanza.

| | |
|---|---|
| Atuendos completos | 771, por región, época, sexo y clase social, **de la Antigüedad a 1985**: mundo antiguo, Europa medieval, moderna y del siglo XX, pueblos de todos los continentes y, para genealogía, la ropa de abuelos y bisabuelos (Chile, Latinoamérica, Estados Unidos y Europa de 1850 a 1980: jeans, overoles, ternos, vestidos de cada década, uniformes, oficios, novias y luto) |
| Prendas | 489 (túnicas, mantos, faldas, pantalones, chaquetas, calzado, joyas…) sobre 16 plantillas paramétricas con decenas de variantes (escotes, mangas, formas, bolsillos, capuchas, pieles…), cada una con su **catálogo de colores y la probabilidad de cada color** |
| Tintes con nombre | 110, con época y costo aproximados (índigo, cochinilla, púrpura de Tiro, denim, anilinas…) y 70 perfiles de color reutilizables |
| Etnias y culturas | 138, con los que se estiman región, atuendo, piel, cabello, peinado, barba, complexión y estatura |
| Pieles, cabellos | 12 tonos de piel y 13 de cabello |
| Peinados, barbas, tocados | 26, 8 y 44 |
| Patrones de tela | 19 (rayas, tartán, grecas, escalonado, rombos, escamas, diseños geométricos amazónicos…) |

## Uso rápido

Requiere Node 22 o más (el módulo `node:test` con patrones de archivo). Aparte de Node, no hay nada que instalar. Ubuntu 26.04 trae Node 22 (`sudo apt install nodejs`); el `apt` de Ubuntu 24.04 trae Node 18, que genera los SVG pero no corre las pruebas: ahí instala la 22 con [nvm](https://github.com/nvm-sh/nvm) (`nvm install 22`).

```bash
cd siluetas-ancestrales
node bin/generar.js --semilla 7 --atuendo huaso -o huaso.svg
node bin/generar.js --region andes --anio 1500 --sexo f --edad 30 -o andina.svg
node bin/generar.js --etnia mapuche --sexo f --edad 34 --anio 1850 --avisos -o mapuche.svg   # estima lo demás
node bin/generar.js --etnia mapuche,espanol --sexo m --edad 29 --anio 1800 --saludo izquierda -o mestizo.svg
node bin/generar.js --nueva --estilo festivo --semilla 12 -o nueva.svg     # ropa inventada
node bin/generar.js --listar etnias          # también: atuendos, regiones, prendas, tintes, fuentes, resumen
node bin/generar.js --semilla 7 --compacto -o liviana.svg     # SVG un 8 % más liviano (coordenadas con 1 decimal)
node bin/generar.js --ayuda
node bin/exportar.js huaso.svg huaso.png --ancho 1200       # PNG (fondo transparente) con Chromium sin interfaz
node bin/exportar.js huaso.svg huaso.pdf --fondo '#efe9dd'   # PDF de una página, del tamaño de la figura
```

`bin/exportar.js` convierte cualquier SVG de la biblioteca (una persona o un árbol de ascendencia) a PNG o PDF sin dependencias de npm: busca el navegador en la variable `CHROMIUM`, en `/opt/pw-browsers` o en el `PATH` (`chromium`, `google-chrome`). `--ancho` (50 a 8000 px, 900 por defecto) fija el ancho del PNG; el alto sale del `viewBox`. Lo intermedio va en una carpeta temporal junto al archivo de salida. En Ubuntu, el paquete `chromium` es un snap que solo ve tu carpeta personal (sin carpetas ocultas): deja ahí la salida, o usa Google Chrome.

La **galería** (`galeria.html`) se abre directo desde el disco: elige región y atuendo, edad, complexión, postura, piel, nivel de detalle y fondo, genera ropa nueva y descarga el SVG o un PNG al doble de tamaño. Usa `dist/siluetas-ancestrales.js`, el mismo código empaquetado en un solo archivo. Tiene enlace para saltar a la figura, etiquetas en todos los campos, tema claro y oscuro con contraste de al menos 4,5 a 1 (una prueba lo comprueba) y anuncia la descripción de cada persona.

La página **`prendas.html`** (también desde el disco) muestra cada prenda del catálogo sola, sobre un niño, un adulto y un anciano corpulento, con filtros por ranura y plantilla: sirve para ver a ojo si una plantilla se deforma. `pruebas/dibujo/prendas-sobre-cuerpos.test.js` hace la misma comprobación por las coordenadas.

Ejemplos ya generados en [`ejemplos/`](ejemplos/).

## Como biblioteca

```js
import { generarSVG, generarPersona, renderizar, generarRopaNueva, generarPaleta, buscarAtuendos } from './src/index.js';

// Una persona del catálogo (misma semilla, misma persona)
const svg = generarSVG({ semilla: 7, region: 'andes', anio: 1500, sexo: 'f', edad: 34 });

// Describir primero y dibujar después (la descripción es JSON simple)
const persona = generarPersona({ atuendo: 'huaso', edad: 62, corpulencia: 'robusta' });
const svg2 = renderizar(persona, { detalle: 'alto', fondo: '#efe9dd' });

// Por etnia: se estiman región, atuendo, piel, cabello, peinado, barba, complexión y estatura
const p = generarPersona({ semilla: 3, etnia: 'aymara', sexo: 'm', edad: 48, anio: 1900 });
console.log(p.estimaciones, p.avisos);        // qué se estimó y qué filtros hubo que aflojar
const mezcla = generarSVG({ etnia: ['mapuche', 'espanol'], sexo: 'f', edad: 30, anio: 1800 });

// Ropa que no está en el catálogo
const nueva = generarSVG({ ropaNueva: true, estilo: 'ceremonial', esquema: 'complementario', semilla: 3 });
const paleta = generarPaleta({ esquema: 'triada', semilla: 9 });   // { A, B, C, D } en hex
```

En el navegador, sin módulos: `<script src="dist/siluetas-ancestrales.js">` expone `window.SiluetasAncestrales` con las mismas funciones.

### Referencia de la API

Todo sale de `src/index.js` (y, empaquetado, de `window.SiluetasAncestrales` en `dist/`).

| Exportación | Qué hace |
|---|---|
| `generarSVG(opciones)` | el SVG (texto) de una persona; con `ropaNueva` o `estilo` viste ropa inventada |
| `generarPersona(opciones)` | la descripción (JSON simple) de una persona del catálogo; ver las opciones abajo |
| `generarPersonaConRopaNueva(opciones)` | lo mismo, con ropa inventada por `generarRopaNueva` en lugar de un atuendo |
| `renderizar(persona, { detalle, fondo, contorno, compacto, vista })` | dibuja una persona ya descrita |
| `generarRopaNueva({ semilla, sexo, estilo, esquema, paleta })` | inventa prendas combinando plantillas; devuelve `{ prendas, paleta, nombre }` |
| `generarPaleta({ esquema, semilla, base })` | una paleta `{ A, B, C, D }` según un esquema de color |
| `buscarAtuendos({ region, regiones, prefijos, anio, epoca, sexo, clase, edad })` | los atuendos que cumplen los filtros (con `edad`, solo los de esa edad) |
| `generarFamilia(opciones)`, `nombreDeRuta(ruta)`, `GENERACIONES_MIN`, `GENERACIONES_MAX` | el árbol de ascendencia (ver «Árbol de ascendencia») y el nombre de cada lugar (`'pm'` es «Abuela paterna») |
| `generarHoja(opciones)`, `PERSONAS_MIN`, `PERSONAS_MAX`, `COLUMNAS_MIN`, `COLUMNAS_MAX` | la hoja de contacto: varias siluetas en un SVG (ver «Hoja de contacto») |
| `textoDeAnio(anio)` | el año como se lee: `-300` es «300 a. C.» |
| `listarCatalogo()`, `listarRegiones()` | cuántas entradas tiene cada parte del catálogo y las regiones con su nombre |
| `tintesDelAnio(ids, anio)` | los tintes de una lista que ya existían ese año; si ninguno, los más parecidos de su familia, con `sustituye` |
| `edadesDe(atuendo)` | `[mínima, máxima]` de edades de un atuendo (las que declara, desde 16 si lleva una prenda de adulto, o 2 a 100) |
| `distribucionColor`, `catalogoColores`, `perfilDe`, `PERFILES` | el catálogo de colores de cada prenda y la probabilidad de cada color (ver «Catálogo de colores por prenda») |
| `muestrearColor`, `muestrearColorLibre` | eligen un color de una prenda según esa probabilidad (el segundo, para cualquier prenda suelta) |
| `poseAleatoria(azar, intensidad, perfil)`, `POSE_FIRME`, `POSTURAS`, `CORPULENCIAS` | las poses (casual, firme, infantil, mayor) y las complexiones y posturas con nombre |
| `ATUENDOS`, `PRENDAS`, `ETNIAS`, `TINTES`, `TINTES_POR_ID`, `PIELES`, `CABELLOS`, `REGIONES`, `PEINADOS`, `BARBAS`, `TOCADOS`, `PATRONES_ID` | los datos del catálogo, para listarlos o armar una interfaz |

### Opciones de `generarPersona` / `generarSVG`

| Opción | Qué hace |
|---|---|
| `semilla` | número o texto; fija todo lo que no pidas |
| `atuendo` | id de `datos/catalogo/atuendos/index.js`; si falta se elige uno con `region`, `anio`, `sexo` y `clase` (si no hay coincidencia exacta se afloja un filtro a la vez) |
| `etnia` | id, lista (`['mapuche','espanol']`), texto con comas o `{id: peso}`; `--listar etnias`. **Estima** todo lo que no des a mano: región y atuendo, piel, cabello, peinado, barba, complexión y estatura (ver abajo) |
| `anio` | año (negativo = antes de nuestra era): filtra atuendos por época y tintes por disponibilidad, y ajusta un poco la estatura |
| `pose` | `casual` (por defecto, distinta con cada semilla), `'firme'` (simétrica, como las primeras versiones), `'infantil'` (pies abiertos, sin cargar el peso, brazos separados), `'mayor'` (carga el peso en una pierna, brazos pegados, a veces una mano en el pecho), `'segun-edad'` (la infantil hasta los 12 años, la de mayor desde los 65 y la casual en medio) o un objeto parcial para fijar partes: `{ brazoLibre: 'abajo'\|'cintura'\|'bolsillo'\|'pecho'\|'espalda'\|'menton'\|'visera'\|'extendido' (la mano en el mentón, de visera sobre la frente o con la palma abierta a un lado), manos: 'juntas'\|'plegaria'\|'cruzados'\|'jarras'\|'espalda'\|'muneca'\|'pecho'\|'abiertas'\|'pensativo' (los dos brazos: al frente, en las caderas, a la espalda, una mano sujetando la otra muñeca, las dos en el pecho, abiertos a los lados, o una mano en el mentón y el otro brazo cruzado; solo sin saludo), saludoEstilo: 'alto'\|'medio'\|'bajo'\|'inclinado' (cómo levanta la mano el saludo), carga: -1\|0\|1 (la pierna que carga el peso, vista de frente), cabeza: grados, inclinacion: grados, abre: 0,85 a 1,5 (apertura de los pies), giro: grados de los pies, saludo: { codo, antebrazo, mano } }`; la pose casual sale en `persona.cuerpo.pose` |
| `vestir` | lista de ids de prenda o `{ ranura: id }`: viste prenda por prenda (ver «Vestir prenda por prenda») |
| `vista` | `'frente'` (por defecto) o `'espalda'` (ver «Vista de espalda») |
| `contorno` | `'ninguno'` (por defecto: sin bordes) o `'suave'` (un borde fino y tenue, por si se prefiere) |
| `saludo` | `derecha` (por defecto), `izquierda`, `ambas` (las dos manos en alto) o `ninguno`: la mano levantada es la de la persona; de frente, la derecha queda a la izquierda de quien mira |
| `sexo` (`f`/`m`), `edad` (2–100), `corpulencia` (`delgada`, `media`, `robusta`, `corpulenta` o un número), `altura` (cm), `postura` (`firme`, `relajada`, `abierta`) | cuerpo; los niños tienen otras proporciones |
| `piel`, `cabello` | id del catálogo o `#rrggbb` |
| `barba`, `peinado`, `tocado`, `calzado` | ids para forzarlos |
| `paleta` | `{A,B,C,D}`: principal, secundario, ribete y detalle de todo el atuendo; las letras que falten salen del atuendo |
| `variacion` | 0 a 1: cuánto se varían holguras, vuelos y pliegues respecto al catálogo |
| `detalle` | `minimo` (plano, sin degradados ni sombras), `medio` (degradados y sombras proyectadas), `alto` (más contraste y luz) |
| `rasgos` | `true` insinúa ojos, cejas, nariz y boca |
| `fondo`, `compacto` | color de fondo (`#rrggbb`; sin él o con `'ninguno'`, transparente) y `true` para un SVG un 8 % más liviano (coordenadas con un decimal) |
| `ropaNueva`, `estilo`, `esquema` | ropa inventada (`sobrio`, `trabajo`, `festivo`, `ceremonial`) con un esquema de color (`analogo`, `complementario`, `triada`, `monocromo`, `tierra`, `festivo`) |

## Árbol de ascendencia

`generarFamilia` dibuja en un solo SVG a una persona y a sus padres, abuelos y bisabuelos (1 a 4 generaciones, hasta 15 figuras), cada uno con la ropa y los rasgos de su pueblo y de su época. Los nacimientos son coherentes: el padre nace unos 30 años antes que su hijo y la madre unos 26 (con variación), y cada ancestro se retrata a los 35 años, en su propio año.

```js
import { generarFamilia } from './src/index.js';
const f = generarFamilia({
  semilla: 4, generaciones: 3, anio: 1985, edad: 30, sexo: 'f',
  linaje: { etnia: 'mapuche,espanol', padre: { etnia: 'espanol', padre: { etnia: 'vasco' } }, madre: { etnia: 'mapuche' } },
});
f.svg;       // el árbol
f.personas;  // [{ ruta: '', 'p', 'pm'…, rol, generacion, sexo, edad, anio, nacimiento, etnia, persona }]
```

`ruta` es la cadena de `p` (padre) y `m` (madre) desde la persona: `pm` es la abuela paterna. En `linaje` cada nodo admite `etnia`, `nombre`, `padre` y `madre`; el ancestro que falta hereda la etnia de su hijo. `saludo` y `detalle` valen para todos. Desde la línea de comandos: `node bin/generar.js --familia --generaciones 3 --anio 1985 --linaje linaje.json -o familia.svg`. Ejemplo: [`ejemplos/familia-mapuche-espanol-vasco.svg`](ejemplos/familia-mapuche-espanol-vasco.svg).

Es una ilustración de un linaje **probable**: el pueblo, la ropa y los rasgos salen de las estimaciones del catálogo (con su confianza), no de datos de personas reales.

## Hoja de contacto

`generarHoja` junta varias siluetas en una rejilla dentro de un solo SVG, cada una con el nombre de su atuendo, y su sexo y edad al pie. Sirve para ver de un vistazo qué sale con unas mismas opciones o para comparar atuendos.

```js
import { generarHoja } from './src/index.js';

// 12 personas de los Andes hacia 1500, cada una con su semilla ('7:1', '7:2'…)
const h = generarHoja({ semilla: 7, personas: 12, comun: { region: 'andes', anio: 1500 } });
h.svg;       // la hoja
h.personas;  // [{ indice, persona }]: lo mismo que devuelve generarPersona
h.columnas;  // 5 (la rejilla sale algo más ancha que alta si no pides `columnas`)

// o con una lista: cada objeto pisa lo que traiga `comun`
generarHoja({ columnas: 3, personas: [{ atuendo: 'huaso' }, { region: 'roma', anio: 100, edad: 8 }, { etnia: 'maori', sexo: 'f' }] });
```

Con `agrupar` las figuras se juntan por región o por época, con el nombre de cada grupo encima. Los grupos chicos comparten fila:

```js
const g = generarHoja({ personas: 20, agrupar: 'region' });   // o 'epoca'
g.grupos;    // [{ titulo: 'Roma', indices: [3, 11] }, …]: qué figuras cayeron en cada grupo
```

La época es la del `anio` que pidas; sin año, la de mediados del traje (`persona.anioRopa`), así que un traje que se usó durante muchos siglos cae en uno intermedio. Los cortes (hasta el 499, 500 a 1499, XVI y XVII, XVIII, XIX, XX en adelante) solo sirven para rotular. Lo vestido prenda por prenda va al final, en «Vestuario a medida».

Las opciones son `semilla`, `personas` (un entero de 1 a 60, o una lista de objetos con las opciones de `generarPersona`), `comun`, `columnas` (1 a 12), `titulo`, `etiquetas` (`false` quita los rótulos de las figuras), `agrupar` (`'region'` o `'epoca'`), `detalle` (`'minimo'` por defecto, para que pese poco) y `compacto` (`true`: un SVG algo más liviano). Desde la línea de comandos: `node bin/generar.js --hoja --cantidad 12 --columnas 4 --region andes --anio 1500 -o hoja.svg` (y `--agrupar region|epoca`). Para un PNG o un PDF, `node bin/exportar.js hoja.svg hoja.png`. Los ejemplos guardados son [`ejemplos/hoja-de-contacto.svg`](ejemplos/hoja-de-contacto.svg) y [`ejemplos/hoja-por-epoca.svg`](ejemplos/hoja-por-epoca.svg).

## Vista de espalda

`vista: 'espalda'` (o `--vista espalda`) dibuja a la persona por detrás. La silueta de un cuerpo visto por detrás es la del frente reflejada, así que la figura sale **reflejada** (la mano derecha que saluda queda a la derecha de quien mira) con la luz siempre desde la izquierda. Los brazos también se ven como por detrás: las manos que están delante del cuerpo (juntas, cruzadas, en el pecho o en el mentón) no se ven, y las de `manos: 'espalda'` sí. Cambia lo que se ve: el rostro desaparece bajo el pelo (la persona calva deja ver la piel), no hay barba, el pelo largo cae sobre la ropa, y las prendas pierden lo que solo existe por delante: botones, bolsillos del pecho, cordones, cruces, escotes en V o cuadrados (por detrás son redondos), collares y adornos de pecho, delantales y cintas de frente. Es una primera versión: no modela el nudo del obi, los lazos ni los dobleces propios de la espalda, y los tocados con adornos de frente (diademas) los muestran igual. Una persona de frente y la misma de espalda pueden ir en la misma página: no comparten ids.

## Vestir prenda por prenda

Además de elegir un atuendo completo, se puede **armar el vestuario eligiendo cada prenda**: `vestir` recibe una lista de ids (o `{ ranura: id }`), y los colores salen del catálogo de cada prenda, con su probabilidad.

```bash
node bin/generar.js --vestir vestido-sirena,estola,tacones,perlas --sexo f --tocado pamela --peinado ondas -o gala.svg
node bin/generar.js --listar prendas     # id, ranura y nombre de las 480+ prendas
node bin/generar.js --listar peinados    # también: barbas, tocados
```

```js
generarSVG({ sexo: 'm', vestir: { torso: 'polo', inferior: 'pantalon-pliegues', calzado: 'zapatos-oxford' }, tocado: 'canotier' });
```

La galería tiene un modo «Vestuario a medida» con un selector por ranura (torso, pantalón o falda, chaqueta, capa, faja, cuello, calzado, accesorios) y selectores de peinado, tocado y barba. Si eliges dos prendas de la misma ranura se dibujan superpuestas y `persona.avisos` lo dice; una lista vacía usa el atuendo.

## Tipos de ropa (parámetros de las plantillas)

Cada prenda es una plantilla con parámetros; estas son las variantes que se combinan en el catálogo (y que puedes usar al agregar prendas):

| Tipo | Variantes |
|---|---|
| Escotes (`escote`) | `redondo`, `v`, `cuadrado`, `barco`, `alto`, `ojal`, y sin hombro: `tirantes`, `corazon`, `halter`, `asimetrico` (con `lado`) |
| Mangas (`manga`) | `sin`, `cap`, `corta`, `codo`, `tres-cuartos`, `larga`, `ajustada`, `larga-mano`, `ancha`, `campana`, `pagoda`, `globo`, `abullonada`, `farol`, `kimono` |
| Forma del vestido o la falda (`forma`) | `campana` (por defecto), `sirena`, `trapecio`, `globo`, `tubo`; además `vuelo`, `volantes`, `pliegues`, `abertura` (`frente`, `lado`) y bajos `recto`, `curvo`, `ondulado`, `dentado`, `pico` |
| Adornos de torso | `capucha`, `cuelloCamisa`, `bolsillos` (`pecho`, `cadera`, `canguro`, `ambos`), `pieles` (`cuello`, `puños`, `bajo`, `todo`), `cinturon`, `cordones` (corsé), `botones`, `bandas`, `bordadoPecho`, `ribeteBajo` |
| Pantalones (`ancho`) | `ajustado`, `pitillo`, `tubo`, `recto`, `amplio`, `palazzo`, `bombacho`, `jodhpur`, `campana`; cintura `baja`, `natural`, `alta`; `bolsillos` (`cargo`, `jean`, `pliegues`) |
| Cuellos (`tipo`) | `collar`, `gargantilla`, `cuentas-largas`, `pectoral`, `gorguera`, `alto`, `bufanda`, `lazo`, `corbata`, `piel`, `esclavina`, `chalina`, `triangulo`, `babero` |
| Calzado (`tipo`) | `descalzo`, `sandalias`, `sandalia-romana`, `chancletas`, `zapatos`, `oxford`, `tacones`, `mocasines`, `zuecos`, `zapatillas`, `botines`, `botas`, `botas-altas`, `polainas` |
| Otras plantillas | `mono` (torso y pantalón de una pieza), `poncho`, `drapeado`, `capa`, `chal`, `delantal`, `faja`, `accesorio` (brazaletes, bolso, tirantes) |

## Validación y errores

Las opciones se comprueban antes de generar (`src/generador/validacion.js`): un valor mal escrito o fuera de rango lanza un `Error` que dice qué valores hay, en vez de caer en silencio en uno por defecto. Un nombre de opción mal escrito (`sexoo`) también es un error, con una sugerencia. Cubre `sexo`, `edad` (2 a 100), `altura` (70 a 190 cm), `corpulencia`, `postura`, `saludo`, `pose`, `detalle`, `contorno`, `clase`, `anio`, `region`, `piel`, `cabello`, `peinado`, `barba`, `tocado`, `calzado`, `colores`, `variacion`, `estilo`, `esquema`, `paleta`, `vestir`, `fondo` y `semilla` (número o texto). `renderizar`, `generarPaleta`, `generarRopaNueva` y `buscarAtuendos` también rechazan un nombre de opción mal escrito. En `etnia`, un peso 0 excluye a ese pueblo; un peso negativo o no numérico, o todos en 0, es un error.

Al dibujar, `renderizar` también revisa cada prenda contra `src/ropa/tipos.js` (qué parámetros lee cada plantilla y qué valores admite cada uno): `manga: 'larg0'` falla con «¿quisiste decir «larga»?». Si agregas una variante a una plantilla, agrégala en ese archivo; el generador de ropa nueva usa las mismas listas. La CLI imprime `Error: …` y sale con código 2.

## Cómo está hecho

El inventario archivo por archivo (qué hace cada uno, lenguaje y versión, líneas, calidad y marcas) vive en [`manifiesto.tsv`](manifiesto.tsv); abajo quedan las ideas de diseño.

- **El cuerpo se dibuja con curvas suaves** a partir de puntos de referencia (hombro, cintura, cadera, rodilla…), con proporciones por edad, sexo y complexión.
- **Cada prenda se ancla a las medidas del cuerpo**, así que la misma túnica sirve para un niño y para un anciano corpulento. Las plantillas están en `src/ropa/plantillas/`, una por archivo, con lo que comparten en `formas.js` y `medidas.js`.
- **Los datos están aparte del código** (`datos/catalogo/`): prendas, atuendos por región y época con su paleta de tintes, etnias y colores, repartidos en varios archivos por tema; los ayudantes `A`, `E` y `P` y las paletas compartidas están en `constructores.js`.
- **Las opciones y las prendas se validan** antes de dibujar (`src/generador/validacion.js` y `src/ropa/tipos.js`) y lanzan un error claro si algo no vale.
- **El SVG reutiliza cada forma con `<use>`** y todos los `id` de una figura llevan un prefijo propio, así que se pueden poner varias figuras en una misma página sin que choquen. No lleva scripts, imágenes ni enlaces externos.

### Estructura de carpetas

Cada tipo de archivo vive en su carpeta:

| Carpeta | Qué hay | ¿Se edita a mano? |
|---|---|---|
| `src/` | el código: `nucleo/` (azar, color, trazos, números, texto, patrones), `figura/` (cuerpo, cabeza y espalda), `ropa/` (plantillas de prendas y sus tipos), `dibujo/` (el SVG), `generador/` (de las opciones a la persona), `familia/` y `cobertura.js` | sí |
| `datos/catalogo/` | datos estáticos en JavaScript: `atuendos/`, `prendas/`, `etnias/` y `colores/` (tintes, pieles, cabellos y perfiles), más los ayudantes `constructores.js` | sí |
| `datos/*.json` | datos estáticos en JSON: `paises-regiones.json` (cobertura por país) y `ejemplos.json` (la lista de ejemplos) | sí |
| `dist/`, `ejemplos/` | lo generado por `bin/construir.js` (el paquete de un solo archivo y los SVG de ejemplo) | no: se regenera |
| `bin/` | los programas de línea de comandos | sí |
| `pruebas/` | las pruebas (`node --test`), por tema: `catalogo/`, `generador/`, `figura/`, `dibujo/` y `entrega/` (CLI, paquete, páginas y documentos); `ayuda.js`, lo que comparten | sí |
| `docs/` | guías y propuestas | sí |
| `despliegue/` | el script que publica la galería en un VPS (simula por defecto; ver [`00-LEEME.md`](00-LEEME.md)) | sí |
| `galeria.html`, `prendas.html` | las páginas, que cargan `dist/` desde el disco | sí |
| `galeria/` | los scripts de la galería, uno por tarea (clásicos, sin `import`, para que la página abra desde el disco) | sí |
| `manifiesto.tsv` | el inventario de archivos, que escribe el script común del repo | no: se regenera |

### Manifiesto de archivos

`manifiesto.tsv` tiene una fila por archivo versionado de la carpeta (menos él mismo), con cabecera y separado por tabuladores. Lo escribe el script común del repo: desde la raíz, `python3 .github/scripts/manifiesto.py siluetas-ancestrales` (y `--comprobar` verifica que esté al día).

| Columna | Qué es |
|---|---|
| `archivo`, `descripcion` | ruta desde esta carpeta y qué hace; la descripción la escribe una persona y el script la conserva al regenerar |
| `lineas`, `lineas_codigo` | líneas totales y líneas de código (sin comentarios ni vacías) |
| `lenguaje`, `version` | lenguaje y versión que declara el proyecto (aquí, Node ≥22) |
| `calidad`, `marcas` | nota de 0 a 100 solo para el código y los emojis que la explican; la fórmula y la leyenda están en `.github/scripts/manifiesto/calidad.py` |
| `comentarios`, `datos_en_duro`, `emojis` | si tiene comentarios, si trae datos escritos en duro y los emojis que contiene |
| `pruebas` | qué prueba lo nombra |

La CI lo comprueba con `--comprobar`: al cambiar archivos, regenéralo y commitea lo que cambie.

### Catálogo de colores por prenda y probabilidad de cada color

Cada prenda tiene su propio conjunto de colores posibles, cada uno con su **porcentaje**: los jeans solo salen en azules y grises, la camisa blanca casi siempre es blanca, el calzado va en cueros y negros, el vestido de novia en blancos y marfiles. Los porcentajes suman 100 por prenda y papel de color (`principal`, `secundario`, `ribete`, `detalle`).

```bash
node bin/generar.js --colores pantalon-vaquero            # azul denim 40 %, denim oscuro 25 %, denim claro 18 %…
node bin/generar.js --colores pantalon-vaquero --anio 1880  # solo los tintes que existían: azul denim 61,5 %, denim oscuro 38,5 %
node bin/generar.js --listar colores                      # los tres colores más probables de cada prenda
```

```js
import { distribucionColor, catalogoColores, generarPersona } from './src/index.js';
distribucionColor('pantalon-vaquero', 'principal', { anio: 1950 });   // [{ id, nombre, hex, pct, origen }, …]
catalogoColores('camisa-blanca');                                      // todos los papeles de color con datos
generarPersona({ atuendo: 'eeuu-vaquero' }).coloresPrendas;            // qué color salió en cada prenda y con qué probabilidad
```

De dónde salen los porcentajes:

- **Perfil propio** (`origen: "perfil …"`): la prenda tiene colores y pesos propios (`datos/catalogo/colores/perfiles.js`: `PERFILES` y las asignaciones por prenda). Es el caso de la ropa moderna y de las prendas universales (camisas, calzado, joyas, uniformes…). Los pesos son una **estimación razonada, no una estadística medida**: sirven para que la ropa se vea verosímil y para poder ver y cambiar con qué frecuencia sale cada color.
- **Atuendo** (`origen: "atuendo"`): las prendas propias de una cultura (el chamal mapuche, el kimono…) toman el color de la paleta del atuendo donde aparecen; su porcentaje se calcula con lo que el generador hace de verdad (el reparto entre los atuendos que la llevan y, dentro de cada uno, entre los tintes de su letra de la paleta).
- **Época:** con `anio` se descartan los tintes que no existían (el denim es posterior a 1873; las anilinas, a 1856).
- **Coherencia con el atuendo:** al elegir, los tintes que la paleta del atuendo ya usa pesan 2,5 veces más; el `pct` informado es el del catálogo, sin ese refuerzo.
- `colores: 'atuendo'` en las opciones (o `--colores-modo atuendo`) usa solo la paleta del atuendo; si das una `paleta` propia, tampoco se usan los perfiles.

### Cómo se estima a partir de la etnia

`datos/catalogo/etnias/index.js` guarda, por pueblo o cultura: de qué regiones salen sus atuendos, el rango de tonos de piel, la distribución de colores de cabello, peinados habituales, frecuencia de barba, estatura media (mujer y hombre) y complexión. Con `etnia`:

- **Atuendo:** se busca en las regiones de esa etnia, para el `anio`, el `sexo` y la `clase`. Si no hay uno exacto se afloja un filtro a la vez (clase, año, pueblo, región) y **se avisa** en `persona.avisos`.
- **Piel y cabello:** se sortea dentro del rango de la etnia, con variación individual, y el cabello encanece con la edad.
- **Estatura:** media de la etnia y el sexo, ajustada por la edad (los niños son más bajos) y por la época (algo menor antes de 1800), con variación individual.
- **Mezcla:** con varias etnias la piel es el promedio ponderado, el cabello se sortea con los pesos de todas y la **primera manda en la ropa**.
- **Lo que des a mano manda:** `piel`, `cabello`, `altura`, `corpulencia`, `region`, `atuendo`… no se tocan, y `persona.estimaciones` solo cuenta lo que sí se estimó.

Son **promedios aproximados de poblaciones, no reglas sobre una persona**, y «etnia» aquí es cultura de origen, no una categoría biológica. Los pueblos que el catálogo no cubre con trajes propios (por ejemplo los afrodescendientes de las Américas) usan los más cercanos y lo dicen en `nota` o en los avisos.

### Agregar ropa

1. Una prenda nueva: una línea en `datos/catalogo/prendas/*.js` con la plantilla, sus parámetros y los papeles de color (`A` principal, `B` secundario, `C` ribete, `D` detalle). Para darle colores y porcentajes propios, agrégala a un grupo de `datos/catalogo/colores/perfiles.js` (o crea un perfil nuevo); si no, tomará el color del atuendo.
2. Un atuendo nuevo: una entrada en `datos/catalogo/atuendos/` (un archivo nuevo sumado a la lista de `index.js`, o `base.js`) con región, años, sexo, clase, prendas y los tintes posibles de cada letra de la paleta.
3. Una plantilla nueva (otra forma de prenda): un archivo en `src/ropa/plantillas/` con una función que devuelva `{ atras, partes, detalles }`, agregada a `PLANTILLAS` en `src/ropa/plantillas/index.js`.

Después corre las pruebas y `node bin/construir.js`. La guía paso a paso, con ejemplos de cada tipo de dato y la lista de errores frecuentes, está en [`docs/agregar-datos.md`](docs/agregar-datos.md).

## Cobertura por país

`node bin/cobertura.js` cruza la prioridad genealógica de cada país (`../Listado-paises/priorizacion.csv`) con lo que el catálogo trae para él y dice dónde faltan pueblos: ordena los países por prioridad y los marca 🟢 (ropa **propia** de mujer y de hombre en casi todas las décadas de 1700 a 1950), 🟡 (solo ropa **genérica** de su región, o propia incompleta) o 🔴 (ni siquiera genérica). «Propia» es la ropa hecha para el pueblo (su nombre está en el atuendo); «genérica», la de la región, que sirve a muchos pueblos (por ejemplo, Luxemburgo o Malta usan «Europa rural»). Opciones: `--estado amarillo`, `--todos` (incluye los excluidos), `--desde` y `--hasta`, `--csv ruta` y `-o archivo.md`.

El mapeo de cada país a sus regiones y etnias está en [`datos/paises-regiones.json`](datos/paises-regiones.json): es **aproximado y editable**, una guía para decidir qué agregar y no un dato demográfico. Una prueba exige que todo país del CSV esté ahí.

## Pruebas

```bash
cd siluetas-ancestrales
node --test 'pruebas/**/*.test.js'     # catálogo, SVG, generador y paquete
node bin/construir.js --comprobar   # dist/ y ejemplos/ al día con src/
node bin/construir.js               # regenera dist/ y ejemplos/ tras cambiar src/
```

Las pruebas revisan que cada tipo de ropa nuevo (escotes, mangas, formas, bolsillos, capuchas, pantalones, calzado) haga lo que dice, que `vestir` use los colores de cada prenda, que la deformación de la pose (hombros y columna) deje quietos los pies y las caderas y que todas las rutas usen solo comandos absolutos; que no haya bordes por defecto, que los degradados y las sombras estén en cada nivel de detalle, que los `id` no choquen entre figuras, que la pose varíe con la semilla y se mantenga en rangos naturales (mano en la cintura sobre la cadera, pierna libre más abierta, pose firme simétrica); que todo el catálogo de colores sume 100 % por prenda, que los jeans solo salgan en azules y grises, que el filtro por año quite los tintes que no existían, que el muestreo siga los porcentajes (4000 muestras) y que ninguna prenda quede sin usar; que cada etnia tenga datos válidos y que las estimaciones sigan a la etnia (estatura, piel, cabello), a la edad y al año, y avisen cuando el atuendo sea de otra región; que la mano en saludo quede del lado y a la altura correctos para todos los atuendos; que cada atuendo apunte a prendas, tintes y peinados que existen; que **todo atuendo** se dibuje bien a seis edades y complexiones (SVG bien formado, sin `NaN`, sin scripts ni referencias externas, rellenos definidos); que la misma semilla dé el mismo SVG; que los filtros se respeten; que la ropa nueva sea válida y variada; y que `dist/` dé exactamente lo mismo que `src/`.

## Ropa por edad

Un atuendo puede declarar `edades: [mínima, máxima]`. Hay 96 atuendos infantiles (2 a 12 años), un niño y una niña por cada una de 46 regiones (Asia oriental y el mundo germano tienen dos pares: coreano y japonés, vikingo y celta): del mundo antiguo, Egipto, Mesopotamia, Grecia, Roma y Bizancio a la Europa medieval, moderna y del siglo XIX, el mundo vikingo y eslavo, el Cáucaso, Asia central, el Himalaya, Corea, Japón, el Sudeste Asiático y el sur de Asia (con sus ramas regionales), Medio Oriente, el Magreb, el Sahel, el Nilo, el Cuerno de África, África occidental, oriental y austral, Oceanía, Polinesia, Rapa Nui, el Ártico, Siberia, Mesoamérica, México, el Caribe, la Amazonia, los Andes, el campo chileno, los mapuches, la Patagonia, el Río de la Plata, la Hispanoamérica colonial y Norteamérica y Latinoamérica modernas. Hasta los 12 años `buscarAtuendos({ edad })` y `generarPersona` prefieren el traje infantil de la región si existe; si no, sale uno de adulto **sin** prendas solo de adulto (armadura, toga, hábito, sotana, frac, traje de novia…), que valen desde los 16 años. Ocho pueblos cuyas regiones mezclan épocas (`espanol`, `europeo-occidental`, `europeo-mediterraneo`, `criollo-chileno`, `mestizo-latinoamericano`, `afrodescendiente`, `europeo-del-norte` y `celta`) tienen una época por defecto, el campo `epoca` de la etnia: se usa a cualquier edad si no pides año, región ni atuendo, y `--avisos` la dice. Con una etnia, el niño y la persona mayor llevan el traje de su edad de ese pueblo si lo hay (`maori`, `sami`, `mapuche`…); si no, el de la región, o el de adulto de su pueblo cuando la etnia tiene trajes propios. Son trajes genéricos de confianza baja. Desde los 65 años pasa lo mismo con los 96 atuendos de personas mayores (`datos/catalogo/atuendos/mayores.js`: ropa más cubierta y sobria, con chal, chaleco o manto, en las mismas regiones que los infantiles); un adulto de 64 o menos no los recibe.

## Confianza y revisión (para uso antropológico)

Cada atuendo y cada etnia trae un nivel de **confianza**: `media` es una aproximación razonable de un traje o un pueblo conocido; `baja` es una imagen genérica o muy simplificada (por ejemplo los pueblos amazónicos, los himba, los aborígenes australianos o los taínos, de los que el catálogo no tiene un traje concreto o las fuentes son escasas). Ninguno está marcado `alta`: nada de esto reemplaza una fuente primaria.

- `persona.confianza` es la menor de las del atuendo y las etnias; `persona.notas` trae las advertencias propias de cada entrada (por ejemplo que no se reproduce la pintura corporal himba ni el tā moko maorí). La galería las muestra.
- `node bin/generar.js --listar auditoria` lista todo lo marcado `baja`, para revisarlo con fuentes del propio pueblo o con sus miembros antes de publicar.
- `node bin/generar.js --listar etnias` y `--listar atuendos` incluyen la confianza.
- **Fuentes:** cada entrada puede llevar `fuente` (en `extra` de `A(...)` y en los datos de `E(...)`): la referencia que respalda ese traje o ese pueblo. `persona.fuentes` la devuelve y `--listar fuentes` muestra la de cada etnia y atuendo, o «(sin fuente)». Hoy casi ninguna entrada la tiene: no se inventan. Una entrada solo puede subir a confianza `alta` si trae `fuente` (lo comprueba una prueba).
- **Tintes de otra época:** si el tinte de la paleta de un atuendo no existía en el año pedido (por ejemplo, la granza después de 1870), se usa el más parecido de su familia que sí existía y `persona.avisos` lo dice.

Para un proyecto de genealogía conviene tratar la etnia como una **pista estadística** y no como un dato de la persona: sirve para ilustrar un linaje probable.

## Límites, dicho con honestidad

- Es **ilustración histórica aproximada**, no un estudio de indumentaria: las épocas son anchas y los trajes duraron más que las fechas. Los tintes traen época y costo para no vestir a un campesino medieval de púrpura de Tiro, pero no son una tesis.
- Algunas prendas son una **simplificación de forma** (por ejemplo la toga, el sari o el kimono se resuelven con plantillas generales de manto, falda y túnica cruzada).
- Los atuendos de pueblos vivos o con comunidades vivas (mapuche, selk'nam, rapanui, maasái, pueblos de las llanuras, maoríes, aborígenes australianos, himba, wixárika…) son una representación genérica; antes de usarlos en algo publicado conviene revisarlos con personas de esos pueblos o con fuentes de su propia mano. Los objetos y adornos ceremoniales o de rango (por ejemplo los tocados de plumas) se usan aquí como elementos de ilustración y no sustituyen su significado.
- No hay siluetas de pueblos de los que no existan trajes en el catálogo: si una etnia no tiene atuendo propio para el año pedido, el generador usa el más cercano y lo avisa en `persona.avisos`.
- Solo vistas de frente y de espalda, de pie. La pose casual varía lo que se puede ver de frente (inclinación, apoyo, brazo libre) y hay gestos fijos que se piden con `pose` (mano en el pecho, en el mentón o de visera, manos juntas, brazos cruzados o abiertos…; la pose casual no los sortea), pero no hay giros de torso, sentados ni perfiles (vista lateral: hay un plan en [`docs/vista-lateral.md`](docs/vista-lateral.md)).
- La **etnia** es una estimación estadística: sirve para ilustrar un linaje probable, no para afirmar cómo era una persona concreta.

## Pendientes

Por prioridad (de mayor a menor):

1. **Referencias `fuente` reales** en atuendos y etnias: hoy no se inventa ninguna. Las pone una persona, cuando las tenga.
2. **Vista lateral**: solo hay plan, sin código (ver [`docs/vista-lateral.md`](docs/vista-lateral.md)).
3. **Más profundidad por país**: todos los países no excluidos tienen ya ropa propia de mujer y de hombre (`node bin/cobertura.js`), pero en muchos es un solo traje de cada uno.
4. **Más trajes infantiles y de personas mayores.** Todas las regiones ya tienen trajes infantiles y de personas mayores; falta afinarlos por época y por pueblo dentro de cada región.
