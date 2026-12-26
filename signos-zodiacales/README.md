# Signos del zodiaco y horóscopo chino

Los 12 signos del zodiaco occidental y los 12 animales del horóscopo chino, en 30 idiomas. Cada uno trae su nombre, una descripción breve y otra más larga de sus supuestas características, y sus rasgos: en el occidental, símbolo, fechas tropicales y siderales, elemento y modalidad; en el chino, rama terrestre, elemento y polaridad. `zodiaco.py` calcula el signo de una fecha y el animal y el elemento de un año. También trae los 72 ángeles del Shem ha-Mephorash y los 72 demonios de la Goetia, con sus cualidades y el tramo del año de cada uno, tres sistemas de árboles asociados a la fecha de nacimiento y un extra de numerología. Además, cada signo tiene una ilustración SVG en dos variantes: sobre cielo nocturno y transparente.

> **Aviso.** Las descripciones recogen lo que la astrología y el horóscopo chino *atribuyen* a cada signo. No hay evidencia científica de que la fecha de nacimiento influya en el carácter. Las constelaciones occidentales son figuras de la tradición, no grupos de estrellas físicamente relacionados, y los animales chinos **no tienen constelaciones**: sus figuras estelares son un dibujo hecho para este proyecto.

> **Estado de las traducciones.** Las escribió una IA y **ninguna persona nativa las ha revisado**, tampoco la versión en género neutro (ver más abajo). Se decidió no hacer esa revisión (ver «Versión y revisión»): quien las muestre a usuarios debe saberlo, sobre todo en los idiomas de menos recursos (suajili, bengalí, urdu, persa, tailandés, hebreo, árabe) y los nombres de los signos en suajili. El estado de cada idioma está en `revision` de `datos/signos.json` (hoy los 30 son `sin_revisar`), sale en su ficha y en el índice de `por-idioma/`, y lo consulta `zodiaco.revision(idioma)`. Ver «Revisar una traducción».

## Contenido

El inventario archivo por archivo (qué hace cada uno, lenguaje y versión, líneas, calidad y marcas) vive en [`manifiesto.tsv`](manifiesto.tsv). Tiene una fila por archivo versionado de la carpeta (menos él mismo), con cabecera y separado por tabuladores, y lo escribe el script común del repo: desde la raíz, `python3 .github/scripts/manifiesto.py signos-zodiacales` (y `--comprobar` verifica que esté al día). Los generados (`constelaciones/*.svg`, `constelaciones-sin-fondo/*.svg`, `por-idioma/*.md`, `revision/*.csv`, `galeria.html` y `datos/vectores.json`) no se editan a mano: los escribe `python3 generar.py`.

| Columna | Qué es |
|---|---|
| `archivo`, `descripcion` | ruta desde esta carpeta y qué hace; la descripción la escribe una persona y el script la conserva al regenerar |
| `lineas`, `lineas_codigo` | líneas totales y líneas de código (sin comentarios ni vacías) |
| `lenguaje`, `version` | lenguaje y versión que declara el proyecto (aquí no declara ninguna: queda vacía) |
| `calidad`, `marcas` | nota de 0 a 100 solo para el código y los emojis que la explican; la fórmula y la leyenda están en `.github/scripts/manifiesto/calidad.py` |
| `comentarios`, `datos_en_duro`, `emojis` | si tiene comentarios, si trae datos escritos en duro y los emojis que contiene |
| `pruebas` | qué prueba lo nombra |

No se engancha a la CI (cualquier cambio de código cambia un número): al cambiar archivos, regenéralo y commitea lo que cambie.

### Idiomas

Español, inglés, portugués, francés, italiano, alemán, neerlandés, sueco, polaco, ruso, ucraniano, turco, griego, árabe, hebreo, hindi, chino (simplificado), japonés, coreano, vietnamita, tailandés, indonesio, persa, urdu, bengalí, rumano, checo, finés, suajili y danés. Los códigos son ISO 639-1 y están en `IDIOMAS` de `generar_constantes.py`. Las fichas de árabe, hebreo, persa y urdu van dentro de `<div dir="rtl">`, para que GitHub y los navegadores las muestren de derecha a izquierda.

### Género neutro

Las descripciones no marcan el género de quien lee. Los rasgos van como sustantivos («Valentía, impulso y energía», no «Valiente, impulsivo y lleno de energía»), y la frase larga habla del signo, no de la persona («Signo de la iniciativa y el coraje: la tradición le atribuye…»). Se reescribieron así las de español, portugués, francés, italiano, rumano, ruso, ucraniano, polaco, checo, griego, árabe, hebreo, hindi y urdu, y las largas de alemán, neerlandés y sueco (decían «ihn», «hem», «honom»). Los demás idiomas ya eran neutros. Un adjetivo puede quedar cuando acompaña a un sustantivo («espíritu competitivo»).

### Zodiaco occidental

| Signo | Tropical | Sideral | Elemento | Modalidad |
|---|---|---|---|---|
| ♈ Aries | 21/03 – 19/04 | 14/04 – 14/05 | Fuego | Cardinal |
| ♉ Tauro | 20/04 – 20/05 | 15/05 – 14/06 | Tierra | Fijo |
| ♊ Géminis | 21/05 – 20/06 | 15/06 – 15/07 | Aire | Mutable |
| ♋ Cáncer | 21/06 – 22/07 | 16/07 – 16/08 | Agua | Cardinal |
| ♌ Leo | 23/07 – 22/08 | 17/08 – 16/09 | Fuego | Fijo |
| ♍ Virgo | 23/08 – 22/09 | 17/09 – 16/10 | Tierra | Mutable |
| ♎ Libra | 23/09 – 22/10 | 17/10 – 15/11 | Aire | Cardinal |
| ♏ Escorpio | 23/10 – 21/11 | 16/11 – 15/12 | Agua | Fijo |
| ♐ Sagitario | 22/11 – 21/12 | 16/12 – 13/01 | Fuego | Mutable |
| ♑ Capricornio | 22/12 – 19/01 | 14/01 – 12/02 | Tierra | Cardinal |
| ♒ Acuario | 20/01 – 18/02 | 13/02 – 13/03 | Aire | Fijo |
| ♓ Piscis | 19/02 – 20/03 | 14/03 – 13/04 | Agua | Mutable |

