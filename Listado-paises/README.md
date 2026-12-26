# Listado de países

Tabla de 208 países y territorios con características básicas y dos juegos de índices propios:

- **Genealogía:** qué tanto le interesa la genealogía a cada país (IG) y qué tan bueno es para
  nosotros operar ahí (IO). Cada país lleva un comentario que explica sus puntajes.
- **Etiquetador POS** (partes del discurso): los mismos dos conceptos, aplicados a un
  etiquetador gramatical: qué tanto interés lector hay en la lengua del país (IL) y qué tan
  viable es construir o usar un etiquetador ahí (IP), medido por las palabras anotadas que
  existen en cada lengua.

Además estima la **población histórica acumulada**: cuántas personas han nacido en cada país
desde la prehistoria.

**Para consultarla:** abre `vista.html` en un navegador (mapa coloreado por prioridad, filtros y
tabla ordenable), o usa `priorizacion.csv` desde otro programa. Las tablas en Markdown
(`informes/tabla_genealogia.md` e `informes/tabla_pos.md`) tienen todas las columnas. En la vista se puede elegir el
escenario de ranking (los mismos de `informes/escenarios.md`) y ver solo los países cuyo índice se aparta
de lo que predicen sus datos («≠ datos», ver «Sugerencias desde los datos»). Para usarla desde código, `exportes/paises.json` y `exportes/paises.sql`.

## Resumen

Cifras que cambian con los datos. Las escribe `generar_tabla.py` y `--comprobar` falla si no
están al día, así que el resto del README las remite aquí en vez de repetirlas.

<!-- resumen: lo escribe generar_tabla.py; no editar a mano -->
- **Filas:** 208 (193 estados, 12 territorios y 3 entidades disputadas).
- **Excluidos de genealogía** (IO ≤ 1): 23: Afganistán, Bielorrusia, Burkina Faso, Corea del Norte, Cuba, Eritrea, Haití, Irán, Libia, Malí, Myanmar, Níger, Palestina, República Centroafricana, República Democrática del Congo, Rusia, Siria, Somalia, Sudán, Sudán del Sur, Turkmenistán, Venezuela y Yemen. Con IO ≤ 2 serían 54.
- **Excluidos del etiquetador POS:** 6: Myanmar, República Centroafricana, República Democrática del Congo, Somalia, Sudán del Sur y Turkmenistán. Otros 32 no tienen corpus anotado en su lengua local y siguen dentro, con prioridad baja.
- **IP de la mejor lengua**, países por nivel: 5: 181, 4: 16, 3: 7, 2: 1, 1: 3.
- **IP local**, países por nivel: 5: 107, 4: 24, 3: 30, 2: 9, 1: 38.
- **Lenguas por nivel:** 5: 21, 4: 27, 3: 34, 2: 13, 1: 68.
- **Corrupción mediana por IO** (100 = sin corrupción): IO 1: 16.5; IO 2: 26; IO 3: 38; IO 4: 56; IO 5: 77.
<!-- fin del resumen -->

## Archivos

```
Listado-paises/
├── README.md, vista.html           la documentación y la vista web (salida generada)
├── paises.csv                      los datos de cada país y los índices IG e IO (fuente de verdad)
├── codigos_iso.csv                 código alfa-2 de cada país y su alfa-3
├── priorizacion.csv                una fila por país con las dos prioridades (para otros programas)
├── generar_tabla.py, preparar_*.py, historia_poblacion.py, descargar_fuentes.py
│                                   los scripts que se corren (ver abajo)
├── pruebas/, pruebas_navegador.py  las pruebas (un módulo por tema) y la de la vista en Chromium
├── listado/                        los módulos que usan los scripts, por tema: rutas.py, comun.py,
│                                   niveles.py y los paquetes descarga/, lenguas/, mapa/,
│                                   poblacion/, preparacion/, sugerencias/ y tablas/
├── datos/
│   ├── estaticos/                  lo que se decide a mano o casi no cambia
│   │                               (paises_pos.csv, niveles_lenguas.csv, fuentes.sha256)
│   └── generados/                  lo que escriben los scripts y se rehace
│                                   (poblacion_larga.csv, natalidad.csv, ajuste_america.csv,
│                                   datos_detalle.csv, poblacion_historica_detalle.csv, mapa_paises.csv)
├── plantillas/                     la plantilla de la vista: vista_plantilla.html (estructura),
│                                   estilos.css y el script por partes (datos.js, formato.js, modos.js,
│                                   mapa.js, tabla.js y comportamiento.js)
├── informes/                       tablas y resúmenes en Markdown, generados
│                                   (tabla_genealogia.md, tabla_pos.md, escenarios.md,
│                                   sugerencias_indices.md)
├── exportes/                       paises.json y paises.sql, para otros proyectos
└── despliegue/                     desplegar-vps.sh: copia la vista y los exportes a un servidor
```

Quedan en la raíz `paises.csv`, `codigos_iso.csv` y `priorizacion.csv` porque otros proyectos los leen por
esa ruta (`siluetas-ancestrales/` y `mortalidad-historica/`). Todas las rutas del código salen de
`listado/rutas.py`: para mover un archivo, se cambia ahí.

Qué hace cada cosa:

- `paises.csv`: datos generales, una fila por país. Es la fuente de verdad de genealogía.
- `datos/estaticos/paises_pos.csv`: campos del etiquetador POS, unidos a `paises.csv` por `codigo`.
- `datos/estaticos/niveles_lenguas.csv`: cada lengua con sus códigos ISO 639-3, sus palabras
  anotadas, su texto web y su nivel (1 a 5). De ahí salen IP (el máximo de las lenguas de un país) e
  IP local (la primera lengua).
- `generar_tabla.py` (con el paquete `listado/tablas/`: lectura, validación, registros, textos, vista, exportes y `salidas.py`, que los junta): valida
  los CSV y genera las tablas de `informes/`, `priorizacion.csv`, `vista.html` y `exportes/`.
- `priorizacion.csv`: una fila por país con las dos prioridades, si está excluido y por qué.
  Pensado para usarlo desde otro programa.
- `vista.html`: la vista web, generada desde `plantillas/vista_plantilla.html` con los datos y el
  mapa incrustados. Funciona sin servidor; solo las fuentes tipográficas vienen de internet.
- `preparar_lenguas.py`: mide los recursos de cada lengua (ver «Fuentes») y escribe las columnas
  medidas de `niveles_lenguas.csv` y los IP de `paises_pos.csv`.
- `preparar_mapa.py`: proyecta las fronteras de Natural Earth y escribe `mapa_paises.csv`, los
  trazados que usa la vista.
- `preparar_datos.py` (con el paquete `listado/preparacion/`: constantes, serie de población,
  lectores de las fuentes, natalidad y columnas): lee las fuentes de Our World in Data, Gapminder y el Banco Mundial (ver
  «Fuentes») y escribe `poblacion_larga.csv`, `natalidad.csv`, `ajuste_america.csv`,
  `datos_detalle.csv` y las columnas de datos de `paises.csv`.
