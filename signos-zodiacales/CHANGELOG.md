# Historial de cambios

Los cambios de `datos/` y de lo que se calcula con ellos, de lo más reciente a lo más viejo. La versión de los datos está en `datos/signos.json` (campo `version`) y tiene que coincidir con la primera entrada de este archivo: `python3 generar.py --comprobar` falla si no.

Versionado semántico: la **mayor** cambia si se rompe el esquema de `datos/signos.json` o lo que devuelven las consultas; la **menor** cuando se agregan datos, campos o funciones; la **parche** cuando se corrige un texto, una fecha o una figura sin cambiar la forma.

## [1.5.3] - 2026-12-26

### Corregido
- Flauros pasa de 20 a 36 legiones, la cifra de Wikipedia y de la edición de 1916 de la *Goetia*. Las otras 71 cifras ya coincidían con Wikipedia.
- Los nombres de los coros: en coreano, Virtudes y Potestades estaban intercambiados (y Virtudes, mal escrito); en checo y en vietnamita, el nombre de un coro estaba puesto en otro; en polaco, Principados decía «ducados».
- En indonesio, el signo Cáncer se llamaba «Kanker», que es la enfermedad: ahora es «Cancer».
- En danés y en suajili, la cualidad «fugitivos» decía «refugiados». En checo se corrige la nota de los nakshatras en que las fuentes no coinciden.

## [1.5.2] - 2026-12-26

### Corregido
- El coro de los ángeles 33 a 48 estaba cambiado: del 33 al 40 son Potestades y del 41 al 48, Virtudes, como en la tabla de Wikipedia. Cambia `COROS`, el campo `coro` de `angel_de_fecha` y la tabla de las 30 fichas.
- `generar.py` avisa si los signos occidentales o los meses celtas no van en orden (los cálculos y la numeración dependen de él), si la plantilla de un nombre del año usa un campo que no existe y si `elision` no es `true` ni `false`.

## [1.5.1] - 2026-12-26

### Corregido
- `tramos_de_decanatos` con un animal chino dice que solo los signos occidentales tienen decanatos (`ValueError`, o `InvalidArgumentException` en PHP). Antes daba un `KeyError` sin explicación en Python, y avisos y un error interno en PHP.

### Cambiado
- `generar_validar_base.py` se dividió: los textos y los glosarios están en `generar_validar_textos.py` y el historial, en `generar_validar_changelog.py`. La API no cambia.

## [1.5.0] - 2026-12-26

### Agregado
- `COROS`, en Python y en PHP: los nueve coros de los ángeles. Reemplaza a `CHOROS`, que estaba mal escrito y queda como `@deprecated` con el mismo valor.

### Corregido
- `nakshatra_de_instante` en Python: una longitud justo en el límite de dos nakshatras (40°, 80°, 240°…) daba el anterior por redondeo; ahora da el que empieza, como el port a PHP.

### Cambiado
- Nombres internos que se confundían: `generar_validar.py` pasa a `generar_validar_signos.py` (`validar()` es `validar_signos()`), y los largos de los seis tramos dicen que son de los espíritus. La API no cambia.

## [1.4.9] - 2026-12-26

### Corregido
- Nombres de árboles que eran de otra planta o se repetían: el acebo, el carpe y el saúco en finés; el castaño en polaco (decía «castaño de Indias»); el cedro y la hiedra en japonés; la hiedra en coreano; el aliso en árabe y en urdu (se llamaba igual que el saúco); el serbal en indonesio (decía «higuera»). El serbal en tailandés y dos árboles en árabe siguen ahora la forma de los demás.
- Diez cualidades de los 72 y un rasgo de los árboles con una palabra de otro sentido: los espíritus familiares en alemán, polaco y sueco; los fugitivos en finés y sueco (decía «refugiados»); el ingenio en alemán y polaco (decía «chiste»); la nobleza en neerlandés; el consejo en chino; la quiromancia en indonesio; la independencia en bengalí.
- Cada idioma usa un solo estilo de comillas: 13 tenían comillas rectas, « » ajenas o las dos.
- `galeria.html`: en modo oscuro, los selectores y las barras de desplazamiento también se ven oscuros.