**Tropical y sideral.** El zodiaco occidental habitual es el *tropical*: los signos van atados a las estaciones. La astrología védica, la que se usa en la India, Nepal y Bangladés, usa el *sideral*, atado a las estrellas, que hoy va unos 24 días por detrás. Por eso alguien nacido el 3 de abril es Aries en el tropical y Piscis en el sideral. Los nombres en hindi y bengalí (मेष, মেষ…) son los védicos, y sus fichas muestran las dos fechas con su nombre local (सायन/निरयण, সায়ন/নিরয়ণ). Las fechas siderales siguen la entrada habitual del Sol en cada signo (ayanamsa de Lahiri) y, como las tropicales, cambian un día según el año y la hora.

Los símbolos ♈ a ♓ son U+2648 a U+2653. Algunos sistemas los pintan como emoji; para forzar el dibujo de texto, añade U+FE0E detrás.

### Horóscopo chino

Doce animales que se repiten en ciclo. Cada animal es una de las doce *ramas terrestres* (子丑寅…), y cada año combina una rama con uno de los diez *troncos celestes* (甲乙丙…): el ciclo completo dura 60 años y da el elemento del año. 2024 fue 甲辰, Dragón de Madera, y 2026 es 丙午, Caballo de Fuego.

| Animal | Rama | Elemento fijo | Polaridad | Años con su elemento (ejemplo) |
|---|---|---|---|---|
| Rata | 子 Zi | Agua | Yang | 2008 Tierra, 2020 Metal |
| Buey | 丑 Chou | Tierra | Yin | 2009 Tierra, 2021 Metal |
| Tigre | 寅 Yin | Madera | Yang | 2010 Metal, 2022 Agua |
| Conejo | 卯 Mao | Madera | Yin | 2011 Metal, 2023 Agua |
| Dragón | 辰 Chen | Tierra | Yang | 2012 Agua, 2024 Madera |
| Serpiente | 巳 Si | Fuego | Yin | 2013 Agua, 2025 Madera |
| Caballo | 午 Wu | Fuego | Yang | 2014 Madera, 2026 Fuego |
| Cabra | 未 Wei | Tierra | Yin | 2015 Madera, 2027 Fuego |
| Mono | 申 Shen | Metal | Yang | 2016 Fuego, 2028 Tierra |
| Gallo | 酉 You | Metal | Yin | 2017 Fuego, 2029 Tierra |
| Perro | 戌 Xu | Tierra | Yang | 2018 Tierra, 2030 Metal |
| Cerdo | 亥 Hai | Agua | Yin | 2019 Tierra, 2031 Metal |

El *elemento fijo* es el de la rama y no cambia; el *elemento del año* sale del tronco y es el que se usa al decir «Caballo de Fuego». No hay una lista cerrada de años: `zodiaco.animal_chino()` sirve para cualquiera, y las fichas muestran de 1924 a 2043.

**El año empieza en el Año Nuevo lunar**, que cae entre el 21 de enero y el 20 de febrero. Quien nació en enero o principios de febrero puede tener el animal del año anterior. `animal_chino_de_fecha()` lo resuelve con `datos/anio-nuevo-lunar.json`, de 1900 a 2099; `animal_chino()` sigue recibiendo directamente el año lunar y sirve para cualquier año.

Las fechas del Año Nuevo son las de la hora de China (UTC+8). Coinciden en los 200 años dos tablas independientes, las de las bibliotecas `lunardate` 0.2.2 y `LunarCalendar` 0.0.9; 2100 solo lo traía una y quedó fuera. También coinciden las 200 con las calculadas con el Sol y la Luna de `efemerides/` y las reglas del calendario (el solsticio cae en el mes 11 y el mes bisiesto es el que no tiene término principal), con la hora local de Pekín (UTC+7:45:40) hasta 1928 y UTC+8 desde 1929. Ese cambio solo decide 1916: su luna nueva cayó unos 5 minutos después de la medianoche de UTC+8, por eso otras tablas dan el 4 de febrero y no el 3. `animal_chino_de_fecha()` pasa a esa hora un `datetime` con huso horario antes de comparar: las 20:00 UTC del 16/02/2026 ya son el 17/02 en China, año del Caballo. Una fecha o un `datetime` sin huso se toma tal cual.

Algunos idiomas usan otro animal para el mismo lugar del ciclo: en vietnamita el conejo es *Mèo* (gato) y el buey es *Trâu* (búfalo), y en japonés y coreano 羊 es la oveja (*ひつじ*, *양*) donde el español dice cabra. Para el vietnamita hay una ilustración propia del gato (`conejo-vi.svg`), que la galería usa en lugar del conejo; está en `variantes` del signo (ver el esquema).

Los 24 nombres son distintos en cada idioma, y una prueba lo comprueba: si Tauro y el Buey se llaman igual, quien lee no sabe de cuál se habla. Por eso el Buey va como búfalo en árabe (*الجاموس*), hebreo (*תאו*) y finés (*Puhveli*), donde la palabra para buey era la misma de Tauro; el búfalo ya es el animal del ciclo en vietnamita. En suajili, Capricornio es *Mbuzi wa bahari* (cabra marina, que es lo que significa) para no chocar con la Cabra china (*Mbuzi*). Estos cuatro nombres conviene que los confirme una persona nativa.

## Uso

`zodiaco.py` es la fachada: las consultas están en `zodiaco_nucleo/`, un módulo por tema. Para usarlo en otro sitio, copia los dos y `datos/`.

```python
import datetime
import zodiaco

zodiaco.signo_occidental(datetime.date(1990, 4, 3))["id"]                      # 'aries'
zodiaco.signo_occidental(datetime.date(1990, 4, 3), sistema="sideral")["id"]   # 'piscis'

a = zodiaco.animal_chino(2026)
a["signo"]["nombres"]["en"], a["elemento_del_anio"]                            # ('Horse', 'fuego')
datos = zodiaco.cargar_datos()
datos["terminos"][a["elemento_del_anio"]]["ja"]                                # '火'

zodiaco.anios_del_animal("dragon", 2000, 2030)                                 # [2000, 2012, 2024]

# Desde una fecha de nacimiento: antes del Año Nuevo lunar cuenta el año anterior
zodiaco.animal_chino_de_fecha(datetime.date(2026, 2, 16))["signo"]["id"]         # 'serpiente'
zodiaco.animal_chino_de_fecha(datetime.date(2026, 2, 17))["signo"]["id"]         # 'caballo'

# Cúspide: a un día o menos de un cambio de signo, para no afirmar uno que puede estar mal
[s["id"] for s in zodiaco.cuspide(datetime.date(1990, 4, 20))]                 # ['aries', 'tauro']
zodiaco.es_cuspide(datetime.date(1990, 4, 5))                                  # False
```