- `codigos_iso.csv`: código ISO alfa-2 del repositorio y su alfa-3, con el que se cruzan Our World
  in Data, Gapminder y el Banco Mundial (Kosovo es `OWID_KOS`, y `XKX` en el Banco Mundial). Se
  generó con `pycountry` para que los scripts no dependan de él.
- `poblacion_larga.csv`, `natalidad.csv` y `ajuste_america.csv`: datos de entrada de la población
  histórica, generados por `preparar_datos.py` (el último, el factor de Denevan de cada país de
  América, sirve para el escenario sin ajuste de la banda).
- `listado/comun.py`: lectura y escritura de CSV y años de los datos, compartidos por todos los
  scripts. `listado/rutas.py`: dónde está cada archivo.
- `historia_poblacion.py`: calcula los nacidos en la historia de cada país a partir de esos tres
  archivos, y escribe la columna de `paises.csv` y `poblacion_historica_detalle.csv` (cada
  escenario y la banda de incertidumbre).
- el paquete `listado/sugerencias/` y `informes/sugerencias_indices.md`: IG, IO e IL estimados desde los
  datos con una regresión lineal, y la lista de los países cuyo puntaje se aparta mucho de lo
  estimado. Ver «Sugerencias desde los datos».
- `informes/escenarios.md`: el puesto de cada país con la regla vigente y con alternativas (otro
  umbral de exclusión, más peso a un índice), para ver cuánto depende el ranking de esas decisiones.
- `datos_detalle.csv`: año y fuente de cada dato de `paises.csv` (lo escribe `preparar_datos.py`).
  Sirve para los datos que no son del mismo año en todos los países: alfabetización, internet,
  PIB nominal, libertad, democracia y corrupción.
- `descargar_fuentes.py` y `datos/estaticos/fuentes.sha256`: bajan todas las fuentes, fijadas por
  commit, y comprueban su SHA-256; con `--rehacer` corren todos los scripts. Ver «Fuentes».
- `exportes/paises.json` y `exportes/paises.sql` (los escribe `generar_tabla.py` con
  `listado/tablas/exportes.py`, y `--comprobar` los verifica): la tabla completa para usarla desde otros
  proyectos. Cada país trae sus datos, sus índices, la prioridad y la exclusión de la regla vigente,
  sus idiomas y la banda de nacidos. El JSON es `{"paises": [...]}`, con números como números,
  vacíos como `null` y las exclusiones como booleanos. El SQL es para PostgreSQL: recrea la tabla
  `listado_paises` en una transacción, así que se puede cargar de nuevo
  (`psql -f exportes/paises.sql`). La CI lo carga dos veces en el job `postgresql`.
- `pruebas_navegador.py`: abre `vista.html` en Chromium, en escritorio y en móvil, y prueba el
  mapa, la tabla, los filtros, el orden, la búsqueda sin acentos, los escenarios, las marcas
  «≠ datos», el tooltip y volver con «atrás». Las cifras esperadas salen de los CSV. Necesita
  `pip install playwright==1.55.0` y Chromium (variable `CHROMIUM` o `/opt/pw-browsers/chromium`);
  la CI lo corre en el job `navegador`.
- `pruebas/`: pruebas del proyecto. La CI las corre junto con `generar_tabla.py --comprobar`
  (`.github/workflows/pruebas-listado-paises.yml`).

Los archivos de `informes/`, `priorizacion.csv`, `vista.html`, `exportes/` y el bloque «Resumen» de
este README son salida generada — no se editan a mano. Se regeneran con `python3 generar_tabla.py`
(`--comprobar` solo valida que estén al día).

```bash
python3 generar_tabla.py              # valida y regenera las tablas, priorizacion.csv y vista.html
python3 generar_tabla.py --comprobar  # valida y falla si alguna salida no está al día (no escribe)
python3 -m unittest -v pruebas        # pruebas
python3 preparar_datos.py ...         # datos de los países; argumentos en listado/descarga/pasos.py
python3 historia_poblacion.py         # recalcula los nacidos en la historia
python3 preparar_lenguas.py ...       # recursos de cada lengua; ídem
python3 preparar_mapa.py ...          # trazados del mapa; ídem
python3 descargar_fuentes.py --destino /tmp/fuentes --rehacer   # baja todo y rehace los datos
```

Todos los scripts usan solo la biblioteca estándar de Python 3. `generar_tabla.py` se detiene con
un mensaje si una fila está mal: encabezado distinto, índice fuera de 1–5, código, país o lengua repetidos, código que
no coincida entre los archivos, un país sin comentario, un número negativo, no finito o fuera de su rango (los emigrantes,
como el IDH o el internet, no pasan del 100 %), nivel de una lengua que no sale de sus palabras
anotadas, o un IL o IO por encima del tope que fijan sus datos (ver las rúbricas). Los empates de
las tablas se ordenan por nombre sin tener en cuenta los acentos, como la búsqueda de `vista.html`.

## Alcance

193 Estados miembros de la ONU, más Taiwán, Palestina, Kosovo, Hong Kong, Macao y Puerto Rico
(marcados como `territorio` o `entidad disputada`), y nueve territorios con valor genealógico:
Bermudas, Curazao, Gibraltar, Groenlandia, Guernsey, Isla de Man, Islas Feroe, Jersey y Reunión.
Varios tienen registros excelentes y diáspora, pero pocas fuentes publican sus datos: no tienen
IDH ni PIB PPA. No incluye la Ciudad del
Vaticano ni otros territorios menores.

## Columnas de `paises.csv`