### Cambiado
- `generar.py` avisa si dos árboles se llaman igual en un idioma.

## [1.4.8] - 2026-12-26

### Corregido
- `despliegue/desplegar-vps.sh --aplicar`: si `VPS_RUTA` era un enlace simbólico, el «respaldo» era otro enlace a la misma carpeta, y la copia sobrescribía el original sin respaldo. Ahora copia el contenido.
- `generar.py` avisa si un archivo de datos repite una clave (antes ganaba la última en silencio) o no es un JSON válido (antes salía una traza de Python).
- Una cualidad o un rasgo que solo usan los árboles o la numerología ya no da el aviso de que nadie lo usa y hay que borrarlo.

### Cambiado
- `datos/vectores.json` trae `funciones_con_fecha`, las consultas de `errores` cuyo primer argumento es una fecha: un port ya no tiene que repetir esa lista.
- La validación de la numerología, la del Año Nuevo lunar y la de las figuras están en su propio módulo; la API no cambia.

## [1.4.7] - 2026-12-25

### Corregido
- En el port a PHP, `longitudDeLaLuna()` y `nakshatraDeInstante()` descartaban las fracciones de segundo, y en el segundo exacto en que la Luna cambia de nakshatra daban el anterior. Ahora coinciden con Python, y `datos/vectores.json` trae un instante que lo comprueba.
- `despliegue/desplegar-vps.sh` ya no sube las copias de `.env` (`.env.bak`, `.env~`…), que llevan los datos del servidor.
- `generar.py` avisa si a un idioma `revisado` le sobran campos, y el índice de las fichas admite un «|» en el nombre de quien revisó.

## [1.4.6] - 2026-12-25

### Corregido
- `generar.py` rechaza un argumento que no conoce: antes, una errata como `--comprobrar` escribía los archivos y salía con 0, como si la comprobación hubiera pasado. Los datos no cambian.

## [1.4.5] - 2026-12-25

### Corregido
- Hasta: el jazmín «Jai» es *Jasminum grandiflorum*, como lo dan las dos tablas consultadas, y no *Jasminum officinale*.
- Ashwini lleva ahora el aviso de que las fuentes no coinciden (`"variable": true`): una da *Strychnos nux-vomica* y otra, *Justicia adhatoda*. Son 12 los nakshatras con aviso.

## [1.4.4] - 2026-12-25

### Corregido
- `generar.py` ya no deja pasar datos rotos que antes aceptaba sin aviso: campos mal escritos, que falten o que sobren en cualquier entrada; ids repetidos o no válidos en los meses celtas y los nakshatras; una tabla del Año Nuevo lunar a la que le falte el primer o el último año; trazos que no sean SVG; y líneas que unan una estrella consigo misma. Los datos publicados no tenían ninguno de estos problemas y no cambian.

## [1.4.3] - 2026-12-25

### Corregido
- La longitud de la Luna podía dar 360° justos en lugar de 0° por redondeo, y en el port a PHP `nakshatraDeInstante()` se quedaba entonces sin nakshatra.
- `animal_chino_de_fecha()` lanza `ValueError`, como con cualquier año fuera de 1900–2099, y no `OverflowError`, con un instante que se sale del calendario al pasarlo a la hora de China.

## [1.4.2] - 2026-12-25

### Corregido
- `cuspide()` y `es_cuspide()` ya no lanzan `OverflowError` con el primer o el último día del calendario (`9999-12-31` se usa a menudo como «sin fecha»). El port a PHP no fallaba. Las demás respuestas no cambian.

## [1.4.1] - 2026-12-25