Más consultas:

```python
zodiaco.nombre_del_anio(2026, "es")         # 'Caballo de Fuego'
zodiaco.nombre_del_anio(2026, "de")         # 'Feuer-Pferd'
zodiaco.nombre_del_anio(2026, "ru")         # 'Лошадь (Огонь)'  (forma genérica: ver abajo)

zodiaco.compatibilidad("rata", "dragon")    # {'relaciones': ['trino'], 'afinidad': 'alta'}
zodiaco.compatibilidad("aries", "libra")    # {'relaciones': ['elementos_complementarios', 'opuestos'], 'afinidad': 'media'}

d = zodiaco.decanato(datetime.date(1990, 4, 3))
d["numero"], d["regente"], d["signo_regente"]["id"]   # (2, 'sol', 'leo')
datos["terminos"][d["regente"]]["fr"]                 # 'Soleil'
```

- **Nombre del año** (`nombre_del_anio`): sale de `nombres_del_ciclo` en los datos, con una plantilla por idioma. Solo en español, inglés, portugués, francés, italiano, alemán, rumano, indonesio, chino y finés hay una forma fija que no depende de género o caso («Caballo de Fuego», «Fire Horse», «火马», «Tulihevonen»); en los demás es la genérica «Animal (Elemento)», y su regla lleva `"idiomatica": false` para que el producto decida si mostrarla.
- **Compatibilidad** (`compatibilidad`): las afinidades de la tradición entre dos signos del mismo zodiaco. En el occidental, mismo elemento (`alta`), elementos complementarios —fuego y aire, tierra y agua— (`alta`), opuestos (`media`) y cuadratura (`baja`); en el chino, trino 三合 y amigos secretos 六合 (`alta`) y choque 六冲 (`baja`). Lo demás es `neutra`. No tiene respaldo científico, como el resto.
- **Decanatos** (`decanato`, `regentes_de_decanatos`, `tramos_de_decanatos`): cada signo se parte en tres tramos de unos 10 días. El regente sigue el orden caldeo (Marte, Sol, Venus, Mercurio, Luna, Saturno, Júpiter, desde Aries), y `signo_regente` el sistema por triplicidad (los tres signos del mismo elemento). Las fichas los muestran con el nombre del astro en cada idioma.

Las funciones devuelven copias de los diccionarios de los datos, que puedes modificar (las `cargar_*()` sí devuelven los datos compartidos), y lanzan excepción si la entrada no es válida (`TypeError` si la fecha no es `datetime.date` o el año no es `int`, `ValueError` si el sistema, el idioma o el signo no existen, o si se comparan signos de zodiacos distintos).

**Husos horarios.** Cada tradición cuenta el día como ella lo define, y no hay una regla única para todas:

| Consulta | Cómo toma el día | Por qué |
|---|---|---|
| `signo_occidental`, `cuspide`, `decanato`, `angel_de_fecha`, `demonio_de_fecha`, `arbol_celta`, `arbol_de_fecha`, `camino_de_vida`, `anio_personal` | El día del calendario de la fecha, tal cual: un `datetime` con huso usa su propio día, sin convertirlo | Van atadas al día en que nació la persona, en su lugar |
| `animal_chino_de_fecha` | Un `datetime` **con** huso se pasa a la hora de China (UTC+8) antes de tomar el día | El Año Nuevo chino se define a esa hora: las 20:00 UTC del 16/02/2026 ya son el 17/02 en China, Caballo |
| `nakshatra_de_instante`, `longitud_de_la_luna` | Es un instante físico: un `datetime` con huso se convierte; uno **sin** huso se toma como UTC; un `date`, a las 12:00 UTC | La Luna está en un sitio concreto en cada instante, sea cual sea el calendario |

En todas, un `date` o un `datetime` **sin** huso se toma tal cual (nadie le inventa un huso), salvo en la Luna, que necesita un instante. Se pensó pasar todo a UTC y se descartó: rompería el año chino en las primeras ocho horas de cada Año Nuevo (medido: los 1 600 instantes probados) y cambiaría el signo de quien nació de noche en América u Oceanía. En PHP un `DateTime` siempre lleva huso, así que `animalChinoDeFecha()` usa el día del huso del objeto y `animalChinoDeInstante()` lo pasa a China.

**Las consultas devuelven copias.** Lo que devuelve `signo_occidental()`, `decanato()`, `angel_de_fecha()`, `arbol_celta()` y las demás es una copia de los datos: puedes modificarla sin que cambien las respuestas siguientes. Las funciones `cargar_*()` (`cargar_datos()`, `cargar_espiritus()`…) sí devuelven los datos compartidos por todas las consultas: no los modifiques. En PHP los arrays se copian al pasarlos, así que no hace falta.

```sh
python3 generar.py              # regenera constelaciones/, constelaciones-sin-fondo/, por-idioma/, revision/, galeria.html y datos/vectores.json
python3 generar.py --comprobar  # falla si lo committeado no coincide con datos/signos.json
python3 -m unittest -v pruebas  # pruebas
php php/pruebas/ejecutar.php    # el port a PHP contra datos/vectores.json
python3 pruebas_navegador.py    # la galería en Chromium (necesita playwright==1.55.0)
```

Para cambiar un nombre, una descripción, una estrella o una figura, edita `datos/signos.json`, ejecuta `python3 generar.py` y revisa el diff de los archivos generados. `--comprobar` también falla si queda un archivo en las carpetas generadas que ya nadie genera.

Las pruebas comprueban, entre otras cosas, que los dos zodiacos cubran el año bisiesto sin huecos ni solapes, el ciclo de 60 años (1900 Rata de Metal, 2024 Dragón de Madera, 2026 Caballo de Fuego), que cada texto esté en el alfabeto de su idioma (detectan un texto pegado en la columna equivocada) y que las descripciones en español no vuelvan a los adjetivos con género. `pruebas_navegador.py` abre la galería en Chromium y, en los 30 idiomas y las dos variantes, comprueba que no haya errores de JavaScript, que carguen las 24 imágenes, que la interfaz salga en el idioma elegido, que árabe, hebreo, persa y urdu vayan de derecha a izquierda y que el vietnamita use el gato. Necesita `pip install playwright==1.55.0` (con `PLAYWRIGHT_SKIP_BROWSER_DOWNLOAD=1`, no baja navegadores) y un Chromium: el de la variable `CHROMIUM` o el primero que encuentre.