| Columna | Qué es |
|---|---|
| `codigo` | Código ISO 3166-1 alfa-2, como en el catálogo de `cobros-ingresos-funnels/`. Kosovo usa `XK`, que no es ISO oficial. |
| `pais` | Nombre en español. |
| `tipo` | `estado`, `territorio` o `entidad disputada`. |
| `region` | África, América, Asia, Europa u Oceanía. Georgia va en Asia, como en la ONU y en Our World in Data, y Chipre en Europa, como en Our World in Data (la ONU lo pone en Asia). |
| `poblacion_millones` | Población de 2024, en millones (con tres decimales por debajo de un millón: 0.185), de Our World in Data (basada en ONU, *World Population Prospects 2024*). Gibraltar, Isla de Man y Puerto Rico, que esa fuente no incluye, usan la del Banco Mundial (`SP.POP.TOTL`). Guernsey, Jersey y Reunión usan la de 2023, la última de la serie histórica de Our World in Data (el año de cada dato está en `datos_detalle.csv`). |
| `poblacion_historica_acumulada` | Personas nacidas en el territorio del país desde el 10 000 a. C., en millones. Es una estimación (ver «Población histórica acumulada»). |
| `idh` | Índice de Desarrollo Humano de **2025**, del PNUD (*Informe sobre Desarrollo Humano 2026*), vía Our World in Data. Vacía donde el PNUD no lo publica: 6 países y los 9 territorios nuevos. |
| `pib_per_capita_usd` | PIB per cápita **nominal** de 2024 en dólares corrientes, del Banco Mundial (`NY.GDP.PCAP.CD`). Si falta 2024, el del último año desde 2021; si no, vacía (ver «Estado de los datos»). |
| `pib_per_capita_ppa_usd` | PIB per cápita en **paridad de poder adquisitivo** de 2023, en dólares internacionales de 2021 (Gapminder, basado en el Banco Mundial). Vacía en Kosovo, Liechtenstein, Macao, Puerto Rico y los 9 territorios nuevos. |
| `alfabetizacion_adultos` | Porcentaje de mayores de 15 años que saben leer y escribir (UNESCO, vía Gapminder), del último año desde 2010. Los 8 que Gapminder no trae (Chequia, Croacia, Guinea Ecuatorial, Hong Kong, Hungría, Kazajistán, Santa Lucía y Tayikistán) usan la que copia el Banco Mundial (`SE.ADT.LITR.ZS`), también de la UNESCO. Vacía en 65: muchos son de ingreso alto, donde la UNESCO no la mide porque es casi universal, pero también faltan otros sin dato desde 2010 (Kenia, Sudán, Yibuti…). |
| `usuarios_internet` | Porcentaje de la población que usa internet (Banco Mundial, `IT.NET.USER.ZS`, vía Gapminder), del último año desde 2020; casi todos son de 2024. Vacía en 21. |
| `emigrantes_pct` | Personas nacidas en el país que viven en otro, en porcentaje de la población residente, de 2024 (ONU, *International Migrant Stock*, vía Gapminder). Mide la diáspora que puede buscar sus raíces. Vacía en 12, entre ellos los territorios nuevos. |
| `libertad_fh` | Estatus de Freedom House de 2022: `libre`, `parcial` o `no libre` (vía Gapminder). Vacía en 14. |
| `democracia_eiu` | Índice de democracia de la EIU, de 0 a 100 (vía Gapminder), del último año desde 2019; casi todos son de 2020. Vacía en 41. |
| `corrupcion_cpi` | Índice de percepción de la corrupción de Transparencia Internacional, de 0 a 100; 100 es sin corrupción (vía Our World in Data), del último año desde 2019; casi todos son de 2024. Vacía en 27. |
| `indice_genealogia` | IG, de 1 a 5. |
| `indice_operabilidad` | IO, de 1 a 5. |
| `comentarios` | Motivo de los puntajes de genealogía. |

## Columnas de `paises_pos.csv`

| Columna | Qué es |
|---|---|
| `codigo` | Igual que en `paises.csv`. |
| `idioma_principal` | Las lenguas de uso amplio en textos escritos, con **la lengua local primero**: la local más las lenguas francas (inglés, ruso, francés, árabe estándar) que el comentario de genealogía ya nombra. |
| `indice_lectura` | IL, de 1 a 5. |
| `indice_pos` | IP (mejor lengua), de 1 a 5: el nivel de la lengua con más recursos entre las listadas. Lo escribe `preparar_lenguas.py`. |
| `indice_pos_local` | IP local, de 1 a 5: el nivel de la primera lengua listada, la local. Lo escribe `preparar_lenguas.py`. |
| `comentarios_pos` | Observaciones sobre la lectura (alfabetización, mercado editorial, segmentación del texto). Si IP sale de otra lengua que la local, empieza con «IP por <lengua> (mejor recurso listado).», que también escribe `preparar_lenguas.py`. |

## Columnas de `niveles_lenguas.csv`

| Columna | Qué es |
|---|---|
| `lengua` | Nombre en español, como aparece en `idioma_principal`. |
| `codigos` | Códigos ISO 639-3, separados por espacios. Hay varios cuando la lengua tiene variedades estándar que comparten la escritura y los recursos (serbio, croata, bosnio y montenegrino; persa y dari; malayo e indonesio; noruego bokmål y nynorsk; chino), o cuando el nombre agrupa varias lenguas (lenguas mayas, bereber, quechua). |
| `palabras_anotadas` | Palabras con etiqueta gramatical en Universal Dependencies más las de MasakhaPOS, sumando todos los códigos. |
| `treebanks_ud` | Número de treebanks de Universal Dependencies. |
| `paginas_web_pct` | Porcentaje de las páginas de Common Crawl en la lengua. Vacío si Common Crawl no la detecta. |
| `nivel` | Sale de `palabras_anotadas` (ver la rúbrica de IP). |

## Genealogía: índices IG e IO

**IG (interés en genealogía, 1–5).** Demanda y oferta: cuánto interesa el linaje en el país
(tradición y diáspora que busca sus raíces) y qué tan buenos son sus registros civiles y
parroquiales, digitalizados y accesibles.

- 5: demanda alta y registros excelentes y accesibles en línea.
- 4: demanda alta, o registros muy buenos con acceso parcial.
- 3: interés medio, o registros buenos pero dispersos.
- 2: interés bajo, o registros escasos o restringidos.
- 1: prácticamente nulo, o sin acceso a los registros.

**IO (operabilidad, 1–5).** Qué tan bueno es operar ahí: estabilidad política, sanciones, pagos e
internet y marco legal de datos personales. El idioma no entra en IO: ninguno de sus puntajes lo usa.

- 5: estable, sin sanciones, con pagos y datos sin fricción.
- 4: operable con fricciones menores (burocracia, regulación de datos exigente).
- 3: operable con cuidado (riesgo político o cambiario, pagos o conectividad limitados).
- 2: difícil (sanciones parciales, control estatal de internet, inestabilidad).
- 1: inviable (sanciones amplias, guerra o control total).

**Tope por datos:** con menos del 60 % de usuarios de internet, IO es como máximo 3
(`TOPE_IO_INTERNET`). Hoy ningún país lo supera; deja escrita la regla que bajó a Botsuana (ver
abajo).

**La columna de emigrantes** sirve para contrastar la parte de diáspora de IG. No cambia ningún
puntaje por sí sola.

**Libertad, democracia y corrupción** sirven para contrastar IO, sin cambiar ningún puntaje. IO
coincide con ellas en general: la corrupción mediana sube con IO (ver «Resumen»), y entre los de
IO 5 solo Singapur no es «libre» (es «parcial»).
**Ajustes hechos al contrastar** (decididos): bajaron de IO 4 a IO 3 las cinco monarquías del
Golfo (Arabia Saudita, Baréin, Catar, Emiratos Árabes Unidos y Omán), por el control estatal de
internet, y Paraguay, Filipinas e Indonesia, por su corrupción alta (índices de 24, 33 y 37). El
comentario de cada uno nombra el factor.

**Prioridad** = IG × IO (1 a 25). Ordena la tabla; no es un tercer índice.

**Excluido** = IO ≤ 1 (decidido; IO ≤ 2 se descartó), con el objetivo de dejar fuera unos 20 países. Cuántos y cuáles, en
«Resumen».