### Corregido
- PHP: `mayusculaInicial()`, `nombreDelAnio()` y las frases de rasgos y cualidades salen bien aunque la aplicación haya cambiado la codificación interna de `mbstring` (con ISO-8859-1, el ruso salía «любовь» en vez de «Любовь»).
- PHP: `tramosDeEspiritus()` ya no figura entero como obsoleto; solo lo está su parámetro `$anio`.
- `tramos_de_decanatos()` con un sistema desconocido lanza `ValueError`, como las demás consultas y como PHP (antes, `KeyError`), y `mayuscula_inicial("")` devuelve `""` en vez de fallar.
- La validación rechaza lo que dejaba pasar: que no haya 12 signos de cada tipo, huecos o solapes entre las fechas de los signos, un término de `datos/signos.json` que nadie usa, textos de un signo con espacios de más, un número de la numerología con dos rasgos que se dicen igual y una fecha del Año Nuevo lunar que no sea `AAAA-MM-DD` (`20260217` pasaba, y PHP la comparaba mal).
- La validación reporta los datos mal formados (una clave que falta, un tipo inesperado) en vez de caerse con una excepción.
- `generar.py` escribe siempre con finales de línea LF, también en Windows, y `--comprobar` avisa si un archivo generado tiene CRLF.

Ningún dato ni ninguna respuesta de las consultas con entradas válidas cambia.

## [1.4.0] - 2026-11-30

### Agregado
- `espiritu_por_nombre(nombre)` (y `Zodiaco::espirituPorNombre()` en PHP): busca un ángel o un demonio por su nombre o por una grafía alternativa, sin importar mayúsculas, acentos, guiones ni espacios. Devuelve `{"tipo", "entrada"}` o `None`. Nuevo campo opcional `alias` en `datos/espiritus.json` (28 ángeles y 12 demonios, las grafías de la tabla de Reuchlin que difieren de las nuestras: Jelial/Jeliel, Gamigin/Samigina…), con su validación (una lista de nombres, y ningún nombre o alias en dos entradas) y sus vectores compartidos.
- README: la sección «Decisiones que conviene no perder», con las decisiones de husos, fechas, legiones, revisión y árboles en un solo sitio.

### Cambiado
- `generar.py` solo reescribe los archivos cuyo contenido cambia, y dice cuántos («Escritos 1 de 113»).
- Un solo validador para la lista de cualidades o rasgos de una ficha (`_errores_de_ficha`), en vez de dos copias.

## [1.3.6] - 2026-11-27

### Agregado
- `validar_espiritus()` y `validar_arboles()` rechazan una ficha cuyas cualidades o rasgos se dicen igual en algún idioma (el fallo que arregló 1.3.4: «lealtad, lealtad»). Antes solo lo vigilaban las pruebas; ahora falla `generar.py --comprobar`.
- Pruebas: los números que cita el README (158 cualidades, 21 árboles del horóscopo, 29 árboles, 389 textos por idioma) salen de los datos, y el horóscopo de los árboles cambia justo en el límite de cada tramo (primer y último día, y el de antes y el de después).

## [1.3.5] - 2026-11-22

### Corregido
- Cuatro cifras de legiones se alinean con Wikipedia, donde las fuentes difieren entre ediciones: Belial pasa de 50 a 80, Marax (Morax) de 30 a 36, Ose de 3 a 30, y Vassago, que no tenía cifra, queda en 26. El campo `legiones` sigue admitiendo `null` para un demonio sin cifra.

## [1.3.4] - 2026-11-21

### Corregido
- Cuatro fichas decían dos veces la misma palabra porque dos conceptos distintos caían en una sola traducción: «fidelidad» y «lealtad» en persa, hebreo y urdu (ángel 33, Lehuiah) y «disciplina» y «orden» en urdu (el pino). Ahora «fidelidad» es `پایبندی` (fa), `אמונים` (he) y `وفاشعاری` (ur), y «orden» en urdu es `نظم`. Dos pruebas nuevas vigilan que ninguna ficha repita una cualidad o un rasgo en ningún idioma.