Todo corre en CI (`.github/workflows/pruebas-signos-zodiacales.yml`) cuando cambia esta carpeta; la galería, en un job aparte.

### PHP

`php/src/Zodiaco.php` es la misma biblioteca en PHP (8.1 o más): la API, que carga con `require_once` las clases de `php/src/Nucleo/` (copia la carpeta `php/src/` entera, no solo ese archivo). Va sin Composer, pero **necesita la extensión `mbstring`** (en Ubuntu, el paquete `php-mbstring`: no viene con `php-cli`); la extensión `intl` es opcional y solo sirve para que `espirituPorNombre()` ignore los acentos: `require 'php/src/Zodiaco.php';` y `SignosZodiacales\Zodiaco::…`. Lee los mismos `datos/*.json` y devuelve los mismos arrays.

```php
use SignosZodiacales\Zodiaco;

Zodiaco::signoOccidental(new DateTimeImmutable('1990-04-03'))['id'];             // 'aries'
Zodiaco::signoOccidental(new DateTimeImmutable('1990-04-03'), 'sideral')['id'];  // 'piscis'
Zodiaco::animalChino(2026)['elemento_del_anio'];                                 // 'fuego'
Zodiaco::animalChinoDeFecha(new DateTimeImmutable('2026-02-16'))['signo']['id']; // 'serpiente'
Zodiaco::nombreDelAnio(2026, 'es');                                              // 'Caballo de Fuego'
Zodiaco::compatibilidad('rata', 'dragon')['afinidad'];                           // 'alta'
```

Los nombres pasan a camelCase (`signo_occidental` → `signoOccidental`, `anios_del_animal` → `aniosDelAnimal`) y hay una diferencia a propósito: Python distingue un `date` de un `datetime` con huso horario, y PHP no distingue una fecha «sin huso» de otra con huso. Por eso `animalChinoDeFecha()` toma el día de la fecha en su propio huso, y **`animalChinoDeInstante()`** la pasa antes a la hora de China, como hace Python con un `datetime` con huso. Las entradas no válidas lanzan `InvalidArgumentException` (o `TypeError`, por los tipos estrictos).

**Los dos se prueban contra los mismos vectores.** `generar.py` calcula con `zodiaco.py` las respuestas a miles de entradas y las guarda en `datos/vectores.json`; `python3 generar.py --comprobar` falla si el archivo no está al día, y `php php/pruebas/ejecutar.php` falla si PHP da una sola respuesta distinta. La CI corre además PHPStan 2.1 sobre `php/src` (desde `php/`, `phpstan analyse`; nivel y alcance en `php/phpstan.neon.dist`). Si cambias una consulta de Python, regenera los vectores y el port tiene que seguirla (el diff de `vectores.json` dice qué cambió). El primer día que se probó, los vectores atraparon un fallo del port: dos signos del mismo elemento contaban también como «elementos complementarios».

### Los 72 ángeles y los 72 demonios

`datos/espiritus.json` guarda dos listas de 72, que la tradición esotérica reparte por el zodiaco. **No son lo mismo y no vienen del mismo sitio:**

- **Los 72 ángeles** son los del *Shem ha-Mephorash*, «el nombre de 72 letras». La Cábala medieval lo deriva de tres versículos de Éxodo 14:19-21 que tienen 72 letras cada uno; los nombres de los ángeles salen de combinar esas letras. Los versículos son bíblicos; **los nombres de los ángeles, no**: son de la tradición cabalística y cristiano-hermética. Van de ocho en ocho en nueve coros: Serafines, Querubines, Tronos, Dominaciones, Potestades (33 a 40), Virtudes (41 a 48), Principados, Arcángeles y Ángeles, el orden de la tabla del artículo *Shem HaMephorash* de Wikipedia.
- **Los 72 demonios** son los de la *Goetia* (*Ars Goetia*), el primer libro de la *Llave Menor de Salomón* (siglo XVII). Es un grimorio, **no forma parte de la Biblia** ni de su tradición canónica, aunque suele nombrarse junto a los ángeles. Cada uno trae un rango (rey, duque, príncipe, marqués, conde, presidente o caballero; algunos tienen dos) y un número de legiones. La *Goetia* y la *Pseudomonarchia* de Weyer no siempre coinciden en la cifra: aquí se siguió la de Wikipedia (por ejemplo, Belial 80, Vassago 26, Morax 36 y Ose 30).

**El tramo del año.** Cada uno se atribuye a 5° del zodiaco tropical (72 × 5° = 360°), seis por signo desde Aries. Aquí cada signo occidental se parte en seis tramos de fechas casi iguales, y el ángel y el demonio del mismo número comparten tramo: el 1 va del 21/03 al 25/03 (Vehuiah y Bael), y el 72, del 16/03 al 20/03 (Mumiah y Andromalius). Los signos de 31 o 32 días dan un día más a los primeros tramos. **Los tramos son los mismos todos los años**: se reparten en un año de 365 días y el 29 de febrero cuenta con el 28, así que un día no cambia de ángel (ni de decanato) por caer en un año bisiesto. La correspondencia de los demonios con los mismos tramos es del esoterismo moderno (siglos XIX y XX), no de los grimorios, y cada autor reparte las fechas de los ángeles a su manera: son aproximadas, como las de los signos.

**Las cualidades** son lo que la tradición atribuye a cada uno (virtudes y dones en los ángeles; oficios y poderes en los demonios), en tres o cuatro palabras. Cada una es una clave de un **glosario** (`cualidades` en `espiritus.json`) con su traducción a los 30 idiomas, así que «protección» se dice igual en todas las fichas, y se ven y se corrigen en un solo sitio. Se unen con el separador de cada idioma (`، ` en árabe, persa y urdu; `、` en chino y japonés).