Nicaragua tenía IO = 1 y ahora tiene IO = 2: sus sanciones son parciales y sus factores (control
de medios e internet) son los mismos que los de Vietnam, que la rúbrica ya marca como «difícil».

Camboya y Vietnam tienen IO = 2 («difícil»): sus índices los marcan como difíciles, no como
inviables, así que con este umbral **siguen dentro**. Esa fue la decisión tomada. Para sacarlos
habría que bajar su IO a 1, lo que la rúbrica no justifica, o subir el umbral a IO ≤ 2, que deja
fuera 54 países. El umbral está en `UMBRAL_GENEALOGIA` de `listado/tablas/columnas.py`.

**IO sin factor en el comentario (resuelto).** Había 18 países con IO 2 o 3 cuyo comentario no
nombraba ningún factor de operabilidad. En 13 se añadió el factor al comentario y se mantuvo el
puntaje: pagos o conectividad limitados (Benín, Comoras, Costa de Marfil, Gambia, Liberia, Santo
Tomé y Príncipe, Sierra Leona, Islas Marshall y Samoa), golpe militar en 2023 (Gabón), riesgo
regional (Jordania), fronteras cerradas (Armenia) y crisis de deuda (Surinam). Los otros cinco no
tenían ningún factor y subieron de 3 a 4, como pide la rúbrica: Albania, Belice, Montenegro,
Paraguay y República Dominicana. Después, al contrastar con la corrupción, Albania, Paraguay y
República Dominicana volvieron a 3.

**Botsuana** bajó de IO 4 a IO 3 al cruzar IO con los usuarios de internet: tiene un 57 %, el más
bajo de los IO 4 (el siguiente, Namibia, tiene 65 %), y la conectividad limitada es una fricción
mayor. El comentario lo dice.

## Etiquetador POS: índices IL e IP

**IL (interés en lectura, 1–5).** Equivale a IG para la lengua: alfabetización, hábito lector y
mercado editorial.

- 5: alfabetización casi universal, hábito lector fuerte, mercado editorial amplio.
- 4: alfabetización alta y mercado editorial activo.
- 3: alfabetización media o alta, con mercado editorial pequeño o desigual.
- 2: alfabetización baja o mercado editorial muy reducido.
- 1: alfabetización muy baja, o casi no hay libros en la lengua.

**Tope por alfabetización** (`TOPES_IL`): la alfabetización de adultos fija el IL máximo. Sin dato
de la UNESCO no hay tope.

| Alfabetización | Se llama | IL máximo |
|---|---|---|
| menos del 50 % | muy baja | 1 |
| del 50 al 75 % | baja | 2 |
| del 75 al 90 % | media | 3 |
| del 90 al 97 % | alta | 4 |
| 97 % o más | casi universal | 5 |

Al fijar los topes bajaron nueve IL: Angola, Bután, Camboya, Camerún, Madagascar, Marruecos, Nepal
y la República Democrática del Congo de 3 a 2, e Irán de 4 a 3.

**IP (operabilidad para un etiquetador POS, 1–5).** Equivale a IO para la lengua. Mide los
recursos abiertos para entrenar y evaluar el etiquetador, **contados, no estimados**: las palabras
con etiqueta gramatical en Universal Dependencies (versión 2.19) y en MasakhaPOS (20 lenguas
africanas). **No usa sanciones ni política**: eso lo cubre IO.

| Palabras anotadas | Nivel | Qué significa |
|---|---|---|
| 500 000 o más | 5 | recursos abundantes, con treebanks grandes |
| 100 000 o más | 4 | recursos moderados |
| 10 000 o más | 3 | recursos pequeños pero utilizables |
| alguna | 2 | recursos mínimos |
| ninguna | 1 | sin corpus anotado abierto |

Los umbrales están en `UMBRALES_NIVEL` de `listado/niveles.py`; cuántas lenguas hay en cada nivel,
en «Resumen». El porcentaje de texto web (Common Crawl) va al lado
como contexto: no cambia el nivel. Antes los niveles venían de memoria; entre la medición y el
nuevo orden de lenguas (árabe y criollos, ver abajo) cambió el IP local de 93 de los 199 países que
ya estaban. Varias descripciones viejas resultaron falsas (el islandés, por ejemplo, tiene 1,2
millones de palabras anotadas, no «un treebank pequeño»), así que se quitaron de
`comentarios_pos` las frases sobre recursos.

Hay **dos versiones**, porque responden a preguntas distintas:

- **IP (mejor lengua):** el nivel de la lengua con más recursos entre las listadas en
  `idioma_principal`. Dice si se puede etiquetar *algún* texto del país con recursos existentes.
  Casi todos los países listan inglés, francés, español o portugués, así que casi todos tienen
  IP = 5 (ver «Resumen»). Por eso casi no distingue entre países.
- **IP local:** el nivel de la primera lengua listada, que es la lengua local. Dice si se puede
  etiquetar el texto que el país escribe en su propia lengua. Se reparte mucho mejor.

**La prioridad y la exclusión POS usan IP local** (decisión tomada). **Prioridad POS** =
IL × IP local. **Excluido POS** (decidido) = la lengua local no tiene ninguna palabra anotada en
esas fuentes (IP local ≤ 1) **y además** el país es inviable para operar (IO ≤ 1); los
excluidos, en «Resumen». Los demás países cuya lengua local no tiene corpus anotado (birmano,
jemer, malgache, tok pisin…) siguen dentro, con prioridad baja: su IP local de 1 los deja
al final. Los umbrales están en `UMBRAL_POS` y `UMBRAL_GENEALOGIA`.

`generar_tabla.py` se detiene si el nivel de una lengua no sale de sus palabras anotadas, si IP no
es el máximo de las lenguas listadas, si IP local no es el nivel de la primera, si una lengua no
tiene nivel, o si el prefijo «IP por …» del comentario no corresponde.

**Qué lenguas se listan (decidido):** todas las de uso amplio en textos escritos. Se añadió el
inglés, el ruso o el árabe estándar donde el comentario de genealogía ya los nombra (Omán,
Jordania, Uzbekistán, Turkmenistán y otros), en 30 países. Además, cada país lista sus **lenguas
oficiales** según Unicode CLDR (estatus «oficial» u «oficial de hecho», no las regionales): eso
sumó el inglés en Burundi, Eritrea y Madagascar, el portugués en Guinea Ecuatorial y el chino
estándar en Hong Kong y Macao, al final de su lista. No se sumaron cinco variedades oficiales que
se escriben poco o cuya forma escrita es otra lengua: el alemán suizo (Suiza y Liechtenstein), el
manés (Isla de Man), el hindi de Fiyi y el hakka y el hokkien de Taiwán. Una lengua de uso amplio
que no es oficial ni aparece en el comentario sigue sin listarse (el inglés en Maldivas, que CLDR
no da como oficial). Todo esto afecta a IP, no a IP local, y hoy no cambió el IP de ningún país.