### Documentación
- El README deja escrito que no habrá revisión de los idiomas con personas nativas; los paquetes de `revision/` se conservan como referencia.

## [1.3.3] - 2026-11-11

### Agregado
- `revision/<idioma>.csv`: un paquete por idioma con sus 389 textos al lado del español y el inglés, y dos columnas vacías (`correccion`, `nota`) para que lo rellene una persona nativa. Los genera `generar.py` y `--comprobar` avisa si quedan viejos. El README explica cómo se devuelve y cómo se aplican las correcciones.
- La lista de textos traducidos (`textos_de`) pasa de las pruebas al generador, que es quien la necesita; las pruebas la importan de ahí.

## [1.3.2] - 2026-11-11

### Cambiado
- **Los husos horarios quedan documentados y en un solo sitio.** Una tabla del README dice cómo toma el día cada consulta y por qué (el año chino a la hora de China, la Luna en UTC, lo demás el día del calendario de la fecha), y en `zodiaco.py` lo decide una sola función, `_dia_de()`. No cambia ningún resultado. Se evaluó pasar todo a UTC y se descartó: rompía el año chino en las primeras 8 horas de cada Año Nuevo (1 600 de 1 600 instantes probados).
- `cualidades_de`, `rasgos_de` y `rasgos_de_numero` (y sus equivalentes en PHP) comparten un solo buscador de frases en lugar de repetir el mismo bucle tres veces.
- `datos/vectores.json` guarda las 61 claves de los árboles (`claves_de_arboles`), así que el ejecutor de PHP ya no las reconstruye; `Zodiaco.php` separa los signos por tipo en una sola función.

## [1.3.1] - 2026-11-06

### Corregido
- **Los decanatos y los tramos de los 72 ya no dependen del año.** Antes se calculaban con fechas reales: en un año bisiesto un día podía cambiar de decanato o de ángel (el 10/03/2024 daba el decanato 3 y el 10/03/2025, el 2) y las fichas, calculadas para 2025, no coincidían con las funciones. Ahora se reparten en un año de 365 días y el 29/02 cuenta con el 28/02. Medido día por día contra el código anterior: en un año normal no cambia ninguno, y en un bisiesto cambian 4 (el 24/02, el ángel; el 29/02 y el 10/03, el decanato tropical; el 04/03, el decanato sideral). El parámetro `anio` de `tramos_de_decanatos()` y `tramos_de_espiritus()` queda `@deprecated` y no cambia nada.
- **Las consultas devuelven copias de los datos.** Antes devolvían los diccionarios compartidos: modificar un resultado corrompía todas las respuestas siguientes. (En PHP no pasaba: los arrays se copian.)
- **Una clave sin glosario da un error claro.** En Python salía `RuntimeError: generator raised StopIteration`; en PHP se descartaba en silencio. Ahora es un `KeyError` / `InvalidArgumentException` que dice cuál.
- La validación ya no se salta la comprobación de espacios en una ruta que contenga la palabra «separador».

### Cambiado
- `generar.py`: un solo `_errores_de_traducciones()` (con `permite_espacios` explícito) en lugar de bloques repetidos en cuatro validadores. `zodiaco.py`: `_exigir_fecha()` y `_cargar_json()` en lugar de código repetido.
- `fechas_anio_nuevo()` devuelve una copia del diccionario.
- Las pruebas de Python tardan algo más (2,6 s → 3,8 s) por las copias.

## [1.3.0] - 2026-11-03