> **Lo que no está verificado.** Escribí los nombres, los rangos, las legiones y las cualidades **de memoria**, a partir de lo que circula de estas dos tradiciones, y **no los contrasté con las fuentes primarias**. Las grafías de los nombres varían entre autores (Haziel, Hasiel; Samigina, Gamigin; Uvall, Vual…), los resúmenes de cualidades también, y las traducciones a los 30 idiomas, como todas, **no las revisó una persona nativa**. Antes de mostrarlo a usuarios hay que contrastarlo con una fuente, y las fichas lo dicen en cada tabla («Solo referencia cultural»). Es contenido cultural e histórico: no tiene respaldo científico.
>
> **Contraste parcial (17/11/2026).** Comparé los datos con los artículos de Wikipedia en inglés *Shem HaMephorash* (tabla de los ángeles de Reuchlin, emparejados por Rudd con los demonios) y *List of demons in the Ars Goetia*. Resultado: el **orden** de los 72 ángeles y su emparejamiento con los 72 demonios coincide en las 71 filas que pude leer de la tabla (la 72, Mumiah con Andromalius, la confirma el propio artículo de la Goetia); los **rangos** no contradicen a la fuente; los nombres que difieren (28 ángeles y 12 demonios) son **variantes de grafía** (Jelial/Jeliel, Poiel/Poyel, Gamigin/Samigina, Auns/Amy, Cimeries/Kimaris…). Las **legiones** diferían en cuatro casos (Belial, Vassago, Morax/Marax y Ose) y el 22/11/2026 se alinearon con Wikipedia, aunque las fuentes mismas se contradicen entre ediciones (Goetia frente a Weyer) y no pude confirmar cuál sigue cada cifra. El 26/12/2026 comparé las 72 cifras y los rangos con la lista completa de Wikipedia y con la edición de 1916 que está en Wikisource: se corrigió Flauros (de 20 a 36) y ahora las 72 coinciden con Wikipedia; la edición de 1916 da otra cifra en tres (Marax 30, Valac 38 y Belial 50). Las **cualidades** y sus traducciones siguen sin contrastar.

```python
a = zodiaco.angel_de_fecha(datetime.date(1990, 4, 3))
a["angel"]["nombre"], a["coro"], a["tramo"]        # ('Sitael', 'serafines', [[3, 31], [4, 4]])
zodiaco.demonio_de_fecha(datetime.date(1990, 4, 3))["demonio"]["nombre"]   # 'Vassago'
zodiaco.tramos_de_espiritus("aries")               # [[[3, 21], [3, 25]], [[3, 26], [3, 30]], …]
zodiaco.cualidades_de("angel", 3, "es")            # 'Construcción, protección, nobleza'
zodiaco.cualidades_de("demonio", 1, "en")          # 'Invisibility, wisdom'
zodiaco.espiritu_por_nombre("Jelial")["entrada"]["numero"]   # 2 (la grafía de Reuchlin: el ángel se llama Jeliel)
zodiaco.espiritu_por_nombre("nadie")               # None
```

**Buscar por nombre.** `espiritu_por_nombre(nombre)` devuelve `{"tipo": "angel" | "demonio", "entrada": …}` o `None`. Ignora mayúsculas, acentos, guiones y espacios (`Nith Haiah` encuentra a Nith-Haiah), y también encuentra las grafías alternativas que guarda el campo `alias` (28 ángeles y 12 demonios, las que difieren en la tabla de Reuchlin de Wikipedia). Un nombre o alias no puede ser de dos entradas: `validar_espiritus()` lo exige. En PHP, `Zodiaco::espirituPorNombre()`; los acentos se quitan con la extensión `intl`.

En PHP: `Zodiaco::angelDeFecha()`, `demonioDeFecha()`, `tramosDeEspiritus()` y `cualidadesDe()`. Cada ficha de `por-idioma/` trae las dos tablas (número, nombre, coro o rango, legiones, fechas y cualidades) en su idioma.

Para corregir una cualidad, edita su traducción en `cualidades`; para cambiar las de un ángel o un demonio, su lista de claves; luego `python3 generar.py`. `validar_espiritus()` exige 72 de cada uno numerados en orden, que cada clave esté en el glosario y que no sobre ninguna, los 30 idiomas en cada texto y rangos de la lista.

### Los árboles

`datos/arboles.json` reúne **tres sistemas distintos** que asocian árboles con la fecha de nacimiento. No vienen del mismo sitio, y **solo uno es una tradición antigua**:

- **El calendario celta de los árboles** (`arbol_celta`). Trece meses de 28 días, cada uno con un árbol y una letra del alfabeto ogham (abedul/Beth del 24/12 al 20/01, serbal/Luis del 21/01 al 17/02…) y el 23 de diciembre aparte, sin árbol. **No es un calendario celta antiguo**: lo inventó el poeta Robert Graves en *La diosa blanca* (1948), tomando los nombres de árboles que el ogham, un alfabeto irlandés antiguo, daba a sus letras. Los estudiosos lo descartan como práctica histórica. Las fechas de arriba salen de la versión más repetida (varias fuentes coinciden); hay variantes, por ejemplo una que empieza en Samhain.
- **El horóscopo de los árboles** (`arbol_de_fecha`). El más popular, que se presenta como «druídico» o «galo». Son 21 árboles con uno, dos o tres tramos de fechas cada uno (el álamo tiene tres), y cuatro de un solo día, los de los equinoccios y los solsticios: roble el 21/03, abedul el 24/06, olivo el 23/09 y haya el 22/12. Tampoco es antiguo: es una creación moderna del siglo XX. Las fuentes no se ponen de acuerdo en las fechas ni en los rasgos; la lista y los tramos de aquí son los de la versión más repetida, y el 29 de febrero se cuenta en el pino.
- **Los árboles de los nakshatras** (`nakshatra_de_instante`). Aquí sí hay tradición: en la astrología védica cada una de las 27 mansiones lunares tiene un árbol, y existen jardines de los 27 (*nakshatravana*). Pero **no depende de la fecha, sino de dónde está la Luna al nacer**, y la Luna cambia de nakshatra casi cada día.

**La Luna.** Para el tercer sistema, `longitud_de_la_luna()` calcula la longitud eclíptica de la Luna con la serie abreviada de Meeus (32 términos) y la pasa al zodiaco sideral con el ayanamsa de Lahiri. Comparada con una efeméride real (`ephem`) en 20 000 instantes entre 1900 y 2100, el error máximo fue de 0,05° (unos 4 minutos de movimiento de la Luna), frente a los 13,33° de cada nakshatra. Aun así, **hace falta el instante del nacimiento**: con solo una fecha se toma el mediodía UTC y puede salir el nakshatra del día anterior o del siguiente. Un `datetime` sin huso se toma como UTC.