**La lengua local** es la primera de cada lista. En 35 países se reordenó la lista para que la
primera fuera la lengua local y no la lengua franca (por ejemplo, hausa en Nigeria, zulú en
Sudáfrica, tok pisin en Papúa Nueva Guinea). Donde solo se listó una lengua franca (por ejemplo,
Benín o Gabón, que listan solo el francés), la lengua local queda sin representar y IP local
coincide con IP.

**Árabe:** en los países de la Liga Árabe la lengua local escrita es el árabe estándar, y el
dialecto va después. Egipto, Mauritania, Palestina, Siria, Sudán, Túnez y Yemen listaban primero
el dialecto, al revés que Argelia, Irak o Marruecos; se igualaron, y a Siria, que solo listaba el
dialecto, se le añadió el árabe estándar. Con los niveles medidos, los dialectos casi no tienen
palabras anotadas, así que sin este cambio esos siete países quedaban excluidos. Chad y Sudán del
Sur, fuera de la Liga, conservan el árabe chadiano y el árabe juba como lengua local.

**Criollos** (decidido): donde el texto escrito está sobre todo en la lengua oficial, esa va
primero y el criollo después, con el mismo criterio que el árabe. Así se reordenaron Dominica,
Guinea-Bisáu, Jamaica, Mauricio, Reunión, San Vicente y las Granadinas, Santa Lucía, Seychelles y
Sierra Leona, que dejaron de estar excluidos. Haití y Curazao conservan el criollo primero (el
criollo haitiano y el papiamento), porque son lenguas oficiales y se escriben.

**Corea del Norte** tiene IP = 5: su lengua (coreano) tiene recursos abiertos. Su acceso
restringido al texto del país es un problema de IO, no de IP, como dice la definición de arriba.

**IL** es juicio propio, con el tope por alfabetización de arriba. La tabla POS muestra al lado la
alfabetización y los usuarios de internet, con fuente, para contrastarlo. Al cruzarlos con la
rúbrica, Burundi (71 % de alfabetización), Benín (51 %) y Somalia (54 %) pasaron de IL 1 a IL 2.

## Población histórica acumulada

**Qué mide:** el número de personas que han nacido en el territorio del país desde el 10 000 a. C.
Así China o Irán, con milenios de población densa, quedan muy por encima de Australia o
Sudamérica, que tuvieron poblaciones muy pequeñas durante casi toda la historia.

**Método:** `N = Σ P(t) × b(t)`, sumando año por año (`historia_poblacion.py`).

- `P(t)`: población del año t, interpolada entre los puntos de la serie larga. Entre dos puntos
  con población positiva la interpolación es geométrica (el crecimiento es aproximadamente
  exponencial).
- `b(t)`: tasa bruta de natalidad, como fracción (40 por mil = 0,040). Desde 1800, la del país
  (`natalidad.csv`); antes, la de su época (ver abajo).
- **Banda de incertidumbre:** `N` se recalcula en cinco escenarios más, y la banda va del menor al
  mayor de los seis. Todo queda en `poblacion_historica_detalle.csv`, y la vista muestra la banda
  junto a los nacidos.
  - natalidad × 0,9 y × 1,1;
  - 40 por mil fijo antes de 1800, en vez de las épocas del PRB (lo que más baja el total);
  - natalidad por región antes de 1800 (`NATALIDAD_REGIONAL`: Europa 35 por mil, Asia 40, África
    48, América y Oceanía 45). **Es un supuesto mío, no una fuente citable**: órdenes de magnitud
    de la demografía histórica de sociedades preindustriales. Solo alimenta la banda; el resultado
    central sigue con las épocas del PRB;
  - América sin el ajuste a Denevan (lo que más sube a México y Brasil).

  El total mundial va de 60 000 a 99 700 millones (central, 88 600). La banda es ancha a
  propósito: muestra cuánto dependen las cifras de supuestos que no se pueden verificar. Por
  ejemplo, México va de 1 700 a 3 930 millones y Brasil de 1 030 a 3 100, mientras que India
  (16 000 a 26 500) y China (11 300 a 17 600) mantienen su lugar en cualquier escenario.

**Serie larga de cada país** (`preparar_datos.py`, decidido). La base es la población por país
de Our World in Data, y las demás fuentes solo cubren los años anteriores a su primer dato:

- **Our World in Data** (grapher `population`: HYDE 2023, Gapminder y ONU *World Population
  Prospects 2024*): población de cada país hasta 2023, completada con la de 2024. Empieza en el
  10 000 a. C. en 163 de los 208 países.
- **Donde empieza más tarde, es el poblamiento si empieza antes de 1800 con menos de 100 000
  personas** (`empieza_poblado`): islas del Caribe, Malta, Mauricio, Reunión, Nueva Zelanda,
  Tonga, Samoa… (25 países, con las Seychelles, que HYDE da desde 1800 pero se poblaron en 1770).
  A esos no se les agrega nada antes: la cuota de su región inventaría gente donde no la había.
- **Los demás que empiezan tarde** (17 micro-estados y territorios desde 1800, Irlanda y Curazao
  desde 1950, y Sudán del Sur, con 859 000 personas en 1600) se completan hacia atrás:
  - **Maddison 2020:** sus puntos anteriores (años 1, 1000, 1500, 1600, 1700, 1820…), si los hay. Los de
    **Irlanda** hasta 1920 son de toda la isla, y desde 1921 no cuentan Irlanda del Norte: lo anterior se
    multiplica por la razón entre los dos años (0,71), que supone constante el reparto entre norte y sur
    (`al_territorio_actual`).
  - **Antes del primer año conocido:** la población de la región del país según HYDE (seis
    regiones), multiplicada por la cuota del país en esa región en su primer año conocido. Supone
    que esa cuota fue constante hacia atrás.

**Natalidad desde 1800** (`natalidad.csv`):

- **1800 a 1959:** la tasa bruta de natalidad de Gapminder, año por año. Desde 1950 se basa en la
  ONU (*World Population Prospects*); antes, en las series históricas que compila Gapminder.
- **1960 a 2024:** la tasa bruta del Banco Mundial (`SP.DYN.CBRT.IN`, basada en la ONU). Si
  falta algún año entre dos tasas, se interpola. Hasta diciembre de 2026 entraba solo desde 2016, y en
  15 países las dos fuentes diferían más de un 20 % en el empalme; en 1960 son dos: China, donde el Banco
  Mundial recoge la gran hambruna (20,9 por mil contra 37,7), y Uzbekistán.
- **Palestina:** el Banco Mundial empieza en 1990; hasta 1989, la de Gapminder.
- **Groenlandia y Taiwán:** Gapminder termina en 1949. En Groenlandia se interpola hasta 1960; Taiwán, que
  el Banco Mundial no publica, sigue con la última tasa escalada por la fecundidad, como en 2025.
- **2025:** la última tasa escalada por la fecundidad de Gapminder:
  `tasa(t) = tasa(u) × fecundidad(t) / fecundidad(u)`, o constante si falta la fecundidad.