### Agregado
- `datos/arboles.json`: tres sistemas que asocian árboles con fechas de nacimiento, en los 30 idiomas y con sus rasgos:
  - **El calendario celta de los árboles**: 13 meses de 28 días, con su árbol y su letra ogham, y el 23 de diciembre aparte. Lo inventó el poeta Robert Graves en 1948; no es un calendario celta antiguo.
  - **El horóscopo de los árboles** («druídico» o «galo»): 21 árboles con sus tramos de fechas, cuatro de un solo día (los equinoccios y los solsticios). Popular y de creación moderna; las fechas varían según la fuente.
  - **Los árboles de los 27 nakshatras** de la astrología védica. Depende de la posición de la Luna al nacer, no de la fecha; en 11 de ellos las fuentes no coinciden en el árbol y las fichas lo marcan.
- `zodiaco.py` y `php/`: `arbol_celta`, `arbol_de_fecha`, `nakshatra_de_instante`, `longitud_de_la_luna` y `rasgos_de`. La Luna se calcula con la serie abreviada de Meeus (error de 0,05° como máximo entre 1900 y 2100, comprobado contra una efeméride) y el ayanamsa de Lahiri.
- `datos/numerologia.json`: el número del camino de vida (1 a 9 y los maestros 11, 22 y 33) con sus rasgos en los 30 idiomas, y `camino_de_vida`, `anio_personal`, `reducir_numero` y `rasgos_de_numero` en `zodiaco.py` y `php/`. Se calcula sumando todos los dígitos de la fecha. Los rasgos reutilizan los glosarios existentes.
- Cada ficha de `por-idioma/` termina con las tres tablas de árboles y la de numerología.
- `datos/vectores.json` cubre las funciones nuevas.

## [1.2.0] - 2026-11-03

### Agregado
- `datos/espiritus.json`: los **72 ángeles** del Shem ha-Mephorash (de Éxodo 14:19-21, vía la Cábala) y los **72 demonios** de la Goetia (siglo XVII; un grimorio, no el canon bíblico), con sus cualidades en los 30 idiomas. Las cualidades son claves de un glosario de 158 conceptos traducidos, así que cada una se dice igual en todo el proyecto. Los demonios llevan rango(s) y legiones.
- Cada ficha de `por-idioma/` termina con las dos tablas: número, nombre, coro o rango, fechas y cualidades.
- `zodiaco.py` y `php/`: `angel_de_fecha`, `demonio_de_fecha`, `tramos_de_espiritus` y `cualidades_de`. Cada signo occidental se parte en seis tramos de unos 5 días; el ángel y el demonio del mismo número comparten tramo (zodiaco tropical).
- `datos/vectores.json` cubre las funciones nuevas.

## [1.1.0] - 2026-10-26

### Agregado
- `version` y `revision` en `datos/signos.json`: el estado de revisión de la traducción de cada uno de los 30 idiomas (`sin_revisar` o `revisado`, con quién y cuándo). Hoy los 30 están sin revisar. El estado sale en cada ficha de `por-idioma/` y en su índice.
- `zodiaco.version()` y `zodiaco.revision(idioma)`.
- `php/`: el port a PHP de `zodiaco.py`, sin dependencias.
- `datos/vectores.json`: las respuestas de `zodiaco.py` a un conjunto fijo de entradas, que comparten Python y PHP. Lo genera `generar.py`.
- Este `CHANGELOG.md`.

## [1.0.0] - 2026-10-24

Primera versión completa.

- 12 signos occidentales y 12 animales chinos en 30 idiomas: nombre, descripción breve y larga (en género neutro), rasgos, fechas tropicales y siderales, ramas y troncos.
- Ilustraciones SVG en dos variantes (con fondo y sin fondo), el gato vietnamita y `galeria.html`.
- `zodiaco.py`: signo de una fecha, cúspide, animal de un año o de una fecha (con el Año Nuevo lunar de 1900 a 2099 y el huso de China), nombre del año en el ciclo de 60, compatibilidad y decanatos.
- Fichas por idioma, con la dirección de derecha a izquierda en árabe, hebreo, persa y urdu.