> **Lo que no está verificado.** Intenté contrastar las tres listas con la web, y solo pude en parte (algunas páginas solo las leí por un resumen automático, y ninguna es una fuente primaria):
> - **Calendario celta:** las fechas de los 13 meses coinciden con las de varias fuentes. El 17/11/2026 comprobé en el artículo *Ogham* de Wikipedia el árbol de 12 de las 13 letras (abedul, serbal, fresno, aliso, sauce, espino, roble, acebo, avellano, vid, hiedra, saúco); en la 13.ª (Ngetal) la tradición medieval da «retama o helecho» y aquí va «carrizo», la lectura de Graves. Esa misma fuente presenta las teorías de Graves como desacreditadas, y no encontré en Wikipedia un artículo con las fechas del calendario, así que **las fechas siguen sin contrastarse con una fuente primaria**.
> - **Horóscopo de los árboles:** el 25/12/2026 comparé los 21 árboles y sus fechas con dos listas en inglés, la de [druidry.org](https://druidry.org/resources/nature-and-the-celtic-tree-calendar) y la de Her Campus (de esta solo pude leer un resumen automático). Los 21 árboles y sus tramos coinciden con la segunda, salvo el 1 de enero, que aquí es del manzano, como en la primera. La primera cambia más: pone almez donde aquí va el cedro y jazmín (1–14 de mayo y 3–11 de noviembre) donde aquí van el álamo y el nogal, y en diciembre corre un día la higuera (hasta el 20), el haya (el 21) y el manzano (desde el 22). Son variantes de una creación moderna: ninguna es la «correcta».
> - **Nakshatras:** las fuentes **no coinciden** en el árbol de muchos. El 25/12/2026 comparé los 27 con la tabla del artículo [*Nakshatravana*](https://en.wikipedia.org/wiki/Nakshatravana) de Wikipedia y con la de [eSamskriti](https://esamskriti.com/e/Culture/Indian-Culture/NAKSHATRAVAN-1.aspx) (esta, por un resumen automático). En 12 (Ashwini, Ardra, Ashlesha, Uttara Phalguni, Hasta, Vishakha, Jyeshtha, Mula, Purva Ashadha, Dhanishta y los dos Bhadrapada) el dato es `"variable": true` y las fichas los marcan con asterisco; dos de ellos, Uttara Phalguni (*Ficus virens*) y Purva Ashadha (*Saraca asoca*), no salen en ninguna de las dos tablas. El árbol de los otros 15 sale en las dos (a veces con un sinónimo botánico o con otra especie del mismo bambú), aunque Wikipedia da además alternativas regionales en algunos. Los rasgos de cada nakshatra son resúmenes habituales escritos de memoria.
> - **Los rasgos** de los árboles del horóscopo y del calendario celta son los que repite la tradición popular, escritos de memoria y no contrastados.
> - **Los nombres de los árboles en los 30 idiomas** no los revisó una persona nativa; en varios idiomas poco comunes usé la transliteración del nombre inglés cuando no conocía uno propio. Los nakshatras y sus árboles se muestran con su nombre sánscrito o hindi y su nombre científico, sin traducir.
>
> Como todo lo demás, son referencias culturales divertidas, sin respaldo científico.

```python
a = zodiaco.arbol_celta(datetime.date(1990, 4, 3))
a["mes"]["ogham"], a["arbol"]["nombres"]["es"], a["arbol"]["cientifico"]   # ('Fearn', 'aliso', 'Alnus glutinosa')
zodiaco.arbol_celta(datetime.date(2025, 12, 23))                           # None: el «día del año»
h = zodiaco.arbol_de_fecha(datetime.date(1990, 4, 3))
h["arbol"]["nombres"]["es"], h["tramo"]                                    # ('serbal', [[4, 1], [4, 10]])
n = zodiaco.nakshatra_de_instante(datetime.datetime(1992, 4, 12, tzinfo=datetime.timezone.utc))
n["nakshatra"]["nombre"], n["nakshatra"]["arbol"]                          # ('Ashlesha', 'Nagkesar')
zodiaco.rasgos_de("horoscopo", "olivo", "es")                              # 'Equilibrio, sabiduría, paz'
```

En PHP: `Zodiaco::arbolCelta()`, `arbolDeFecha()`, `nakshatraDeInstante()`, `longitudDeLaLuna()` y `rasgosDe()`; un `DateTime` de PHP siempre es un instante. Cada ficha de `por-idioma/` trae las tres tablas. Los rasgos usan los glosarios de `arboles.json` y de `espiritus.json` (los conceptos que ya estaban en el segundo no se repiten: `validar_arboles()` lo exige).

### Numerología

Un extra pequeño: `camino_de_vida(fecha)` da el **número del camino de vida** de una fecha de nacimiento, y `anio_personal(fecha, anio)`, el número del año personal de quien nació en ella.

- **El camino de vida** se calcula sumando **todos los dígitos** del día, el mes y el año, y repitiendo con el resultado hasta quedar en uno solo; **11, 22 y 33 («números maestros») se conservan**. Sale uno de 12 números: 1 a 9, 11, 22 y 33. Por ejemplo, el 3/04/1990 suma 1+9+9+0+4+3 = 26 → 2+6 = 8, y el 19/01/1980 suma 1+9+8+0+1+1+9 = 29 → 2+9 = 11. **Hay otras formas de calcularlo**, como reducir antes el día, el mes y el año por separado, que a veces dan otro número; aquí se usa la de «sumar todos los dígitos».
- **El año personal** suma los dígitos del día y el mes de nacimiento y los del año que se consulta, y se reduce a uno solo, sin números maestros: va de 1 a 9. Para 2026 y el 3/04, es 3+4+2+0+2+6 = 17 → 8.
- **De dónde viene.** Se atribuye a Pitágoras, pero la numerología actual es del siglo XX y **no tiene respaldo científico**: no hay un texto antiguo que dé estos significados a los números.
- **Qué no hay.** No calcula el número de un nombre (exigiría transliterar nombres de cualquier alfabeto), solo de fechas.
- **Los rasgos** de cada número son los resúmenes habituales de la numerología popular, escritos de memoria y no contrastados con una fuente. Reutilizan los glosarios que ya estaban traducidos (no hay conceptos nuevos), así que las traducciones tampoco las revisó una persona nativa.

```python
zodiaco.camino_de_vida(datetime.date(1990, 4, 3))        # 8
zodiaco.camino_de_vida(datetime.date(1980, 1, 19))       # 11
zodiaco.anio_personal(datetime.date(1990, 4, 3), 2026)   # 8
zodiaco.rasgos_de_numero(11, "es")                       # 'Intuición, inspiración, idealismo'
zodiaco.reducir_numero(29), zodiaco.reducir_numero(29, maestros=False)   # (11, 2)
```

En PHP: `Zodiaco::caminoDeVida()`, `anioPersonal()`, `rasgosDeNumero()` y `reducirNumero()`. Cada ficha de `por-idioma/` termina con la tabla de los 12 números.

### Versión y revisión

`datos/signos.json` lleva `version` (versionado semántico: mayor si cambia el esquema o lo que devuelven las consultas, menor si se agregan datos o funciones, parche si se corrige un texto) y `CHANGELOG.md` cuenta qué cambió. `generar.py --comprobar` falla si la primera entrada del `CHANGELOG.md` no coincide con `version`: no se puede cambiar una sin la otra.

**Decisión: no habrá revisión con personas nativas.** Los 30 idiomas se quedan en `sin_revisar` y las fichas lo avisan; las traducciones se mantienen con las comprobaciones automáticas de `generar.py` y las pruebas. Los paquetes de abajo se conservan como referencia, por si algún día se retoma.

**Para revisar un idioma** hay un paquete listo: `revision/<código>.csv` (por ejemplo `revision/sw.csv`), con una fila por texto y seis columnas: `donde` (la clave del texto en los datos), `es`, `en`, `texto` (el del idioma), y `correccion` y `nota`, vacías. Quien revise abre el CSV en una hoja de cálculo, deja `correccion` vacía si el texto está bien, escribe el texto corregido si no, y usa `nota` para dudas o explicaciones. Son 389 textos por idioma: los nombres y descripciones de los 24 signos, los términos de la interfaz, el glosario de los 72 ángeles y demonios, el de los árboles con sus nombres, y la numerología. El archivo se regenera con `python3 generar.py`, así que **no se edita en el repositorio**: se devuelve relleno (por correo, por un PR aparte, como se quiera) y las correcciones se aplican a mano en `datos/*.json`, con la clave de `donde` para encontrar cada texto. Después, el idioma se marca como revisado:

**Revisar una traducción.** Cuando una persona nativa revise un idioma, cambia su entrada en `revision` de `datos/signos.json`:

```json
"es": { "estado": "revisado", "por": "Nombre Apellido", "fecha": "2026-10-26" }
```

`por` y `fecha` (AAAA-MM-DD) son obligatorios si el estado es `revisado`. Luego `python3 generar.py` actualiza la ficha y el índice, y se apunta en `CHANGELOG.md` (versión menor, o parche si solo cambia esto) con la misma versión en `datos/signos.json`.

## Decisiones que conviene no perder

Están repartidas por el texto; aquí van juntas, con dónde se explica cada una.

| Tema | Decisión | Dónde |
|---|---|---|
| Huso horario | Cada tradición cuenta el día como ella lo define: el año chino a la hora de China, la Luna en UTC. No se unificó todo en UTC porque rompe el año chino. | «Husos horarios», en «Uso» |
| Fechas de los tramos (decanatos, los 72) | Un año de 365 días: el 29/02 cuenta con el 28/02, así que ningún día cambia por caer en año bisiesto. | «Los 72 ángeles y los 72 demonios» |
| Legiones de los demonios | Se siguen las cifras de Wikipedia (Belial 80, Vassago 26, Morax 36, Ose 30, Valac 30), aunque las ediciones de la *Goetia* y de Weyer no coinciden. | «Los 72 ángeles y los 72 demonios» |
| Revisión de los idiomas | No habrá revisión con personas nativas: los 30 idiomas siguen en `sin_revisar` y las fichas lo avisan. Los paquetes de `revision/` se conservan como referencia. | «Versión y revisión» |
| Árboles y nakshatras | Las fuentes dan variantes y no hay una lista «correcta»: se dejan como están, y los 12 nakshatras en que no coinciden llevan `"variable": true`. | «Los árboles» |
| Palabras repetidas | Una ficha no puede decir dos veces la misma palabra en un idioma: lo comprueba `generar.py --comprobar`. | `_errores_de_ficha()` en `generar_validar_textos.py` |
| Todo es referencia cultural | Nada de esto tiene respaldo científico; las fichas lo dicen en cada tabla. | todo el README |

## Esquema de `datos/espiritus.json`

```jsonc
{
  "terminos": { "coro_serafines": { "es": "Serafines", … }, "rango_rey": {…}, "col_nombre": {…}, "separador": {…},
                "angeles_titulo": {…}, "angeles_nota": {…}, … },       // textos de las tablas × 30 idiomas
  "cualidades": { "proteccion": { "es": "protección", "en": "protection", … }, … },   // el glosario: 158 claves
  "angeles":  [ { "numero": 1, "id": "vehuiah", "nombre": "Vehuiah", "cualidades": ["voluntad", "comienzos", "energia"] },
                { "numero": 2, "id": "jeliel", "nombre": "Jeliel", "alias": ["Jelial"], "cualidades": […] }, … ],   // «alias» es opcional (también en los demonios)
  "demonios": [ { "numero": 1, "id": "bael", "nombre": "Bael", "rangos": ["rey"], "legiones": 66,
                 "cualidades": ["invisibilidad", "sabiduria"] }, … ]
}
```

El coro de un ángel y su signo salen del número (de ocho en ocho y de seis en seis), por eso no se guardan.

## Esquema de `datos/arboles.json`

```jsonc
{
  "terminos": { "celta_titulo": { "es": "Calendario celta de los árboles", … }, "celta_nota": {…}, "col_arbol": {…}, "separador": {…}, … },
  "rasgos":   { "fuerza": { "es": "fuerza", "en": "strength", … }, … },     // los 60 conceptos que no están en espiritus.json
  "arboles":  { "roble": { "cientifico": "Quercus robur", "nombres": { "es": "roble", … } }, … },   // 29 árboles × 30 idiomas
  "calendario_celta": { "dia_sin_arbol": [12, 23],
                        "meses": [ { "id": "beth", "ogham": "Beth", "arbol": "abedul", "desde": [12, 24], "hasta": [1, 20],
                                     "rasgos": ["comienzos", "pureza", "renacimiento"] }, … ] },
  "horoscopo": [ { "arbol": "abeto", "tramos": [[[1, 2], [1, 11]], [[7, 5], [7, 14]]], "rasgos": ["misterio", …] }, … ],
  "nakshatras": [ { "numero": 1, "id": "ashwini", "nombre": "Ashwini", "arbol": "Kuchila", "cientifico": "Strychnos nux-vomica",
                    "variable": true, "rasgos": ["rapidez", "iniciativa", "curacion"] }, … ]
}
```

`validar_arboles()` exige que los 13 meses cubran el año sin huecos ni solapes (cada uno de 28 días, y el 23/12 fuera), que el horóscopo cubra cada uno de los 366 días exactamente una vez, 27 nakshatras en orden, todos los idiomas en cada texto, que cada rasgo esté en un glosario y que no sobre ninguno.

## Esquema de `datos/numerologia.json`

```jsonc
{
  "terminos": { "titulo": { "es": "Numerología: el camino de vida", … }, "nota": {…}, "col_numero": {…}, "col_rasgos": {…}, "separador": {…} },
  "numeros":  [ { "numero": 1, "rasgos": ["liderazgo", "independencia", "iniciativa"] }, … ]   // 1 a 9, 11, 22 y 33
}
```

Los rasgos son claves de los glosarios de `arboles.json` y `espiritus.json`; `validar_numerologia()` exige los 12 números en orden, que cada clave exista y que dos rasgos de un número no se digan igual en ningún idioma.

## Esquema de `datos/signos.json`

```jsonc
{
  "version": "X.Y.Z",                                               // la de CHANGELOG.md
  "revision": { "es": { "estado": "sin_revisar" }, … },             // los 30 idiomas; «revisado» lleva «por» y «fecha»
  "terminos": { "fuego": { "es": "Fuego", "en": "Fire", … }, … },   // elementos, modalidades, yin/yang, los 7 astros
                                                                    // y los textos de la galería y las fichas × 30 idiomas
  "nombres_del_ciclo": { "es": { "plantilla": "{animal} de {elemento}", "idiomatica": true }, … },
                       // también "elision" (fr, it: «d'Eau») y "elementos" (de: «Erd-Ochse»)
  "troncos": [ { "hanzi": "甲", "pinyin": "Jia", "elemento": "madera", "polaridad": "yang" }, … ],  // los 10, en orden
  "signos": [
    {
      "id": "aries",                  // único; es el nombre del SVG
      "tipo": "occidental",           // o "chino"
      "simbolo": "♈",                 // solo occidental
      "tropical": { "desde": [3, 21], "hasta": [4, 19] },   // [mes, día]; solo occidental
      "sideral":  { "desde": [4, 14], "hasta": [5, 14] },
      "elemento": "fuego",            // clave de "terminos"; en el chino, el elemento fijo de la rama
      "modalidad": "cardinal",        // solo occidental
      // solo chino: "rama": { "hanzi": "子", "pinyin": "Zi" }, "polaridad": "yang"
      "nombres":              { "es": "Aries", … },     // 30 idiomas
      "descripciones":        { "es": "Valentía, …", … },
      "descripciones_largas": { "es": "Signo de …", … },
      "constelacion": { "estrellas": [[x, y], …], "lineas": [[i, j], …] },  // viewBox 200×200
      "figura": ["M64 92 C60 66 …", …],                 // trazos SVG ("d"); los que acaban en Z se rellenan
      "variantes": { "vi": { "constelacion": {…}, "figura": […] } }  // opcional: otra ilustración para un idioma
    }
  ]
}
```

Los signos chinos van en el orden del ciclo (Rata primero) y `zodiaco.py` depende de ese orden; lo comprueban las pruebas. Los occidentales van desde Aries, cada uno a continuación del anterior: los decanatos, los 72 y la compatibilidad salen de su posición, y `generar.py` falla si cambia el orden. Los campos se validan en `generar.validar_signos()`, que también exige 12 signos de cada tipo y que los occidentales cubran el año sin huecos ni solapes. Cualquier cambio de esquema debe tocar ahí, en las pruebas y en este README.

## Las ilustraciones

Son **esquemas** de 200×200 unidades dibujados a mano: la figura (en trazo fino) y las estrellas (unidas por líneas) se ven bien juntas, pero no están a escala, no tienen magnitud ni distancia real, y no son las coordenadas astronómicas de las estrellas.

- `constelaciones/`: sobre un cuadro de cielo nocturno, con un fondo de estrellas y brillo en las principales. Los ids internos son únicos por archivo (`fondo-aries`, `brillo-aries`), así que se pueden incrustar varios en una misma página.
- `constelaciones-sin-fondo/`: transparente, sin colores fijos y sin ids. Todo se pinta en `currentColor`, así que toma el color del texto que lo rodea y sirve en tema claro, en tema oscuro o como icono.
- `galeria.html`: las 25 ilustraciones con un selector de idioma y de variante. No carga nada de fuera; ábrela desde esta carpeta para que encuentre los SVG. Toda la página cambia al idioma elegido —título, selectores, secciones, nombres y descripciones—, con dirección de derecha a izquierda en árabe, hebreo, persa y urdu.

**No llevan texto.** No tienen etiqueta, `<title>` ni `<desc>`, para que un lector de pantalla no lea español a quien usa otro idioma. El nombre accesible lo pone quien muestra el SVG, con `nombres[idioma]`:

```html
<img src="constelaciones/aries.svg" alt="Aries" width="200" height="200">

<!-- Incrustado: role y etiqueta en el idioma de quien lo ve -->
<svg role="img" aria-label="Овен" viewBox="0 0 200 200">…</svg>

<!-- Variante sin fondo, incrustada: toma el color del CSS -->
<span style="color: #8a6d3b"><svg role="img" aria-label="Aries" viewBox="0 0 200 200">…</svg></span>
```

`currentColor` solo hereda el color cuando el SVG está incrustado en el HTML. Dentro de un `<img>` se pinta negro.

El fondo de estrellas y el tamaño de cada estrella salen de `generar.numeros()`, que usa SHA-256 y no depende de la versión de Python: el resultado es el mismo en cada ejecución y en cada máquina, y una prueba fija sus primeros valores. Las estrellas de fondo son puntos agrupados por brillo y tamaño en unos pocos trazos, así que cada SVG con fondo pesa unos 3,5 KB; una prueba avisa si alguno pasa de 4,5 KB.