- **Sin tasa de Gapminder** (Andorra, Dominica, Islas Marshall, Liechtenstein, Mónaco, Nauru,
  Palaos, San Cristóbal y Nieves, San Marino y Tuvalu): 7 × su fecundidad hasta 1959, una
  aproximación de la tasa bruta, y desde 1960 la del Banco Mundial. Kosovo, Bermudas, Curazao,
  Islas Feroe, Gibraltar e Isla de Man tienen solo la del Banco Mundial, desde 1960: antes, la de
  su época. Guernsey y Jersey no tienen ninguna y usan la de su época.

**Natalidad antes de 1800, por épocas** (decidido), como el Population Reference Bureau en *How
Many People Have Ever Lived on Earth?*: 80 por mil antes del año 1, 60 hasta 1650, 50 hasta 1750 y
40 desde entonces. Las tasas altas de la antigüedad reflejan una mortalidad infantil enorme: para
que la población apenas creciera, tenían que nacer muchos. Las cifras (`EPOCAS` en
`listado/poblacion/nacimientos.py`) se contrastaron con la versión de noviembre de 2022 de ese artículo y
coinciden.

**Reglas del cálculo:**

- Si una serie repite un año, el script se detiene con error. No elige uno en silencio.
- Si una serie termina antes del año 2000, el país se salta y queda vacío. No se extiende la
  última población hasta 2025, ni se conserva un valor de un cálculo anterior.

**Resultados y comprobación de cordura.** El total mundial da unos **88 550 millones** de
personas nacidas desde el 10 000 a. C. Los mayores son India (24 100 millones) y China (16 000
millones). Irán (1 330), Egipto (1 180) y Japón (1 100) suman muchas veces su población actual, y
Australia (315) casi toda en su población aborigen. El Population Reference Bureau estima unos
117 000 millones desde la aparición del ser humano moderno (190 000 a. C.), y unos 108 000
millones desde el 8000 a. C., con las mismas natalidades por época; la diferencia viene sobre
todo de sus propias estimaciones de la población mundial antigua, más altas que las de HYDE. Con
una natalidad fija de 40 por mil, el total daría 60 700 millones. **Las cifras sirven para
comparar países entre sí, no como conteo exacto.**

**Limitaciones que hay que conocer:**

- **«Nacidos» son los nacimientos de quienes viven en el país, no de los nacidos allí.** El cálculo
  suma población × natalidad, así que un país con mucha inmigración reciente puede salir con menos
  nacidos acumulados que habitantes: pasa con Catar (1,1 contra 3,1 millones) y con Singapur (5,0
  contra 5,8). No es un error del cálculo, y la cifra de esos dos países no sirve como «nacidos en
  su territorio».
- **Un salto de la fuente entre 1790 y 1800.** La serie de Our World in Data empalma HYDE (hasta 1790)
  con Gapminder (desde 1800), y en nueve países una es más de tres veces la otra: Benín baja de 3,0 a
  0,6 millones, Etiopía sube de 2,8 a 12,0, Sierra Leona de 21 mil a 794 mil, y también Bután, Brunéi,
  Catar, Gambia, Mauricio y Samoa. En otros trece, entre dos y tres veces. Se dejó como viene, porque no se puede saber cuál de los
  dos lados es el correcto. Pesa poco: en esos nueve países, esos diez años suman unos 3 millones de nacidos de los
  88 600 millones del total.
- **Arabia Saudita, entre 1949 y 1950,** tiene otro salto de la misma fuente: baja de 3,05 a 1,70 millones. Es
  el único país con uno así en ese año. Se dejó como viene, por la misma razón.
- **El Reino Unido cuenta también a toda Irlanda** en parte de la serie: sube de 12,3 millones en 1810 a 20,7 en
  1820, y desde ahí coincide con Maddison, que hasta 1920 incluye la isla. Son unos 14 millones de nacidos
  contados dos veces, de los 516 del Reino Unido. No se restan, porque la fuente no baja en 1921 y no se sabe
  hasta cuándo los incluye.
- Antes de 1500, casi todo viene de las estimaciones de HYDE por país, que son gruesas.
- **América precolombina, ajustada a Denevan** (`ajustar_america`). HYDE da unos 60 millones para
  América en 1500, parecido a los 54 de Denevan (*The Native Population of the Americas in 1492*,
  1992), pero los reparte mal: México 24,5 millones y Brasil 18,7, cuando Denevan da 17,2 para
  México y 8,6 para toda la Sudamérica baja; los Andes, en cambio, quedan con la mitad. Por eso,
  hasta 1500, cada país se multiplica por el factor de su región de Denevan, para que la región
  sume lo que él estima: Norteamérica ×1,81, México ×0,70, Centroamérica ×1,90, Andes ×1,55 y
  Sudamérica baja ×0,44. El Caribe queda como en HYDE (decidido): Denevan da 3 millones, que
  daría el factor más alto (×3,6) y es la cifra más discutida (otros autores dan entre 0,5 y 1). Desde 1600 la serie queda como en HYDE. Con eso México
  pasa de 3 900 a 2 850 millones de nacidos, Brasil de 3 100 a 1 560 y Perú de 880 a 1 310. Las
  cifras de Denevan también son discutidas, y el reparto dentro de cada región sigue siendo el de
  HYDE.
- La retroproyección con cuota constante, que ahora solo usan los 20 países que Our World in Data
  empieza tarde sin ser su poblamiento, es gruesa: un país que antes tuvo más peso en su región
  queda subestimado, y uno que lo ganó después, sobreestimado. Pesa poco: son micro-estados,
  territorios, Irlanda, Serbia, Kosovo, Montenegro, Palestina, Curazao y Sudán del Sur.
- La banda cubre la natalidad y el ajuste de América, no el error de las poblaciones de HYDE de hace
  miles de años, que Our World in Data publica sin rango.
- Antes de 1800 la natalidad es la misma para todos los países en cada época. Es lo que más pesa
  en el total: con 40 por mil fijo, el total mundial baja un tercio.
- La serie de Our World in Data termina en 2023. El año 2024 sale de la población actual (Our
  World in Data, o el Banco Mundial en Gibraltar, Isla de Man y Puerto Rico). Guernsey, Jersey y
  Reunión, cuya población actual es la de 2023, siguen la evolución de su continente (Our World in
  Data) de 2023 a 2024 en la serie larga.

## Fuentes

Al principio, los dominios de las fuentes (`ourworldindata.org`, `api.worldbank.org`,
`hdr.undp.org`) estaban bloqueados por el proxy del entorno donde se trabajó. Por eso la mayoría de
los datos vienen de copias publicadas en GitHub: los repositorios de Our World in Data, los de
Gapminder (`open-numbers`) y los de `datasets` (de datahub.io), que copian los indicadores del
Banco Mundial. `ourworldindata.org`, `www.prb.org` y `api.worldbank.org` se habilitaron después.

- [Our World in Data, *Corruption Perception Index*](https://ourworldindata.org/grapher/ti-corruption-perception-index)
  (`corrupcion-owid.csv`, columna `cpi_score`): índice de percepción de la corrupción de
  Transparencia Internacional hasta 2024. Tampoco tiene versiones fijas: `fuentes.sha256` guarda el
  SHA-256 del archivo usado.
- [Our World in Data, *Human Development Index*](https://ourworldindata.org/grapher/human-development-index)
  (PNUD, *Informe sobre Desarrollo Humano 2026*), bajado el 25 de diciembre de 2026: IDH de 1990 a 2025.
- [Our World in Data, *Population*](https://ourworldindata.org/grapher/population)
  (`poblacion-owid.csv`, columna `population_historical`; datos actualizados el 15 de julio de 2024):
  población por país desde el 10 000 a. C. hasta 2023 (HYDE 2023, Gapminder y ONU WPP 2024). El
  grapher no tiene versiones fijas: `fuentes.sha256` guarda el SHA-256 del archivo usado.
- Population Reference Bureau, [*How Many People Have Ever Lived on
  Earth?*](https://www.prb.org/articles/how-many-people-have-ever-lived-on-earth/) (noviembre de
  2022): natalidad por época antes de 1800 y total de comparación. No lo lee ningún script.
- [API del Banco Mundial](https://api.worldbank.org/v2/country/all/indicator/SP.DYN.CBRT.IN?format=json&per_page=20000&date=1960:2025),
  `SP.DYN.CBRT.IN` (tasa bruta de natalidad), bajada el 11 de noviembre de 2026 con datos hasta
  2024, y [`SE.ADT.LITR.ZS`](https://api.worldbank.org/v2/country/all/indicator/SE.ADT.LITR.ZS?format=json&per_page=20000&date=2010:2025)
  (alfabetización de adultos, de la UNESCO), bajada el 25 de diciembre de 2026, para los países que
  Gapminder no trae. No tiene versiones fijas, así que `fuentes.sha256` no guarda su SHA-256 (`SIN_HASH` en
  `listado/descarga/catalogo.py`): si el Banco Mundial las actualiza y eso cambia algún dato, lo avisa
  el `git diff` de `--rehacer`, no la verificación del manifiesto.
- William M. Denevan (ed.), *The Native Population of the Americas in 1492*, 2.ª ed., University of
  Wisconsin Press, 1992: población de América en 1492 por región (`DENEVAN` en
  `listado/preparacion/constantes.py`).

- [`owid/co2-data`](https://github.com/owid/co2-data), commit `382ee6c` (2 de junio de 2026),
  archivo `owid-co2-data.csv`: población por país hasta 2024.
- [`owid/owid-datasets`](https://github.com/owid/owid-datasets), commit `6155d4c` (14 de abril de
  2025): *Maddison Project Database 2020* y *Global Population by Region (HYDE 2016 & UN 2017)*.
- [`open-numbers/ddf--gapminder--systema_globalis`](https://github.com/open-numbers/ddf--gapminder--systema_globalis),
  commit `ee19060` (7 de mayo de 2026): tasa bruta de natalidad por país de 1800 a 2015
  (`crude_birth_rate_births_per_1000_population`), alfabetización de adultos de la UNESCO
  (`literacy_rate_adult_total_percent_of_people_ages_15_and_above`), usuarios de internet del
  Banco Mundial (`internet_users`).
- [`open-numbers/ddf--gapminder--fasttrack`](https://github.com/open-numbers/ddf--gapminder--fasttrack),
  commit `dee8978` (15 de octubre de 2026): fecundidad por país de 1800 a 2100
  (`children_per_woman_total_fertility`), PIB per cápita PPA en dólares internacionales de 2021
  (`gdp_pcap`, versión 32, basado en el Banco Mundial), emigrantes por país de origen
  (`emigrant_n`, de la ONU), estatus de libertad de Freedom House (`freedstatus_fh`), índice de
  democracia de la EIU (`demox_eiu`).
- **Retiradas en diciembre de 2026:** la población de Clio-Infra (2016, de `owid/owid-datasets`) y la de Gapminder
  (`total_population_with_projections`). Con la serie histórica de Our World in Data ya no cambiaban ningún dato, así
  que no se bajan. `preparar_datos.py` las acepta todavía como argumentos opcionales; sus URL están en
  `FUENTES_RETIRADAS` de `listado/descarga/catalogo.py`.
- [`datasets/world-development-indicators`](https://github.com/datasets/world-development-indicators),
  commit `4ebec5a` (1 de julio de 2026), archivo `indicators/ny.gdp.pcap.cd/data.csv`: PIB per
  cápita en dólares corrientes del Banco Mundial (`NY.GDP.PCAP.CD`), hasta 2025.
- [`datasets/population`](https://github.com/datasets/population), commit `d4b1a4a` (1 de octubre
  de 2026), archivo `data/population.csv`: población del Banco Mundial (`SP.POP.TOTL`), hasta 2025.

Para los recursos de las lenguas y el mapa:

- [Universal Dependencies](https://universaldependencies.org/), versión 2.19 (15 de noviembre de
  2026): el `stats.xml` de cada uno de sus 402 treebanks, en la etiqueta `r2.19` de cada
  repositorio. La lista de treebanks (`valdan/releases.json`) y los códigos de cada lengua
  (`codes_and_flags.yaml`) son de
  [`UniversalDependencies/docs-automation`](https://github.com/UniversalDependencies/docs-automation),
  commit `b17e54a` (23 de diciembre de 2026).
- [`masakhane-io/masakhane-pos`](https://github.com/masakhane-io/masakhane-pos), commit `376f416`
  (25 de junio de 2025): MasakhaPOS, carpeta `data/`.
- [`commoncrawl/cc-crawl-statistics`](https://github.com/commoncrawl/cc-crawl-statistics), commit
  `ea9a79e` (17 de octubre de 2026), archivo `plots/languages.csv`: porcentaje de páginas por
  lengua del rastreo `CC-MAIN-2026-39` (`CRAWL` en `listado/lenguas/recursos.py`).
- [`unicode-org/cldr-json`](https://github.com/unicode-org/cldr-json), commit `7d2b9cb` (CLDR 49),
  archivo `cldr-json/cldr-core/supplemental/territoryInfo.json`: lenguas oficiales de cada país.
  Se usó una vez para completar `idioma_principal`; no lo lee ningún script.
- [`nvkelso/natural-earth-vector`](https://github.com/nvkelso/natural-earth-vector), commit
  `ca96624` (2 de junio de 2022), archivo `geojson/ne_50m_admin_0_countries.geojson`: fronteras de
  Natural Earth (dominio público), escala 1:50 millones.

**Para reproducir todo de una vez:** `python3 descargar_fuentes.py --destino /tmp/fuentes --rehacer`
baja las 484 fuentes (unos 40 MB) desde sus commits fijos, compara cada una (salvo las dos de la API del Banco Mundial) con su SHA-256 en
`fuentes.sha256` y corre todos los scripts. Si las fuentes no cambiaron, el proyecto queda
idéntico. El job `reproducir` de `pruebas-listado-paises.yml` lo hace en la CI cuando se lanza a
mano (*Run workflow*) y el día 3 de cada mes, y falla si algún archivo cambia; la corrida mensual, si falla, abre un issue (uno solo mientras siga abierto) con el enlace y los pasos para rehacer el manifiesto. Como el grapher de
Our World in Data no tiene versiones fijas, una falla mensual suele querer decir que se actualizó:
hay que bajarlo, revisar el cambio y rehacer el manifiesto con `--escribir-manifiesto`. La API del
Banco Mundial tampoco, pero sus dos archivos no están en el manifiesto: si cambian y eso altera algún dato, la corrida
falla en «Comprobar que nada cambió», y los archivos cambiados se commitean tras revisarlos.

`listado/descarga/catalogo.py` es la única lista de fuentes, con la URL de cada archivo, y
`listado/descarga/pasos.py` tiene los argumentos con que se llama a cada script: míralos ahí para
correr un paso suelto.

## Estado de los datos

Léelo antes de usar la tabla para decidir.

- **Población 2024: de fuente.** Our World in Data (ONU, WPP 2024) en 202; Gibraltar, Isla de Man
  y Puerto Rico, del Banco Mundial. Guernsey, Jersey y Reunión, de la serie histórica de Our World in Data, de 2023.
- **IDH: de fuente**, de 2025 (PNUD, *Informe 2026*, vía Our World in Data). Antes se usaba el de 2023 del
  *Informe 2025*, vía Gapminder. El informe nuevo revisa también los años viejos (Namibia 2023 pasó de
  0,665 a 0,735), así que las cifras de los dos no se comparan entre sí. Vacío
  donde el PNUD no publica IDH: Corea del Norte, Kosovo, Macao, Mónaco, Puerto Rico, Taiwán y los
  nueve territorios nuevos.
- **PIB per cápita nominal: de fuente** (Banco Mundial, `NY.GDP.PCAP.CD`), de 2024. Usan 2023
  Groenlandia, Isla de Man, San Marino y Tuvalu, y 2022 Siria, porque el Banco Mundial no tiene un
  año posterior. Vacío en:
  - Corea del Norte, Taiwán, Gibraltar, Guernsey, Jersey y Reunión, que el Banco Mundial no publica
    por separado.
  - Cuba, Eritrea, Sudán del Sur y Yemen, cuyo último dato es anterior a 2021.

  Antes se calculaba como PIB entre población, que fallaba en Chipre: el PIB cubre solo la zona que
  controla la República y la población, toda la isla.
- **PIB per cápita PPA: de fuente** (Gapminder, basado en el Banco Mundial), de 2023 y en dólares
  internacionales de 2021. Viene ya por persona. Antes se
  usaba Maddison 2023 (vía Our World in Data), que dejaba 35 vacíos. Mónaco (unos 463 000) es una
  estimación de Gapminder: el Banco Mundial no publica su PIB en PPA. Vacío en 13, entre ellos los
  territorios nuevos.
- **Población histórica acumulada: estimada** con el método de arriba. Sirve para
  comparar países, no como conteo exacto.
- **Alfabetización, internet y emigrantes: de fuente** (UNESCO, Banco Mundial y ONU, vía
  Gapminder; en 8 países la alfabetización de la UNESCO viene del Banco Mundial). En alfabetización e internet el año varía por país; es el último disponible.
- **Libertad, democracia y corrupción: de fuente** (Freedom House 2022 y EIU 2020, vía Gapminder;
  Transparencia Internacional 2024, vía Our World in Data; en unos pocos países, de un año anterior, que
  está en `datos_detalle.csv`). Son los últimos años que publican esas fuentes; el de la EIU es el más viejo. La corrupción salió de Our World in Data porque va un año
  por delante de Gapminder y trae Hong Kong, Kosovo y Taiwán.
- **IP: medido** con las palabras anotadas de Universal Dependencies y MasakhaPOS. Solo cuenta
  corpus abiertos con etiqueta gramatical: una lengua con otros recursos (diccionarios, corpus sin
  anotar, modelos) queda en el nivel 1 si no tiene ninguno de esos.
- **IG, IO e IL:** son juicio propio, con las rúbricas de arriba y los topes por datos. No son
  datos oficiales. Las menciones a la alfabetización en `comentarios_pos` coinciden con la columna
  de alfabetización.
- **Los comentarios de `paises.csv` describen la situación del momento en que se escribieron** y no se
  actualizan solos. En diciembre de 2026 se contrastaron con noticias y fuentes oficiales los de Guinea-Bisáu,
  Libia, Madagascar, República Centroafricana, Siria y Venezuela; los demás no tienen fecha de revisión.

## Sugerencias desde los datos

`informes/sugerencias_indices.md` (lo escribe `generar_tabla.py` y lo comprueba `--comprobar`) ajusta una
regresión lineal para cada índice, con los puntajes actuales como objetivo:

- **IG** con emigrantes, IDH e internet;
- **IO** con libertad, corrupción, democracia, internet e IDH;
- **IL** con alfabetización, internet e IDH.

Lista los países cuyo puntaje se aparta 1,5 puntos o más de lo que predicen sus datos. Los que no
tienen datos suficientes (más de uno faltante) quedan fuera. Con los datos actuales, IO e IL siguen
bien el patrón y no marcan ningún país. IG lo sigue poco (el R² de cada uno está en el informe): el interés
en la genealogía depende de la cultura y del mercado más que del desarrollo. Por eso marca países
con mucha tradición y buenos registros, como Italia, Portugal, Canadá y Estados Unidos.
Esos desvíos están justificados en sus comentarios. La lista sirve para revisar, cada vez que cambian los datos, si
aparece un caso nuevo.

## Pendientes

1. **Revisar los índices** IG, IO e IL con la persona que decide. La rúbrica es el criterio. Ya
   se revisaron los 15 IG que más se apartaban de sus datos: China y Corea del Sur bajaron a 4, porque
   sus registros no están completos en línea, y Baréin, Brunéi, Catar, Kuwait y Omán subieron a 2, como
   Arabia Saudita. Antes se habían revisado los que chocaban con los emigrantes y la corrupción: Tonga, Comoras, Nauru y
   Palaos subieron de IG, y Albania, Panamá y República Dominicana bajaron a IO 3. En IL,
   cruzado con alfabetización, internet e IDH, Andorra, Arabia Saudita y los Emiratos subieron a 4,
   y Tayikistán bajó a 3. En un segundo repaso (por región), Baréin, Catar, Omán, Kuwait, Polonia y
   Montenegro subieron a 4 y Jamaica bajó a 3. El repaso completo sale de comparar cada IL con el
   modelo de `listado/sugerencias/modelos.py`; lo que queda, si se quiere, es repasar los demás uno por uno.
