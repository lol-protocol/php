# Módulo de Revisión de Contenido Difamatorio

[![Tests](https://github.com/lol-protocol/php/actions/workflows/pruebas-defamatory-content-review.yml/badge.svg?branch=master)](https://github.com/lol-protocol/php/actions/workflows/pruebas-defamatory-content-review.yml)

Detecta insultos, léxico soez y construcciones de ridiculización en nombres y
apellidos de personas, para plataformas de información genealógica.

- **11 tipos de riesgo** — no sólo *cuánto* ofende un término, sino *de qué modo*.
- **33 idiomas** identificados por código ISO 639-3, con más de 8.000 términos.
- **Modelo de parentesco lingüístico** — validación cruzada entre lenguas
  emparentadas, con la coincidencia ponderada por su afinidad léxica.
- **Protección de apellidos legítimos** — «Cerda», «Moro» o «Savage» son linajes
  reales; nunca se rechazan en automático.
- **Detección de fusión fonética** — «Elba Gina» → «el vagina», «Felipe Lotas»
  → «Feli-pelotas»: nombre y apellido, ninguno ofensivo por separado, que al
  leerse seguidos componen otra palabra.
- **Chat y textos libres**: insultos, amenazas, contenido sexual,
  **acusaciones contra personas** («Fulano estafó a mi familia», «fue
  condenado», «tiene sida»), **datos sensibles** de un tercero (salud,
  orientación sexual, religión, origen, filiación, deudas) y **datos
  personales** (RUT, teléfono, correo, dirección), que van a revisión humana.

Por qué existe esta librería: [`docs/ORIGEN.md`](docs/ORIGEN.md). Qué protege y
qué no, y qué tiene que hacer la plataforma por fuera del código:
[`docs/RIESGOS.md`](docs/RIESGOS.md). Por qué la privacidad y la honra importan
en todo el proyecto: [`../PRIVACIDAD-Y-HONRA.md`](../PRIVACIDAD-Y-HONRA.md).

---

## Instalación

```bash
composer install
```

Requiere PHP >= 8.1 y la extensión `mbstring`. La extensión `intl` es opcional:
sin ella el japonés, el cantonés y el tailandés sólo se reconocen por palabra
suelta (ver «Idiomas sin espacios»).

`composer.json` declara `ext-mbstring` y `ext-ctype` como requisitos, así que Composer avisa si falta una.

**Sin Composer.** Quien usa la librería desde otra carpeta del repositorio (hoy `url-routing/` y `sistema-nuevo/`)
la carga con `Loader`, que no depende de nada:

```php
require __DIR__ . '/../defamatory-content-review/src/Loader.php';

if (\DefamatoryContentReview\Loader::exists(__DIR__ . '/../defamatory-content-review')) {
    \DefamatoryContentReview\Loader::register(__DIR__ . '/../defamatory-content-review');
}
```

`exists()` dice si la carpeta trae la librería (un revisor de chat en `src/Chat`) y `register()` instala el cargador una
sola vez por carpeta.

## Uso

```php
use DefamatoryContentReview\DefamatoryContentReviewer;

$reviewer = DefamatoryContentReviewer::create(__DIR__ . '/config', 'spa');

$result = $reviewer->validateFullName('Zoila', 'Cerda');
$report = $reviewer->getDetailedReport($result);

$report['severity'];   // medium
$report['decision'];   // review
$report['recommendation'];
// Revisión humana: coincide con términos ofensivos (animal) pero también
// con apellidos documentados.
```

---

## Tipos de riesgo

Cada término declara *qué clase* de agravio supone, además de su severidad.
Una comparación con un animal y un insulto étnico no son el mismo problema y
no deberían tratarse con el mismo procedimiento.

| Tipo | Qué recoge | Ejemplo (es) |
|---|---|---|
| `animal` | Comparaciones con animales de forma despectiva | cerda, burro, sabandija |
| `intelectual` | Insultos sobre inteligencia o capacidad mental | idiota, zopenco, subnormal |
| `fisico` | Insultos sobre apariencia o características físicas | adefesio, gordinflón, esperpento |
| `discapacidad` | Insultos relacionados con discapacidades | tullido, jorobado, cegato |
| `moral` | Insultos sobre moralidad o comportamiento | bastardo, canalla, estafador |
| `genero` | Insultos basados en género o identidad sexual | maricón, furcia, marimacho |
| `ordinario` | Palabras vulgares u ordinarias | mierda, gilipollas, coño |
| `burlesco` | Términos usados para burlarse o ridiculizar | vejestorio, mamarracho, **zurdo** |
| `etnico` | Insultos basados en etnia u origen | sudaca, negrata, charnego |
| `religioso` | Insultos relacionados con religión | hereje, blasfemo, endemoniado |
| `fonetico` | Nombre y apellido, leídos seguidos, componen otra palabra | Elba Gina → «el vagina» |

Las definiciones viven en `config/risk-categories.php`: `RiskReportBuilder` las
lee de ahí para el desglose de `getDetailedReport()`.

### Severidad y decisión

Cada palabra trae su propia severidad (`low` / `medium` / `high`); por defecto,
la del nombre completo es la del **peor** término hallado (no la suma de
todos). La severidad se traduce luego en una acción:

| Severidad | Decisión | Salvo que… |
|---|---|---|
| `none` | `accept` | |
| `low` | `accept_with_flag` | |
| `medium` | `review` | |
| `high` | `reject` | haya colisión con apellido, o la detección sea sólo fonética → `review` |

Ninguno de estos números está grabado en la clase del motor: pesos,
cortes de banda, reglas de decisión y modo de agregación viven en un
objeto `ScoringPolicy` aparte, pensado para ajustarse sin tocar
`DefamatoryContentReviewer`. Ver la sección **Ajustar la sensibilidad del
filtro (`ScoringPolicy`)** más abajo.

### Ridiculización

Algunos rasgos no son insulto por sí solos y sólo ofenden usados como mote —
sobre todo combinados de forma contradictoria, como el «Zurdo Diestro» clásico.
Van marcados `burlesco` con severidad `low`: se señalan sin bloquear.

```php
$reviewer->validateFullName('Zurdo', 'Diestro')->getSeverity();  // low
$reviewer->decide($result);                                      // accept_with_flag
```

### Fusión fonética: cuando el agravio vive en la unión

Hay un fenómeno bien documentado de humor —y a veces difamación— con nombres:
"Elba Gina", "Felipe Lotas", "Dolores Delano", "Susana Oria". Ninguno de los
dos campos es ofensivo por separado; leídos seguidos, sin la pausa que marca
dónde termina uno y empieza el otro, forman una palabra distinta:

```
Elba Gina     → "elvagina"   → contiene "vagina"
Felipe Lotas  → "felipelotas" → contiene "pelotas"
Susana Oria   → "susanaoria"  → contiene "zanahoria" (z/s y h muda se pliegan igual)
```

El módulo lo detecta plegando cada campo a una forma fonética aproximada
(`SpanishPhoneticFolder`: unifica b/v, s/z/c suave, ll/y, h muda, y el sonido de j y
de g suave) y buscando términos del diccionario que **crucen la frontera**
entre el nombre y el apellido plegados. Además, la coincidencia tiene que
leerse como tal: debe **tocar el principio o el final** del nombre completo y
tomar **al menos 2 letras de cada lado**. Un término enterrado en medio
(«Emine Kaya» → «inek», «Siti Kusuma» → «tikus») o que sólo roza la unión
(«Ana O…» → «anão») no se percibe al leer, y disparaba con nombres reales
comunes (ver `CommonNamesFalsePositiveTest`):

```php
$result = $reviewer->validateFullName('Elba', 'Gina');

$result->isValid();                     // false
$result->hasOnlyPhoneticDetections();   // true — es inferencia, no coincidencia literal
$result->getPhoneticFusionTerms();      // [{term: 'vagina', riskType: 'fonetico', ...}]

$reviewer->decide($result);             // 'review' — nunca 'reject' sólo por esto
```

**La exigencia de cruce es la salvaguarda.** "ano" cae entero dentro de
«Mariano», «Luciano», «Adriano», «Cristiano», «Emiliano» — apellidos y nombres
perfectamente corrientes. Sin esa exigencia, cualquiera de ellos dispararía
una alerta falsa. El detector sólo cuenta una coincidencia si empieza antes de
la frontera entre los dos campos y termina después:

```php
// "ano" aparece en "Mariano", pero entero dentro del apellido: no cruza.
$reviewer->validateFullName('Juan', 'Mariano')->isValid();  // true

// "vagina" aparece a caballo entre "Elba" y "Gina": sí cruza.
$reviewer->validateFullName('Elba', 'Gina')->isValid();     // false
```

También cubre variantes ortográficas de un solo campo que suenan igual a un
término del diccionario (evasivas o no): "Cojes" frente a la entrada "Coges".

```php
$reviewer->validateFullName('Paco', 'Cojes');
// getPhoneticVariantTerms() — no es fusión: cae entero en el apellido,
// pero con otra grafía del mismo sonido.
```

### Diecisiete idiomas, diecisiete fonéticas distintas

Cubre 17 de los 22 idiomas en script latino (de 33 soportados) — cada uno con su
propio folder (`SpanishPhoneticFolder`, `PortuguesePhoneticFolder`,
`ItalianPhoneticFolder`, `FrenchPhoneticFolder`, `GermanPhoneticFolder`,
`CzechPhoneticFolder`, `SlovakPhoneticFolder`, `DanishPhoneticFolder`,
`NorwegianPhoneticFolder`, `SwedishPhoneticFolder`, `FinnishPhoneticFolder`,
`HungarianPhoneticFolder`, `IndonesianPhoneticFolder`,
`TurkishPhoneticFolder`, `PolishPhoneticFolder`, `DutchPhoneticFolder`,
`RomanianPhoneticFolder`), seleccionado por `PhoneticFolderRegistry` según el
idioma activo. No son la misma clase con distinto nombre: cada fonética
tiene sus propias confusiones reales, y aplicar las reglas de una a otra
produciría colisiones falsas.

**Las cinco fonéticas originales:**

| | español | portugués | italiano | francés | alemán |
|---|---|---|---|---|---|
| b/v | se confunden | **no** se confunden | **no** se confunden | **no** se confunden | **no** se toca (bimodal: "Vater"/"Vase") |
| s/z/c suave | se confunden | se confunden | **no** se confunden | ç/ce/ci/cy → s | — |
| h | muda | muda | endurece c/g (che, chi) — nunca se borra | siempre muda | **no** se toca (bimodal: alarga vocal o inicial audible) |
| g suave / j | se aspira, se borra | sonido audible, se unifica (no se borra) | — | sonido audible, se unifica (no se borra) | — |
| otras reglas propias | — | — | — | qu→k, ph→f, protege "ch" (sonido "sh") | ä/ö/ü/ß → grafía alternativa real (ae/oe/ue/ss); w→v sin excepciones |

**Los doce idiomas añadidos después**, cada uno con una sola ambigüedad (o
un par) verdaderamente sistemática — casi siempre la que un hablante nativo
aprendió de memoria en la escuela porque el oído no la resuelve solo:

| Idioma | Qué pliega | Por qué es real |
|---|---|---|
| Checo (`ces`) | y/ý → i/í | Suenan idéntico; cuál se escribe es una regla histórica, no fonética |
| Eslovaco (`slk`) | y/ý → i/í | Misma ambigüedad que el checo |
| Danés (`dan`) | æ/ø/å → ae/oe/aa | Grafía alternativa real, no aproximación (å era literalmente "aa") |
| Noruego (`nor`) | æ/ø/å → ae/oe/aa | Misma convención histórica que el danés |
| Sueco (`swe`) | ä/ö/å → ae/oe/aa | Misma convención histórica |
| Finlandés (`fin`) | ä/ö → a/o | A diferencia del alemán, no hay dígrafo codificado: la práctica real es simplificar a la vocal base |
| Húngaro (`hun`) | ly → j; ő/ű → ö/ü | "ly" y "j" suenan igual (regla histórica); ő/ű son sólo la versión larga de ö/ü |
| Indonesio (`ind`) | oe → u; dj/tj/nj/sj/ch/j → j/c/ny/sy/kh/y | Reforma ortográfica de 1972 — "Soekarno"/"Sukarno" es el ejemplo de manual |
| Turco (`tur`) | ı/ş/ç/ö/ü/ğ → i/s/c/o/u/g | Sustitución real y extendida cuando no hay teclado turco ("Erdoğan"→"Erdogan") |
| Polaco (`pol`) | ó → u; rz/ż y ch/h se unifican | Los tres pares suenan idéntico; cuál se escribe es etimología, no sonido |
| Neerlandés (`nld`) | ei/ij se unifican; au/ou se unifican | La confusión ortográfica más famosa del idioma — ambos pares son homófonos reales |
| Rumano (`ron`) | â/î se unifican; ş/ţ → ș/ț | â/î suenan idéntico (posición, no sonido); ş/ţ son variantes de codificación de la misma letra |

Quedan fuera a propósito: el **inglés** (script latino, pero sin la grafía
alternativa real y consolidada que sí tiene el resto de esta tabla — la
distancia entre sonido y letra es irregular caso por caso, y los chistes de
fusión conocidos en inglés, "Mike Rotch", dependen de un parecido fonético
aproximado, no de una equivalencia ortográfica verificable); el
**vietnamita** (script latino, pero el tono es fonémico — no hay grafía
alternativa que plegar sin colapsar significados); y los once idiomas en
script no latino (árabe, búlgaro, griego, hebreo, hindi, japonés, coreano,
ruso, tailandés, ucraniano, chino) — el mecanismo de plegar sustituyendo
caracteres no tiene un equivalente verificable sin una romanización propia,
y sin un hablante nativo que confirme cada regla sería inventar, no
normalizar.

```php
$reviewer = DefamatoryContentReviewer::create($configDir, 'pol');
$reviewer->languages()->wordList('pol')->supportsPhoneticFolding();  // true
$reviewer->languages()->wordList('eng')->supportsPhoneticFolding();  // false — sin reglas registradas
```

Añadir un idioma nuevo a la fusión fonética es añadir su folder y una fila
en `PhoneticFolderRegistry::FOLDERS` — nada más cambia.

### Fusión literal en idiomas sin reglas fonéticas

La fusión en sí no necesita reglas fonéticas: es unir nombre y apellido y
buscar un término que cruce la unión. Para 9 idiomas sin folder (ruso,
ucraniano, búlgaro, griego, hindi, coreano, islandés, swahili y tagalo),
`FusionSupport` la hace sobre la misma forma normalizada que usa la búsqueda
literal — sin variantes fonéticas de un solo campo, que ahí duplicarían la
búsqueda literal. Con eso la fusión cubre **26 de los 33 idiomas**.

Cada idioma entró sólo tras un barrido de combinaciones de nombres reales
comunes con cero falsos positivos. Quedaron fuera los que no lo pasaron o no
pueden pasarlo:

| Excluido | Motivo |
|---|---|
| Inglés | Falso positivo real que la regla de lectura no evita: «Dustin King» → «stinking» (anclado, 4 letras por lado). «Chris Hitt» → «shit» ya no dispararía |
| Árabe | «محمد منصور» → «مدمن» ya no dispararía con la regla de lectura, y el corpus de prueba da cero falsos positivos, pero es pequeño (144 combinaciones) para un idioma sin vocales escritas: falta un corpus mayor y revisión nativa |
| Hebreo | Como el árabe, no escribe vocales: las uniones forman palabras con demasiada facilidad |
| Japonés, tailandés, cantonés | Sin espacios entre palabras; el umbral de longitud está pensado para alfabetos |
| Vietnamita | El tono distingue palabras y la normalización colapsa parte de los tonos |

```php
$reviewer = DefamatoryContentReviewer::create($configDir, 'rus');
$reviewer->validateFullName('Сво', 'Лочь')->getPhoneticFusionTerms();  // «сволочь»
FusionSupport::isSupported('ara');                                      // false
```

### Evasión cubierta y no cubierta

- **Separadores y símbolos de hacker** («p~u~t~a», «p|u|t|a», «p - u - t - a»,
  «p|_|ta», «1d!0t4», «€stúpido», «N.4.Z.|»): cubiertos. `WholeWords` lee cada
  palabra entera sin separadores o con las letras que dibujan los símbolos
  (`HackerSpelling`); `SpacedLetters` une rachas de caracteres sueltos separados
  por espacios o símbolos («N 4 Z 1»). «¡hola!», «1 2 3 4», «c/u» o «págs. 14-88»
  no se tocan (`SymbolEvasionTest`).
- **Disfraces de Unicode** («рuta» con «р» cirílica, «pu​ta» con un espacio de
  ancho cero, «ｐｕｔａ», «𝐩𝐮𝐭𝐚», «pu🙂ta»): cubiertos, también en nombres.
  `EvasionCleaner` corre dentro de `WordList::normalize()`, así que vale para
  `validateName()` y para el chat (`UnicodeEvasionTest`).
- **Transliteración numérica** ("c3rda", "v4g1na"): cubierta. `WordList::normalize()`
  sustituye los dígitos/símbolos de un solo carácter más comunes
  (`0→o 1→i 3→e 4→a 5→s 7→t 8→b @→a $→s`) antes de comparar, y los 17
  folders fonéticos hacen lo mismo antes de plegar — por eso también se
  detecta combinada con la fusión: `validateFullName('Elb4', 'G1na')` marca
  "vagina" igual que la versión sin dígitos.
- **Variantes ortográficas estándar de scripts no latinos**: cubierta.
  `ScriptFolding` iguala las formas que los propios hablantes tratan como
  equivalentes: griego en mayúsculas («ΜΑΛΑΚΑΣ», sin tonos y con sigma
  medial — lo normal en registros genealógicos), ruso con «е» por «ё»
  («козел»), árabe con kashida, harakat, alef sin hamza, «ى»/«ي» y
  «ة»/«ه», y hebreo con niqqud. Antes todas estas formas pasaban.
- **Apellidos compuestos con guion o apóstrofo** ("Pérez-García", "O'Brien"):
  cubierta. La búsqueda literal ya los separaba en tokens; los folders
  fonéticos ahora también descartan el guion/apóstrofo (antes quedaba
  literal en la forma plegada y rompía el cálculo de la frontera de fusión).
- **Variantes por distancia de edición** ("Cerrda", "Certa"): **deliberadamente
  no cubierta**. Colapsar letras dobles cerraría este caso, pero across
  más de 8.000 palabras en 33 idiomas no hay forma de verificar a mano qué
  colisiones no deseadas produciría — "Serrano" (apellido real) se volvería
  "Serano", y así con cada doble letra en cada idioma. Se documenta como
  límite en vez de implementarse a medias.
- **Re-segmentación dentro de un único campo** («Delano» → «de ano»):
  deliberadamente no cubierta, por la misma razón que arriba (ver la sección
  de fusión fonética): exigir el cruce de frontera es lo que evita los falsos
  positivos masivos.

Es inferencia, no un insulto literal: por eso `decide()` nunca usa sola una
detección fonética o de evasión numérica para rechazar, sólo para marcar en
revisión.

---

## Idiomas

Identificados por **ISO 639-3** (tres letras), siempre: `spa`, `por`, `deu`. Los códigos de dos letras
(`es`, `pt`) **no se aceptan** en ninguna parte de la API ni en el campo `language` del endpoint. La única
excepción es la cabecera `Accept-Language` del endpoint, que los navegadores mandan de dos letras y se traduce
a tres al elegir el idioma de los mensajes de error (`LanguageRegistry::fromHeaderTag()`).

```php
$registry->resolve('SPA');  // 'spa': mayúsculas y espacios se normalizan
$registry->resolve('es');   // InvalidArgumentException
```

| Familia | Idiomas |
|---|---|
| Romance | `spa` `por` `fra` `ita` `ron` |
| Germánica | `eng` `deu` `nld` `swe` `dan` `nor` `isl` |
| Eslava | `rus` `ukr` `bul` `pol` `ces` `slk` |
| Urálica | `fin` `hun` |
| Semítica | `ara` `heb` |
| Austronesia | `ind` `tgl` |
| Otras (una familia cada una) | `ell` `tur` `hin` `jpn` `kor` `yue` `tha` `vie` `swa` |

### Cobertura de los diccionarios

`coverage` no es cosmético: dice dónde hace falta revisión de hablante nativo
antes de usar el módulo en producción para ese idioma. Más de 8.000 términos en
total; sólo 3 idiomas (`isl`, `swa`, `tgl` — los últimos en incorporarse)
siguen en `basic`.

Vive en un único sitio — `meta.coverage` dentro del propio archivo de cada
idioma — y se consulta a través de `DefamatoryContentReviewer`, no del
registro de idiomas: `LanguageRegistry` es sólo identidad y parentesco
(nombre, alias, familia), nunca estado de contenido. Guardarlo dos veces fue
justamente el bug que motivó este diseño: las dos copias se desincronizaron
la primera vez que sólo una de ellas se actualizó.

| Nivel | Idiomas | Términos c/u |
|---|---|---|
| `comprehensive` | spa, eng, por, fra, ita, deu (6) | 292 – 679 |
| `moderate` | ron, nld, swe, dan, nor, rus, ukr, pol, ces, slk, bul, ell, hun, fin, tur, ara, heb, hin, jpn, kor, yue, tha, vie, ind (24) | 149 – 329 |
| `basic` | isl, swa, tgl (3) | 105 – 121 |

```php
$reviewer->languages()->byCoverage('moderate');  // los candidatos a comprehensive
```

Un test de integridad (`DictionaryIntegrityTest`) exige que todo idioma
declarado `moderate` tenga ≥120 términos y `comprehensive` ≥200: subir el
nivel es responder por un mínimo verificable, no una etiqueta.

### Idiomas sin espacios

El japonés, el cantonés y el tailandés (`requiresTokenizer`) no separan las
palabras con espacios. Con la extensión `intl`, `WordSegmenter` parte esos
tramos con el segmentador de ICU antes de buscar, así que «お前はバカだ»
encuentra «バカ» y «バカンス» no. Las palabras cortadas en varias piezas se
vuelven a unir («仆|街» → «仆街»), y la censura tapa sólo la palabra. Sin
`intl` cada tramo sin espacios es una sola palabra, como antes. Para nombres ya
separados en campos no cambia nada: el corpus de nombres reales sigue sin
marcas.

Buscar dentro de la frase hizo visibles palabras cotidianas del diccionario
(«牛» en «牛丼», «ลา» en «ลาก่อน», «adiós»): se marcaron `ambiguous` (el chat
las ignora, los nombres no). Medido con las 20.000 palabras más frecuentes de
OpenSubtitles por idioma; `บ้า`, `แขก`, `おし` y `魔女` quedan para revisión
nativa (discapacidad, étnico y religioso no se tocan sin ella).

---

## Parentesco entre idiomas

Los registros genealógicos de una región traen apellidos de las lenguas
vecinas: un árbol español contiene ramas portuguesas, uno ruso ramas ucranianas.
El módulo modela ese parentesco y puede validar contra el idioma principal
**y sus asociados a la vez**.

```php
// "porco" es portugués, no español: sólo aparece al cruzar.
$reviewer->validateName('João Porco')->isValid();          // true
$reviewer->related()->validate('João Porco')->isValid(); // false
```

Una coincidencia hallada en un idioma asociado **pesa menos** que una del
principal: su confianza es la afinidad léxica entre ambos, y esa confianza
descuenta la severidad. Un insulto grave en italiano marca un nombre español
para revisión, pero no lo rechaza con la rotundidad de uno en español.

```php
$term = $reviewer->related()->validate('Marco Stronzo')->getFlaggedTerms()[0];

$term['sourceLanguage'];  // 'ita'
$term['confidence'];      // 0.82
$term['severity'];        // 'high' en italiano…
// …pero la severidad del nombre baja a 'medium' por el descuento.
```

### Afinidades

Aproximaciones basadas en estimaciones publicadas de similitud léxica e
inteligibilidad mutua. No son medidas exactas: son el peso relativo con el que
decidir qué diccionarios consultar y cuánto fiarse de lo que encuentren.

| Par | Afinidad | Par | Afinidad |
|---|---|---|---|
| `ces` ↔ `slk` | 0.91 | `spa` ↔ `por` | 0.89 |
| `dan` ↔ `nor` | 0.90 | `fra` ↔ `ita` | 0.89 |
| `swe` ↔ `nor` | 0.88 | `rus` ↔ `ukr` | 0.86 |
| `deu` ↔ `nld` | 0.84 | `spa` ↔ `ita` | 0.82 |
| `eng` ↔ `nld` | 0.63 | `eng` ↔ `deu` | 0.60 |

Se incluyen también pares sin parentesco directo pero con préstamo intenso
(`jpn`↔`yue`, `ron`↔`bul`, `tur`↔`ell`), con afinidad baja.

```php
$registry->getAffinity('spa', 'por');   // 0.89 — simétrico
$registry->getRelated('rus');           // ['ukr'=>0.86, 'bul'=>0.74, …]
$registry->getFamilyMembers('ces');     // ['rus','ukr','bul','pol','slk']
```

El umbral por defecto (0.60) se ajusta por llamada:

```php
$reviewer->related()->validate($name, 0.85);  // sólo los muy cercanos
```

O se salta el modelo por completo cuando ya se sabe qué lenguas concurren:

```php
$reviewer->validateInLanguages('Hans Scheisse', ['spa', 'deu']);  // ambas al 1.0
```

---

## Apellidos legítimos

El riesgo real de una lista negra en genealogía es borrar linajes reales.
**Cerda** es la casa de la Cerda; **Moro**, **Calvo**, **Bravo**, **Vaca**,
**Savage**, **Hogg** y **Bastard** son apellidos documentados.

Esos términos llevan `nameCollision => true`. Siguen detectándose y siguen
puntuando, pero **nunca bastan por sí solos para rechazar**: la decisión baja a
revisión humana.

```php
$result = $reviewer->validateFullName('Juan', 'Moro');

$result->getSeverity();       // 'high'
$result->hasNameCollision();  // true
$reviewer->decide($result);   // 'review'  ← no 'reject'
```

---

## Ajustar la sensibilidad del filtro (`ScoringPolicy`)

**¿Filtro binario o un puntaje tipo spam?** Ninguna de las dos cosas
exactamente. Cada término marcado tiene un puntaje numérico (0.0 por
defecto para `none`, 3.0 para `high`), pero por defecto el puntaje del
nombre completo es el **del peor término encontrado, no la suma de
todos** — diez coincidencias de baja severidad no se combinan en una
severidad alta, a diferencia de un filtro bayesiano de spam donde muchas
señales débiles sí se acumulan hasta cruzar un umbral. Ese puntaje se
discretiza luego en 4 bandas (`none`/`low`/`medium`/`high`) y una tabla de
reglas pequeña las traduce en una decisión.

Nada de eso está fijo en `DefamatoryContentReviewer`: vive en un objeto
`ScoringPolicy` inmutable que el motor recibe opcionalmente.
`ScoringPolicy::default()` reproduce exactamente el comportamiento de
siempre — no pasar ninguno es idéntico a antes de que esta clase existiera.

```php
use DefamatoryContentReview\Scoring\ScoringPolicy;

// Pesos por severidad, por defecto none=0 / low=1 / medium=2 / high=3.
$propia = ScoringPolicy::default()->withSeverityWeights([
    'none' => 0.0, 'low' => 0.5, 'medium' => 2.0, 'high' => 5.0,
]);

// Multiplicador por tipo de riesgo: subir la sensibilidad a 'etnico' sin
// tocar la severidad de cada palabra individual.
$propia = $propia->withRiskTypeWeight('etnico', 1.5);

// Bandas propias — tantas como haga falta, no sólo 3.
$propia = $propia->withBands([
    [4.0, 'high'], [2.0, 'medium'], [0.5, 'low'],
]);

// Qué decisión corresponde a cada banda.
$propia = $propia->withDecisionRules([
    'none' => 'accept', 'low' => 'accept_with_flag',
    'medium' => 'review', 'high' => 'reject',
]);

// En qué bandas una colisión de apellido o una detección puramente
// fonética degradan 'reject' a 'review' (por defecto, sólo 'high').
$propia = $propia->withPhoneticCapLabels(['high', 'medium']);

// 'max' (por defecto, el peor término manda) o 'sum' (se acumulan todos
// los términos — más parecido a un filtro de spam aditivo, a costa de
// que muchos términos leves puedan superar a uno solo grave).
$propia = $propia->withAggregation('sum');

$reviewer = DefamatoryContentReviewer::create($configDir, 'spa', $propia);
// o sobre uno ya creado:
$reviewer->setPolicy($propia);
```

Cada `with*()` devuelve una copia; la política original no cambia. El
puntaje numérico crudo (antes de discretizar) queda disponible en el
resultado, por si se prefiere un umbral propio en vez de las bandas:

```php
$result = $reviewer->validateName('Cerda');
$result->getScore();  // 2.0 — el peso de 'medium', el severidad declarada de "Cerda"
```

El resguardo contra rechazo automático (`nameCollision` / detección sólo
fonética) sigue aplicando aunque se reconfiguren bandas y reglas: sólo se
activa cuando la regla resuelta es `reject` y la banda está en
`phoneticCapLabels` — nunca desaparece por accidente al personalizar otra
cosa, hay que sacarlo explícitamente con `withPhoneticCapLabels([])`.

---

## Revisar mensajes de chat (`ChatLineReviewer`)

Además de nombres, se puede revisar una línea libre (un mensaje de chat) y
saber si hay que censurarla y por qué:

```php
use DefamatoryContentReview\Chat\ChatLineReviewer;

$chat = ChatLineReviewer::create(__DIR__ . '/config', 'spa');
$result = $chat->review('Eres un idiota, mándame nudes');

$result->getDecision();     // 'reject' | 'review' | 'approve'
$result->shouldCensor();    // true
$result->getContentTypes(); // ['difamatorio', 'sexual']
$result->censored();        // 'Eres un ******, mándame *****'
```

Usa una instancia por idioma y reutilízala: cargar las listas cuesta unos
milisegundos y revisar una línea, décimas (`examples/10-chat-lines.php`).

Tipos de contenido:

| Tipo | De dónde sale |
|---|---|
| `difamatorio` | Insultos del diccionario del idioma (`config/languages/`) |
| `burlesco` | Términos `burlesco` de ese mismo diccionario |
| `sexual` | `config/chat-topics/<código>.php` |
| `belico` | `config/chat-topics/<código>.php`: guerra, violencia, **amenazas** e incitación a matar |
| `privado` | `PersonalData`, en cualquier idioma: RUT válido, correo, teléfono o dirección de alguien. Siempre a revisión |

El término más grave decide: `high` bloquea, `medium` va a revisión y `low`
sólo se informa (por ejemplo «mi abuelo luchó en la guerra» se aprueba pero
queda marcado como `belico`). Un término que también es apellido
(`nameCollision`: «Savage», «Concha») nunca bloquea solo: baja a revisión,
igual que con los nombres. Los 33 idiomas tienen lista de temas; las de
español e inglés son las completas, y portugués, italiano y francés también
generan plurales y conjugaciones (ver «Lo que no cubre» para las demás).

### Qué entiende

- **Acusaciones contra una persona.** Difamar no es sólo insultar: «Fulano
  estafó a mi familia», «Mengano fue condenado por violación», «es narco»,
  «tiene sida», «le pone los cuernos a su señora», «funen a ese tipo». No
  traen palabrotas y son lo que más daña en una plataforma de genealogía (ver
  [`docs/ORIGEN.md`](docs/ORIGEN.md)). Los patrones de `config/chat-topics/`
  las marcan como `difamatorio`, con etiquetas como `acusación de delito`,
  `dato sensible (salud)`, `vida privada` o `funa o escrache`. Siempre van a
  **revisión**, nunca se bloquean ni se aprueban solas: pueden ser ciertas, y
  eso lo decide una persona con una fuente a la vista. «El robo del banco fue
  en 1920» y «murió de cáncer» no se marcan. Español e inglés tienen los
  patrones completos; portugués, francés, italiano y alemán, los básicos
  (delito, condena, salud, vida privada, orientación sexual), sin revisión
  nativa todavía. Los otros 27 idiomas sólo detectan insultos; el neerlandés y el
  polaco tienen escritas las acusaciones de delito y condena, **apagadas**
  (`'enabled' => false`) hasta que un hablante nativo las confirme en su planilla.
- **Datos sensibles de un tercero, aunque sean ciertos** (Ley 19.628):
  orientación sexual («era homosexual»), filiación («es hijo ilegítimo»,
  «fue adoptada»), salud y suicidio, religión, origen étnico y opinión
  política («la familia era judía», «Fulano es mapuche», «es comunista»),
  antecedentes penales y deudas («está en DICOM»). Van a revisión: en
  genealogía son frecuentes, y quien revisa decide si se publican.
- **Datos personales, en cualquier idioma** (`PersonalData`, tipo `privado`):
  un RUT con dígito verificador válido, un correo, un teléfono con prefijo o
  anunciado («fono», «llámalo al») y una dirección anunciada («vive en la
  calle…»). Van a revisión y salen tapados en el texto censurado; las fechas
  («1939-1945») no se confunden con teléfonos.
- **Siglas y consignas de odio, en los 33 idiomas.** «nazi» en la forma de cada
  idioma («nazist», «natsi», «нацист», «ναζί», «נאצי», «نازي»…), «facho», «KKK»,
  «ACAB», «sieg heil», «heil hitler», «white power», «14/88», también camufladas
  («N.A.Z.I», «N.4.Z.|», «S1eg H3il»). En japonés, coreano, cantonés y
  tailandés sólo las consignas. «Nazi» sólo cuenta dirigido a alguien («eres un
  nazi»): la historia familiar habla de los nazis («mi abuelo luchó contra los
  nazis») y eso se aprueba; las consignas cuentan siempre (`HateTermsTest`).
- **Disfraces de Unicode y asteriscos.** «рuta» con «р» cirílica, «pu​ta» con
  un espacio de ancho cero, «ｐｕｔａ», «𝐩𝐮𝐭𝐚», «pu🙂ta» se leen como «puta»
  (`EvasionCleaner`, también al validar nombres). «p*ta», «m*erda»: cada
  asterisco vale por una letra y, si completa un término, va a revisión
  (`MaskedTerms`); «5*3» o «**importante**» no se tocan.
- **Plurales, géneros y conjugaciones.** «desnudas», «masturbándose»,
  «fóllame», «bombardearon», «they massacred» se detectan aunque la lista
  sólo diga «desnudo», «masturbar», «follar», «bombardear» o «massacre»
  (ver `forms` más abajo).
- **Amenazas y frases con forma.** «te voy a matar», «ojalá te mueras»,
  «mátalos a todos», «hay una bomba», «I will kill you», «kill yourself».
  Las dirigidas a «te» bloquean; incitar a un grupo sin objeto claro
  («mátalos») va a revisión.
- **Letras sueltas.** «p u t a» y «vamos a f o l l a r» se leen como «puta» y
  «follar»: se unen las rachas de 3 o más letras separadas por espacios, y
  se prueba también sin las letras que son palabras («a», «y», «o»…) en los
  extremos. Si la racha junta varias palabras («h o l a p u t a», «p u t a p u t a»),
  se buscan también los términos de 4 letras o más dentro de ella
  (`SpacedRunTerms`), pero eso sólo manda a revisión (`spaced => inside`).
  Los separadores intercalados («p-u-t-a», «p.u.t.a») y el leet («p0rn0») ya
  los cubría el diccionario.
- **Letras repetidas.** «puuuuta», «mmmierda», «te voy a mataaaar». Cada racha
  de letras iguales se lee como 1 letra o como 2, sin tocar el texto: «follarr»
  es «follar» (con sus dos «l»), no «folar». Tres o más iguales seguidas no
  existen en español ni en inglés y conservan su severidad completa (`reject`);
  dos sí pueden ser legítimas («calle», «Pratt», «looser»), así que lo que
  sólo se encuentra reduciendo dobles («puuta») baja a `review`. El hallazgo
  conserva el texto como se escribió y trae `repeat`: `elongated` o `doubled`.
  Las amenazas (`patterns`) aceptan letras repetidas con su severidad. Las
  rachas de 3 o más se leen en todos los idiomas («cazzzo», «Arschloooch»,
  «сууука»): medido contra las 50 000 palabras más frecuentes de 26 idiomas,
  no añade ningún falso positivo. Reducir las dobles sólo se activa con
  `meta.collapseRepeats => true`: español, inglés y otros 18 idiomas donde la
  misma medición casi no cambia nada (portugués, alemán, ruso, polaco, turco,
  árabe…; lo que apareció, como «Pollack» o «sesaat», va a `legit`). En italiano,
  francés, neerlandés, noruego, finés, islandés y hebreo la doble letra es parte
  de la palabra («anno» → «ano», «penne» → «pene»), y ahí no se reduce.
- **Artículo y preposiciones pegados (hebreo y árabe).** «הטיפש» (el tonto), «ובחרא»,
  «الغبي», «بالغبي»: si la palabra no está tal cual, se prueba sin hasta tres letras
  iniciales y con un resto de tres letras o más (`CliticPrefixes`). Lo hallado así
  trae `prefix => clitic` y baja a revisión, nunca bloquea solo. En hebreo se quitan
  ו ה ב כ; no «ל», «מ» ni «ש», porque con ellas «לחיות» (vivir) o «במטבח» (en la
  cocina) darían alerta. Es una lista fija por idioma: añadir otro idioma de
  este tipo es añadirlo a `CliticPrefixes` y medir sus falsos positivos.
- **Palabras ambiguas.** «vamos a coger el bus», «está de bomba la fiesta»,
  «techo de paja» no son contenido sexual ni bélico: esas palabras sólo
  cuentan si la misma línea trae algo firme (`medium` o `high`) del mismo
  tipo («quiero coger, mándame nudes»). No es lo mismo que `'ambiguous' => true`
  en una entrada de `config/languages/` («leche», «яйца»): esa marca se ignora
  siempre en el chat, y `validateName()` no la mira.
- **Sólo si va dirigido a alguien.** Los animales y la discapacidad («cerdo»,
  «rata», «cojo») y las entradas `'targeted' => true` (identidad: «Jude»,
  «homo»; brujería: «bruja»; palabrotas suaves: «чёрт», «cholera») sólo
  cuentan cuando apuntan a una persona. «Eres un cerdo», «Juan es un cerdo»,
  «esa rata», «seu porco», «du Schwein», «ты свинья», «dasar babi», «aso ka»
  van a revisión; «comí cerdo», «vi una rata en la cocina», «mi abuelo es
  cojo», «das Schwein im Stall» se aprueban: el hallazgo queda en `low` con
  `context => untargeted`. Cuenta como dirigido si hay una marca del idioma
  hasta 3 palabras antes («eres», «es un», «ese», «maldito», «you», «seu»,
  «espèce de», «ты», «يا») o después («de mierda», «ka», «lan»); si la línea
  es sólo el término («¡cerdo!»); o si la línea ya trae otro insulto firme.
  Las frases de varias palabras («hijo de perra») y los compuestos marcados
  `'targeted' => false` («svinehund») cuentan siempre. Las marcas están en la
  clave `targeted` de 29 idiomas; japonés, coreano, cantonés y tailandés, sin
  espacios entre palabras, siguen como antes. Ver `TargetContext`.
  Una entrada con `'whenTargeted' => 'high'` sube a esa severidad cuando va
  dirigida: «cerda» también es apellido (Cerda) y sola no pasa de revisión,
  pero «eres una cerda» se bloquea (`context => targeted`).
- **Signos pegados a la palabra.** «puta!», «¿idiota?», «(rata)», ««imbécil»»
  se leen igual que sin signos (antes «idiota!» se aprobaba).

### Palabras de cada país

El idioma es uno solo (`spa`, siempre en tres letras): lo que es insulto en un
país hispanohablante está en el español base, aunque en otro no lo sea. Cuando
dos países chocan, se elige la regla que sirve a los dos:

- «puto» (insulto homófobo en México y Argentina, intensificador en España) es
  `targeted`: «eres un puto» o «¡puto!» se bloquean, «los putos deberes» pasa.
- «joto» (México) y «trolo» (Argentina) se bloquean siempre.
- «coger», «concha», «pija» y «pico» son vulgares en unos países y cotidianos en
  otros («coger el bus», «una concha de mar», «una pija», «las tres y pico»):
  están en `ambiguous` y sólo cuentan si la línea trae otra palabra sexual.
- «polla» sigue bloqueándose, aunque en Chile también sea la lotería.

`RegionalWordsTest` fija estos casos.

### Ampliar las listas de chat

`config/chat-topics/<código>.php` usa el formato de los diccionarios, más:

| Campo | Qué hace |
|---|---|
| `'forms' => 'noun' \| 'adj' \| 'verb'` | Genera plurales, géneros o la conjugación regular (con pronombres pegados: «matarlos», «fóllame», «matá-lo», «ammazzarti», «baise-moi») en español, inglés, portugués, italiano y francés (`TopicInflector`; los verbos romances comparten `RomanceVerbs`). Escribe el sustantivo en singular, el adjetivo en masculino y el verbo en infinitivo. |
| `'also' => [...]` | Formas irregulares, a mano («degüello»). |
| `'by' => ['f' => 'high', 'm.pl' => 'none']` | Severidad por forma: la ofensa no es simétrica («cerdo» suena mal, «cerda» horrible; «zorros» son animales). Rasgos: `sg`, `pl`, `m`, `f`, `m.sg`, `m.pl`, `f.sg`, `f.pl`; gana el más específico, y `none` deja fuera esa forma. Los diminutivos (`dim`, `dim.f`, `dim.pl`…) sólo se generan si `by` los pide, porque cambian el tono en cualquier dirección: «putita» degrada más, «cerdita» es cariñoso (`'by' => ['dim' => 'high']`; reglas en español y portugués, en italiano y francés van en `also`). Una forma que ya está escrita como entrada propia no se genera (lo escrito manda), y las generadas no heredan `nameCollision`. |
| categoría `ambiguous` | Palabras con otro uso cotidiano: sólo cuentan acompañadas de algo firme del mismo `riskType`. |
| meta `'collapseRepeats' => true` | Lee también las palabras con letras dobles reducidas («puuta»); las de 3 o más («puuuta») se leen siempre, salvo con `false`. Actívalo sólo en idiomas cuyos falsos positivos midas (ver `legit`). |
| `'legit' => [...]` | Palabras con letra doble legítima —y apellidos— cuya lectura reducida coincide con un insulto: «calle» → «calé», «morro» → «moro», «Pratt» → «prat». Nunca se leen reducidas. `ChatTopicsExemptionsTest` verifica que cada una siga haciendo falta. |
| `'targeted' => ['types' => [...], 'before' => [...], 'after' => [...]]` | Qué riskTypes sólo cuentan dirigidos a alguien (`animal`, `discapacidad`) y las marcas del idioma que lo indican, antes o después del término (hasta 3 palabras). En un diccionario, `'targeted' => true` suma una entrada suelta a la regla y `'targeted' => false` la saca. `TargetMarkersConfigTest` verifica el formato. |
| `'everyday' => [...]` | Palabras cotidianas que sin tildes coinciden con un término: «possède» → «possédé», «katıl» (únete) → «katil» (asesino), «moc» (mucho) → «moč». Escritas exactamente así (da igual la mayúscula) no se buscan en el chat; «katil» sin tilde sigue marcándose. `ChatTopicsExemptionsTest` verifica que cada una siga haciendo falta. |
| `'patterns'` | Frases con forma: expresión regular sin delimitadores contra el texto plegado (minúsculas, sin tildes ni puntuación, leet resuelto), con `riskType`, `severity` y `label`. Con `'enabled' => false` el patrón está escrito pero no se aplica (espera revisión nativa; la planilla de `review/` lo marca `desactivado`): se activa quitando esa clave. |

`ChatTopicsConfigTest` verifica que las entradas estén bien formadas, que
todos los patrones compilen y que ninguna forma caiga en dos categorías, y
`ChatLineDetectionTest` corre `tests/fixtures/chat-lines-detection.php`: añade ahí una
línea que debe marcarse y otra parecida que no. Una palabra que ya está en el
diccionario de insultos del idioma se marca igual como `difamatorio`; en
`chat-topics/` sólo hace falta si además debe llevar la etiqueta `sexual` o
`belico`.

### Temas de biografía (lo que alguien dice de sí mismo)

El modo normal está escrito para frases sobre **otra persona** («Fulano tiene cáncer», «la familia era judía»):
a propósito no marca lo que alguien cuenta de sí mismo («tengo cáncer», «soy evangélica»), porque en un chat o
una nota eso no difama a nadie. Para revisar un texto que la persona escribió sobre sí misma (la biografía de un
perfil) y saber si cuenta un dato sensible (Ley 21.719), hay un modo aparte, opcional, que no cambia el normal:
`config/bio-topics/<código>.php` (hoy `spa` y `eng`), con el formato de los `patterns` de `chat-topics/` y las
mismas etiquetas («dato sensible (salud)», «(religión)», «(opinión política)», «(origen étnico)», «(orientación
sexual)»). Nunca bloquea: severidad `medium`, va a revisión.

```php
$r = TextMarks::of('Soy evangélica y madre de tres', $config, ['spa', 'eng'], 'bio-topics');
// ['decision' => 'review', 'marks' => ['dato sensible (religión)']]
$linea = ChatLineReviewer::create($config, 'spa', 'bio-topics')->review('Tengo cáncer');
```

Son listas cortas: que no marquen nada no quiere decir que no haya un dato sensible. Un idioma sin
`bio-topics/` simplemente no marca nada en este modo. `BioTopicsTest` y `BioTopicsUsageTest` lo cubren, incluido
que el modo normal siga aprobando las mismas frases.

### Medir falsos positivos

Un insulto rara vez está entre las palabras más usadas de un idioma; una palabra
cotidiana que el chat confunde con uno, sí. `bin/false-positives.php` pasa por
`ChatLineReviewer` las 50.000 palabras más usadas de un idioma (listas de
[FrequencyWords](https://github.com/hermitdave/FrequencyWords), subtítulos de
OpenSubtitles) y lista las que censuraría:

```bash
php bin/false-positives.php dan da_50k.txt > dan.csv   # rango,palabra,decision,tipos,termino
```

Medido en los 32 idiomas con lista, lo que se encontró y cómo se corrigió:

- **Letras propias del alfabeto que el plegado de tildes fusionaba**: danés y
  noruego «høre» (oír) → «hore», «når» (cuando) → «nar»; sueco «höra» → «hora»,
  «rätta» (corregir) → «råtta»; finés «tai» (o, la 56.ª palabra más usada) →
  «täi» (piojo); vietnamita «dài» (largo) → «dái», «đeo» (llevar puesto) → «đéo».
  En esos 5 idiomas `AccentFolding` ya no pliega esas letras (`æ ø å`, `å ä ö`,
  y las vocales con tono y `đ` del vietnamita).
- **Palabras sueltas que sin tildes son un término**: «moc», «katıl», «possède»,
  «demeure», «sértés»… van a `everyday` (ver la tabla de arriba).
- **Términos que ante todo son palabras cotidianas**: «crazy», «verrückt»,
  «fou», «louco», «preto», «kanker» (también «cáncer»), «أمي» (mi madre)… llevan
  `'ambiguous' => true` en el diccionario: el chat los ignora y los nombres no.
  Se marcaron 78 entradas en 29 idiomas.

Resultado: de 5.368 a 5.159 palabras frecuentes censuradas, y entre las 1.000
más usadas de cada idioma, de 213 a 166 —casi todas insultos y palabrotas
reales («merde», «faen», «kurwa»), que en subtítulos son frecuentes—. Lo que
queda por decidir se lista en `review/`.

`bin/review-sheets.php` arma con eso una **planilla por idioma para revisión
nativa** (`review/<código>.csv`): cada término con su categoría, severidad,
marcas, rango de frecuencia y lo que decide hoy el chat; las excepciones; y las
palabras frecuentes que se censurarían sin ser un término. El revisor llena
`correcto` y `comentario`. Ver [`review/README.md`](review/README.md).

### Validación en el front (`js/limit-repeated-letters.js`)

El servidor lee las letras repetidas porque no puede fiarse de lo que llegue,
pero el front puede evitar que se escriban: nunca más de **2 letras iguales
seguidas** (ninguna palabra de español o inglés necesita 3). Sin dependencias;
funciona como script clásico y con `require` en Node.

```html
<textarea data-max-repeat></textarea>   <!-- tope 2; data-max-repeat="1" para otro -->
<script src="js/limit-repeated-letters.js"></script>
```

Al cargar se engancha solo a los campos con `data-max-repeat`. Recorta lo que
se escribe o pega («puuuuta» → «puuta»), conserva el cursor, no toca el texto
mientras un IME compone y avisa con el evento `repeated-letters-limited`
(`detail.removed`, `detail.max`) para mostrar un mensaje. Mayúsculas y tildes
cuentan como la misma letra («uúU» son tres); espacios, signos y dígitos cortan
la racha. Por código:

```js
const { limitRepeatedLetters, hasTooManyRepeatedLetters, attach } = LimitRepeatedLetters;

limitRepeatedLetters('hooolaaa');            // 'hoolaa'
hasTooManyRepeatedLetters('puuuta');         // true
const detach = attach(input, { max: 2, onLimit: ({ removed }) => aviso(removed) });
```

Cuidado: tampoco deja pasar «III» (Carlos III) ni «www». Si el campo los
necesita, pásalos en `keep`: `{ keep: [/\b[IVXLCDM]{3,}\b/, /\bwww\b/i] }`.
`js/example.html` es una página de prueba; los tests corren con
`node --test 'js/tests/*.test.js'`. El tope del front no sustituye al del
servidor: quien se salte el front sigue siendo leído.

### Endpoint HTTP y demo (`public/`)

`public/moderar.php` expone `ChatLineReviewer` como endpoint JSON, sin
framework. Publica sólo esa carpeta en el servidor web: `config/`, `src/` y
`vendor/` quedan fuera.

```http
POST /moderar.php
Content-Type: application/json

{"text": "te voy a matar, puta", "language": "spa"}
```

```json
{"language": "spa", "checkedLanguages": ["spa", "eng"], "decision": "reject", "censor": true,
 "contentTypes": ["difamatorio", "belico"], "censored": "**************, ****",
 "matches": [{"found": "puta", "term": "puta", "contentType": "difamatorio", "contentTypes": ["difamatorio"], "severity": "high"},
             {"found": "te voy a matar", "term": "amenaza", "contentType": "belico", "contentTypes": ["belico"], "severity": "high"}]}
```

`language` es opcional (`spa` por defecto) y acepta el código de tres letras o
el de dos (`es`). Como lo elige quien escribe, el texto se revisa además en los
idiomas de la plataforma (`spa` y `eng`, tercer argumento de
`ModerationEndpoint`) y manda la decisión más grave: mandar un insulto en
español como `"eng"` no lo cuela. `checkedLanguages` dice en cuáles se revisó. Cada hallazgo sale una vez
por aparición: «follar», que es insulto y contenido sexual, trae los dos en
`contentTypes` (y el primero en `contentType`). Límites: sólo `POST` (si no, 405 con `Allow: POST`) con
`Content-Type: application/json` (415), cuerpo de hasta 64 KB (413), JSON en
UTF-8 con `text` string (400), texto de hasta 10.000 caracteres (413) e idioma
soportado (400). Un texto de más de 2.000 caracteres (una biografía, una nota)
se revisa por partes (`LongText`): párrafos enteros, separados por una línea en
blanco y juntos mientras quepan, y un párrafo muy largo por oraciones, cortando en un espacio de
cualquier tipo; la costura de cada corte se revisa también, para que una frase
que cae sobre él («heil hitler») no quede repartida. Manda la parte más grave y
los hallazgos de todas salen juntos. Los errores responden
`{"error": {"code": "texto_demasiado_largo", "message": "…"}}` (el `message` sale en el idioma de
`Accept-Language` si hay mensajes en él, en español si no; el `code` no cambia); un fallo
interno, un 500 genérico (`error_interno`) sin rutas ni trazas, con el detalle
en el log de PHP. La lógica vive
en `ModerationEndpoint`, que no toca superglobales: para montarlo en otro
framework, pásale el método y el cuerpo y emite el `status`, `headers` y
`body` que devuelve.

**Antes de publicarlo.** El endpoint no guarda los textos que revisa (sólo la cuenta de peticiones, ver abajo), y no
envía cabeceras CORS: una página de otro origen no puede leer sus respuestas,
y exigir `application/json` impide que se lo mande como formulario simple.
Las respuestas llevan `Cache-Control: no-store`, `nosniff` y
`Content-Security-Policy: default-src 'none'`. `public/moderar.php` limita las peticiones
por IP: 30 por minuto (`MODERAR_POR_MINUTO`; `0` lo apaga), y al pasarse
responde 429 con `Retry-After` (`demasiadas_peticiones`). Lleva la cuenta en
`MODERAR_LIMITES_DIR` (por omisión, una carpeta en el directorio temporal),
con la IP guardada como HMAC y no en claro. Detrás de un proxy propio que
escriba `X-Forwarded-For`, `MODERAR_CONFIAR_X_FORWARDED_FOR=1` usa su último
valor. Conviene limitar también en el servidor web: revisar un texto de 10.000
caracteres en los tres idiomas cuesta unos 250 ms de CPU (una línea corta,
unos 50 ms). Las letras sueltas tienen un tope por línea: pasado ese tope, el
texto va a revisión sin buscar dentro de él, que costaría segundos. Aun así,
sin límite basta un bucle para ocupar los workers. Con nginx:

```nginx
limit_req_zone $binary_remote_addr zone=moderar:10m rate=10r/s;

location = /moderar.php {
    limit_req zone=moderar burst=20 nodelay;
    client_max_body_size 16k;
    # fastcgi_pass … como el resto de PHP
}
```

Si el chat tiene usuarios autenticados, conviene limitar por usuario y no por
IP. El endpoint tampoco registra el texto revisado: si hace falta auditar,
mejor guardar la decisión que el mensaje.

La demo junta las dos capas —el tope de letras repetidas del front y la
decisión del servidor— en una página de chat:

```bash
php -S localhost:8000 public/router.php   # http://localhost:8000/
```

`public/router.php` es sólo para desarrollo: sirve la página, el endpoint
(`/moderar`) y el JS, y responde 404 a todo lo demás. `ModerationEndpointTest`
cubre la lógica y los límites, y `ModerationServerTest` levanta el router con
`php -S` y lo prueba de punta a punta.

### Lo que no cubre

Son listas de arranque, sin revisión de hablantes nativos, y un filtro de
palabras no entiende contexto:

- Otros separadores entre letras sueltas («p - u - t - a») y entre letras
  repetidas («pu-uuta»), y la sustitución de letras por símbolos fuera de la
  tabla de `Leetspeak`.
- Las letras repetidas sólo se leen en español e inglés; un apellido con doble
  letra que no esté en `legit` y cuya lectura reducida sea un insulto
  («Pratt» → «prat» lo estaba) llega a `review`, nunca a `reject`.
- Un nombre que coincide con un insulto del diccionario («Dick») se marca
  igual; sólo los que declaran `nameCollision` bajan a revisión.
- Una palabra de `everyday` se deja pasar escrita así aunque quien la escribe
  quiera decir el insulto sin tilde («t'es demeure»): se eligió el uso
  cotidiano, que es mucho más frecuente. La medición de falsos positivos es
  por palabra suelta, no por frase: no ve los que sólo aparecen en contexto.
- Amenazas y burlas sin ninguna de las palabras o frases de la lista.
- Los diccionarios de insultos (`config/languages/`) sólo generan formas en
  las entradas que declaran `forms` (como «cerdo», «puta», «zorra», «perra»
  en español; también los plurales de los insultos sexualizados en portugués,
  italiano y francés), y lo generado sin `by` llega como mucho a revisión: nadie
  decidió todavía cuánto ofende esa forma. El resto no genera nada: «idiots»
  sólo se detecta porque está escrito. El inglés
  tiene los plurales de sus insultos claros; en los demás idiomas, el plural
  de un insulto que no esté en la lista pasa en el chat. Las listas de temas
  sí los generan (`forms`) en español, inglés, portugués, italiano y francés.
- Letras sueltas que juntan dos palabras («h o l a p u t a») sólo llegan a
  revisión, nunca a bloqueo: lo encontrado dentro de una racha más larga
  podría ser una palabra deletreada que lo contiene («c o m p u t a d o r a»;
  medido: el 0,7 % de las palabras frecuentes de español e inglés,
  deletreadas, irían a revisión).
- Las listas de temas de los otros 31 idiomas son de arranque (10–18 palabras
  por tema, más `ambiguous`). Portugués, italiano y francés generan sus
  formas regulares; también alemán, neerlandés, turco, los nórdicos (sueco,
  danés, noruego), los eslavos (ruso, ucraniano, polaco, checo, eslovaco,
  búlgaro), rumano, húngaro, griego y hebreo, con las clases regulares de cada
  uno: plural y, donde se declina, los casos («Huren», «идиотом», «idiotę»,
  «seggfejek», «אידיוטים»). Ver `SuffixInflection`, `NordicInflection` y
  las clases de cada idioma. En esos idiomas la forma declinada lleva el rasgo
  `infl` (no se sabe si es plural), y `'by' => ['infl' => 'none']` las descarta
  todas; en tagalo, donde lo único nuevo es el ligamento «-ng», el rasgo es `lig`. Lo irregular (vocales fugaces raras, cambios de raíz) va a mano en
  `also`. Las formas generadas no entran en la búsqueda fonética de nombres
  (un nombre no se declina). También tienen reglas el finés (casos con armonía
  vocálica y alternancia de consonantes: «paskaa», «vittuun», «idiootin»), el árabe
  (plurales sanos y los rotos de las palabras más comunes), el hindi (casos
  oblicuos y plurales), el tagalo (el ligamento «-ng»: «tangang») y el islandés (sustantivos
  con artículo pospuesto, por terminación: «hundur» → «hundinn»; sin cambios de vocal ni adjetivos).
  El suajili no tiene reglas (UniMorph trae 2 sustantivos y no hay lista de frecuencias para medir
  falsos positivos), y el indonesio, el vietnamita, el japonés, el coreano, el tailandés y el cantonés no flexionan. Las amenazas con forma (`patterns`) sólo están en
  21 idiomas de alfabeto latino y cirílico; en el resto hay frases literales.
  Los idiomas sin reglas no tienen plurales, géneros ni conjugaciones automáticos —sólo la
  forma base y las que se añadan a mano con `also`—, y se escribieron
  sin revisión nativa. En japonés, cantonés y tailandés hace falta la
  extensión `intl` para encontrar palabras dentro de una frase (ver «Idiomas
  sin espacios»). `ChatTopicsCoverageTest` fija una línea
  sexual, una amenaza y una cotidiana por idioma.

### Comprobar la flexión con UniMorph

Las reglas de flexión de cada idioma no las ha revisado ninguna persona nativa. Lo que sí se puede
medir sin ella es la morfología: `bin/inflection-check.php` compara lo que genera `TopicInflector`
con las formas que [UniMorph](https://unimorph.github.io) registra para palabras corrientes
(los datos no están en el repositorio: se descargan de `github.com/unimorph/<código>`):

```bash
php bin/inflection-check.php rus rus.tsv ru_50k.txt 400 --ends
```

Da, por idioma y por tipo (sustantivo, adjetivo), la **precisión** (qué parte de lo generado existe),
la **cobertura** (qué parte de lo que existe se genera) y, con `--ends`, la precisión por última
letra del lema, para ver qué clase falla. Con `--min-precision=50` sale con código 1 si algún tipo baja de
ese porcentaje: es el umbral que se exige a una regla nueva de flexión. Una precisión baja no es en sí un problema (una forma
inventada rara vez coincide con otra palabra; eso lo mide `bin/false-positives.php`), pero un fallo
sistemático se ve enseguida: con ella se vio que los adjetivos búlgaros en «-ен» pierden la «е»
(«тъжен» → «тъжна») y que el turco necesitaba los casos. Resultado con 400 lemas frecuentes por tipo:

| Idioma | Sustantivos (precisión / cobertura) | Adjetivos |
|---|---|---|
| ruso | 81 % / 89 % | 91 % / 81 % |
| ucraniano | 74 % / 84 % | 93 % / 99 % (16 lemas) |
| polaco | 63 % / 80 % | 94 % / 90 % |
| checo | 55 % / 79 % | 94 % / 96 % |
| griego | 79 % / 84 % | 52 % / 75 % |
| alemán | 81 % / 67 % | 99 % / 81 % |
| neerlandés | — | 78 % / 96 % |
| búlgaro | 50 % / 64 % | 57 % / 26 % |
| húngaro | 70 % / 59 % | 68 % / 70 % |
| turco | 54 % / 81 % | — |
| noruego | 48 % / 88 % | 57 % / 62 % |
| danés | 42 % / 33 % | 65 % / 53 % |
| sueco | 46 % / 39 % | 78 % / 39 % |
| rumano | 46 % / 37 % | 80 % / 77 % |
| islandés | 62 % / 64 % | — |
| árabe | 30 % / 8 % | 61 % / 6 % |
| hebreo | 46 % / 4 % | — |

Los más flojos son árabe y hebreo (el árabe, por los plurales rotos, que no se deducen de la forma; UniMorph hebreo trae solo 124 lemas; cobertura baja: UniMorph trae formas con posesivos,
vocales y estados constructos que no se generan). Sin datos de sustantivos en UniMorph, no se pudo
validar el hindi, el tagalo ni los sustantivos neerlandeses; finés y eslovaco no están en UniMorph
con esos nombres. Ninguna cifra sustituye a la revisión nativa de lo ofensivo.

## API

### `DefamatoryContentReviewer`

```php
DefamatoryContentReviewer::create(string $configDir, string $language = 'spa', ?ScoringPolicy $policy = null): self
```

| Método | Devuelve |
|---|---|
| `validateName(string $name)` | `ValidationResult` |
| `validateFullName(string $first, string $last)` | `ValidationResult` |
| `validateInLanguages(string $name, array $languages)` | `ValidationResult` |
| `batchValidateNames(array $names)` | `ValidationResult[]` |
| `batchValidateFullNames(array $names)` | `ValidationResult[]` |
| `decide(ValidationResult $r)` | `accept` \| `accept_with_flag` \| `review` \| `reject` |
| `getDetailedReport(ValidationResult $r, string $locale = 'spa')` | `array` — frases en el idioma de salida (ver «Idioma de salida») |
| `getLanguage()` / `setLanguage(string $l)` | `string` / `self` |
| `getPolicy()` / `setPolicy(ScoringPolicy $p)` | `ScoringPolicy` / `self` |
| `languages()` | `LanguageAccess` — diccionarios y cobertura |
| `related()` | `RelatedLanguageValidator` — validación contra idiomas emparentados |

### Idioma de salida

Las frases legibles del informe (la explicación de cada término, la recomendación y la
descripción de cada categoría de riesgo) salen en español por defecto. Pásale otro idioma
(ISO 639-3) a `getDetailedReport($result, 'eng')` o a `$result->getExplanations('eng')`:

```php
$result->getExplanations('eng')[0];
// “Elba Gina” read together sounds like “vagina” (dictionary spa, type fonetico, severity medium).
```

Hay mensajes en 32 de los 33 idiomas (todos menos el suajili; `Messages::locales()` los lista, `spa` incluido).
Los mensajes de `yue` están en cantonés escrito (no en chino estándar), y solo los sirve la etiqueta `yue` de `Accept-Language`: `zh` es el chino en general y cae al español. Con otro idioma, o con una clave que falte, sale el español. Los textos viven en
`config/messages/<código>.php` con claves planas, y `spa` es el origen: añadir un idioma es copiar
ese archivo y traducir; `MessagesTest` exige las mismas claves y los mismos marcadores
(`%1$s`, `%.2F`…). Son traducciones propias y el proyecto no prevé que las revise un hablante nativo, así que pueden tener giros poco naturales: si ves un error, corrígelo en el archivo de su idioma. Los códigos de riesgo
(`fonetico`), las decisiones (`review`) y los nombres de campo no se traducen.

Los métodos que antes vivían directo en `DefamatoryContentReviewer` para
idiomas emparentados y acceso a diccionarios ahora cuelgan de dos objetos
más chicos — mismo comportamiento, distinta puerta de entrada:

```php
// antes                                          ahora
$reviewer->validateAcrossRelated($n, $t);          $reviewer->related()->validate($n, $t);
$reviewer->validateFullNameAcrossRelated($f,$l,$t); $reviewer->related()->validateFullName($f,$l,$t);
$reviewer->getRelatedLanguages($t);                 $reviewer->related()->languages($t);
$reviewer->getRegistry();                           $reviewer->languages()->registry();
$reviewer->getWordList($code);                      $reviewer->languages()->wordList($code);
$reviewer->getWordListStatistics($code);            $reviewer->languages()->statistics($code);
$reviewer->getLanguagesByCoverage($level);           $reviewer->languages()->byCoverage($level);
```

### `ValidationResult`

| Método | Devuelve |
|---|---|
| `isValid()` / `getSeverity()` | `bool` / `string` |
| `getScore()` | `float` — puntaje crudo antes de discretizar en severidad |
| `getFlaggedTerms()` | términos con `riskType`, `severity`, `sourceLanguage`, `confidence`, `nameCollision` |
| `getFlaggedRiskTypes()` / `getFlaggedCategories()` | `string[]` |
| `getTermsByRiskType(string $t)` | `array` |
| `getTermsByLanguage(string $l)` / `getPrimaryLanguageTerms()` | `array` |
| `hasNameCollision()` / `getNameCollisionTerms()` (obsoleto) | `bool` / `array` |
| `hasOnlyPhoneticDetections()` | `bool` |
| `getPhoneticFusionTerms()` / `getPhoneticVariantTerms()` | `array` |
| `getTermsByDetectionMethod(string $m)` | `array` (`'literal'` \| `'phonetic_fusion'` \| `'phonetic_variant'`) |
| `getLanguagesChecked()` | `array<string,float>` |
| `getExplanations()` | `string[]` — una frase por término: qué coincidió, con qué entrada, idioma, tipo y severidad |
| `toArray()` | `array` (incluye `explanations`, en español) |

Cada término de `getFlaggedTerms()` trae también `matchedEntry` (la forma del
diccionario que coincidió) y, en fusiones, `fusedFrom` (el nombre completo):

```php
$reviewer->validateFullName('Elba', 'Gina')->getExplanations();
// ['«Elba Gina» leído seguido suena como «vagina» (diccionario spa, tipo fonetico, severidad medium).']
```

### `ScoringPolicy`

```php
ScoringPolicy::default(): self   // pesos none=0/low=1/medium=2/high=3, cortes 1.5/2.5, agregación 'max'
```

| Método | Devuelve |
|---|---|
| `withSeverityWeights(array $w)` | `self` (copia) — peso por etiqueta de severidad |
| `withRiskTypeWeight(string $t, float $w)` / `withRiskTypeWeights(array $w)` | `self` — multiplicador por tipo de riesgo |
| `withHighSeverityRiskTypes(array $types)` | `self` — respaldo cuando la palabra no declara severidad |
| `withBands(array $bands)` | `self` — pares `[umbral, etiqueta]`, tantos como se quiera |
| `withDecisionRules(array $rules)` | `self` — etiqueta de severidad → decisión |
| `withPhoneticCapLabels(array $labels)` | `self` — en qué etiquetas `nameCollision`/sólo-fonético bajan `reject` a `review` |
| `withAggregation('max' \| 'sum')` | `self` — el peor término, o la suma de todos |
| `scoreOf(array $match)` / `aggregate(array $scores)` | `float` |
| `severityFromScore(float $s)` / `decisionFor(...)` | `string` |
| `getSeverityWeights()` / `getRiskTypeWeights()` / `getBands()` / `getDecisionRules()` / `getPhoneticCapLabels()` / `getAggregation()` (obsoleto) | introspección |

### `LanguageAccess` (`$reviewer->languages()`)

| Método | Devuelve |
|---|---|
| `registry()` | `LanguageRegistry` |
| `wordList(string $code)` | `WordList` |
| `statistics(string $code)` | `array` |
| `byCoverage(string $level)` | `string[]` — única fuente: `WordList::getCoverage()` de cada idioma |

### `RelatedLanguageValidator` (`$reviewer->related()`)

| Método | Devuelve |
|---|---|
| `validate(string $name, ?float $threshold = null)` | `ValidationResult` |
| `validateFullName(string $first, string $last, ?float $threshold = null)` | `ValidationResult` |
| `languages(?float $threshold = null)` | `array<string,float>` idiomas asociados => afinidad |

### `LanguageRegistry`

| Método | Devuelve |
|---|---|
| `resolve(string $code)` | ISO 639-3; lanza `InvalidArgumentException` si no existe |
| `isSupported(string $code)` | `bool` |
| `getAffinity(string $a, string $b)` | `float` (simétrico; 1.0 consigo mismo) |
| `getRelated(string $c, ?float $t = null)` | `array<string,float>` ordenado desc. |
| `getValidationSet(string $c, ?float $t = null)` | el idioma + sus asociados |
| `getFamily()` / `getFamilyMembers()` / `getFamilies()` | rama genealógica |
| `getMetadata()` / `getAll()` / `getCodes()` | catálogo (identidad, no estado de contenido) |

### `WordList`

`search()`, `findInText()` (detecta frases de hasta 5 palabras),
`getByRiskType()`, `getByCategory()`, `getBySeverity()`, `getNameCollisions()`,
`getStatistics()`, `requiresTokenizer()`, `getCoverage()` (`getByCategory()`, `getBySeverity()`,
`getMeta()` y `requiresTokenizer()` están obsoletos),
`supportsPhoneticFolding()`, `fold()`, `searchPhoneticExact()`,
`getFusionCandidates()`.

### `PhoneticFusionDetector` / folders fonéticos

| Método | Devuelve |
|---|---|
| `PhoneticFolderRegistry::isSupported(string $lang)` | si ese idioma tiene reglas registradas |
| `PhoneticFolderRegistry::fold(string $lang, string $text)` | forma fonética canónica para ese idioma |
| `detectFusion(string $first, string $last)` | coincidencias que cruzan la frontera (vacío si el idioma no tiene reglas) |
| `detectVariant(string $word)` | coincidencia fonética exacta de un campo completo |

---

## Estructura

```
src/                                Namespace DefamatoryContentReview\ (cada carpeta es un subnamespace)
├── DefamatoryContentReviewer.php   Fachada: construcción y validación en el idioma principal
├── NameEvaluator.php               Coincidencias literales y fusión fonética (interno)
├── Language/
│   ├── LanguageRegistry.php        Identidad de idiomas (códigos, alias, familias)
│   ├── LanguageAffinity.php        Afinidad léxica — colaborador de LanguageRegistry
│   ├── LanguageAccess.php          Diccionarios y cobertura — $reviewer->languages()
│   └── RelatedLanguageValidator.php  Validación entre idiomas emparentados — $reviewer->related()
├── Dictionary/
│   ├── WordList.php                Diccionario: carga, normalización, búsqueda
│   ├── WordListIndex.php / WordListPhonetics.php   Colaboradores de WordList (almacén, plegado)
│   ├── WordListScanner.php         Búsqueda de términos en texto
│   ├── WholeWords.php              Segundo paso: la palabra entera sin separadores o leída con símbolos de hacker
│   └── WordSegmenter.php           Parte en palabras el japonés, cantonés y tailandés (ICU, ext-intl)
├── Normalization/
│   ├── AccentFolding.php           Plegado de diacríticos
│   ├── EvasionCleaner.php          Deshace disfraces de Unicode: cirílico camuflado, invisibles, ancho completo, emoji
│   ├── HackerSpelling.php          Lecturas de una palabra con símbolos: «p|_|ta», «1d!0t4», «N.4.Z.|»
│   ├── ScriptFolding.php           Variantes estándar de griego, cirílico, árabe y hebreo
│   └── Leetspeak.php / LeetspeakFolding.php   Sustitución numérica («c3rda»)
├── Phonetic/
│   ├── PhoneticFolderRegistry.php  Qué idioma usa qué folder
│   ├── AbstractPhoneticFolder.php / CommonPhoneticAccents.php   Base compartida de los folders
│   ├── FusionSupport.php           Qué idiomas tienen fusión (fonética o literal) y por qué no el resto
│   ├── PhoneticFusionDetector.php  Fusión nombre+apellido y variantes ortográficas
│   └── Folders/                    Spanish…TurkishPhoneticFolder.php: 17 idiomas (ver tabla arriba)
├── Scoring/
│   ├── ScoringPolicy.php           Orquesta pesos/bandas/decisión (configurable)
│   └── ScoringWeights.php / SeverityBands.php / DecisionTable.php   Colaboradores de ScoringPolicy
├── Report/
│   ├── ValidationResult.php        Resultado con trazabilidad por idioma y método
│   ├── FlaggedTermCollection.php   Términos marcados y sus consultas — colaborador de ValidationResult
│   ├── TermExplanation.php         Frase legible de por qué se marcó cada término
│   ├── Messages.php                Frases del informe por idioma (config/messages/)
│   └── RiskReportBuilder.php       Arma getDetailedReport() (interno)
├── Review/                         Planillas de revisión nativa → config/ (bin/apply-review.php)
│   ├── ReviewSheet.php             Respuestas del revisor → cambios
│   ├── ReviewApplier.php           Cambios → texto nuevo de cada archivo, con chequeo de planilla vieja
│   └── ConfigEditor.php            Edita una entrada o lista sin reescribir el archivo
├── Http/
│   └── ModerationEndpoint.php      Endpoint JSON del chat, sin superglobales — lo usa public/moderar.php
└── Chat/
    ├── ChatLineReviewer.php        Revisión de mensajes de chat — ver «Revisar mensajes de chat»
    ├── ChatLineResult.php          Decisión, tipos de contenido y línea censurada de un mensaje
    ├── ChatTopics.php              Lista de temas de un idioma (palabras, ambiguas y patrones) — interno
    ├── ChatMatches.php / ChatPatternMatcher.php   Operaciones sobre los hallazgos y frases con forma — internos
    ├── SpacedLetters.php           Letras sueltas («p u t a») unidas en una palabra — interno
    ├── SpacedRunTerms.php          Términos dentro de una racha más larga («h o l a p u t a») — interno
    ├── RepeatedLetters.php / RepeatedReadings.php   Letras repetidas («puuuta»), leídas como 1 o 2 — internos
    ├── EverydayWords.php           Tapa las palabras de `everyday` antes de buscar — interno
    ├── TargetContext.php / TargetWindow.php   Sólo cuenta si va dirigido a alguien («eres un cerdo») — internos
    ├── MaskedTerms.php             Insultos con asteriscos («p*ta») — interno
    ├── CombinedReview.php          La misma línea en varios idiomas: manda la decisión más grave
    └── Inflection/                 TopicInflector (expande `forms`), contrato TopicInflection;
                                    Spanish/Portuguese/Italian/French/EnglishInflection,
                                    y la conjugación romance común en RomanceVerbs (+ *Verbs);
                                    FormSeverity (severidad por forma, `by`) y Diminutives

docs/
├── ORIGEN.md                       Por qué existe esta librería
└── RIESGOS.md                      Qué protege, qué no, y qué tiene que hacer la plataforma

config/
├── chat-topics/                    Temas del chat (sexual, belico, ambiguous, patterns, acusaciones), uno por idioma
├── bio-topics/                     Opcional: lo que alguien dice de sí mismo (datos sensibles), para revisar biografías
├── supported-languages.php         Catálogo ISO 639-3 + alias 639-1
├── language-families.php           Familias y afinidades
├── risk-categories.php             Los 11 tipos de riesgo
└── languages/                      33 diccionarios: spa.php eng.php por.php …

js/
├── limit-repeated-letters.js       Tope de letras iguales seguidas para el front (máx. 2) — sin dependencias
├── example.html                    Página de prueba
└── tests/                          node --test

tests/                              Misma división que src/ (namespace Tests\…)
├── Chat/ Dictionary/ Http/ Language/ Normalization/ Phonetic/ Report/ Review/ Scoring/
├── PrimaryLanguageValidationTest.php  ExamplesRunTest.php  FileSizeLimitTest.php
└── fixtures/
    ├── common-names.php            Nombres reales comunes por idioma (falsos positivos y benchmark)
    ├── chat-lines-detection.php    Líneas de chat que deben marcarse y que no (ChatLineDetectionTest)
    └── chat-lines-coverage.php     Una línea sexual, una amenaza y una cotidiana por idioma (ChatTopicsCoverageTest)
examples/                           Ejecutados por ExamplesRunTest
public/
├── moderar.php                     Endpoint JSON de moderación de chat (ModerationEndpoint)
├── router.php                      Servidor de la demo: php -S localhost:8000 public/router.php
└── demo.html                       Chat de prueba: tope de letras del front + decisión del servidor
bin/benchmark.php                   Nombres validados por segundo, por idioma
bin/false-positives.php             Palabras frecuentes de un idioma que el chat censuraría
bin/review-sheets.php               Planilla CSV de revisión nativa de un idioma
bin/apply-review.php                Aplica a config/ una planilla revisada (plan; --apply escribe)
review/                             Planillas generadas, una por idioma (ver review/README.md)
_Garbage/                           Obsoleto, conservado sin borrar (ver su README)
```

Ningún archivo de `src/`, `tests/`, `examples/` o `bin/` supera 100 líneas de código
—sin contar las vacías ni las de comentario— (lo verifica `FileSizeLimitTest`) — cuando una clase
crece más allá de eso, se descompone en colaboradores internos (mismo
patrón en todo el proyecto: `ScoringPolicy`/`WordList`/`ValidationResult`/
`LanguageRegistry` conservan su API pública intacta; sólo
`DefamatoryContentReviewer` se dividió rompiendo API, en objetos propios
como `languages()`/`related()`, porque ahí no alcanzaba con recomponer
internamente). `config/languages/*.php` queda exento: son diccionarios de
datos, no lógica.

## Añadir un idioma

1. Crear `config/languages/<iso639-3>.php`:

```php
return [
    'meta' => [
        'code' => 'cat',
        'coverage' => 'basic',
    ],
    'words' => [
        'animal' => [
            ['word' => 'porc', 'riskType' => 'animal', 'severity' => 'medium'],
        ],
    ],
];
```

2. Registrarlo en `config/supported-languages.php`, que es donde viven su nombre, su nombre nativo, su familia y su código de dos letras (el `meta` del diccionario solo lleva `code`, `coverage` y, si hace falta, `requiresTokenizer`: `LanguageMetaTest` rechaza los campos duplicados).
3. Añadirlo a su familia y declarar afinidades en `config/language-families.php`.

Los tests verifican automáticamente que todo idioma registrado tenga
diccionario, que declare su propio código y que use tipos de riesgo y
severidades válidos.

## Ampliar un diccionario existente

Añadir entradas en la categoría que corresponda y subir `coverage` cuando el
idioma quede cubierto en las once categorías de riesgo. Marcar
`nameCollision => true` en todo término que también sea nombre o apellido
documentado — es lo que evita que la lista negra borre linajes reales.

Los 24 diccionarios en nivel `moderate` necesitan sobre todo revisión de
hablantes nativos, no más palabras — ver [`CONTRIBUTING.md`](CONTRIBUTING.md)
para el proceso y qué verifica `DictionaryIntegrityTest` en cada cambio.

## Tests

```bash
./vendor/bin/phpunit          # tests, ejemplos, límite de líneas, falsos positivos
phpstan analyse               # análisis estático, nivel 6 (phpstan.neon.dist)
php bin/benchmark.php 10000   # rendimiento: comparar antes/después en la misma máquina
```

El CI corre los tres en PHP 8.1–8.4. `CommonNamesFalsePositiveTest` cruza
nombres y apellidos reales frecuentes de cada idioma con fusión (y de inglés
y árabe, para la búsqueda literal) y exige cero detecciones: si un término o
una regla nueva marca un linaje real, falla ahí.

---

## Limitaciones

- La detección literal es por término completo o frase de hasta cinco palabras;
  no encuentra palabras incrustadas dentro de una sola palabra sin cruce de
  frontera (ver la sección de fusión fonética más arriba). La transliteración
  numérica de un solo carácter sí se cubre (ver «Evasión cubierta y no
  cubierta»).
- La fusión cubre 26 de los 33 idiomas: 17 con plegado fonético
  (`PhoneticFolderRegistry`) y 9 con fusión literal (`FusionSupport`).
  Quedan fuera inglés, árabe, hebreo, japonés, tailandés, cantonés y
  vietnamita (motivos en la sección «Fusión literal»). La fusión exige que
  el término se lea al principio o al final del nombre completo, así que
  un chiste con el término en medio no se detecta: es el precio de no
  marcar nombres reales como «Emine Kaya». En coreano la
  longitud mínima se cuenta en sílabas, así que sólo alcanza a los
  términos más largos. En todos, sólo cubre el cruce entre nombre y
  apellido, no la re-segmentación dentro de un único campo.
- 3 diccionarios (`isl`, `swa`, `tgl`) siguen en `basic`, y los 24 en
  `moderate` siguen necesitando revisión de hablante nativo antes de
  producción — es una base verificable, no una traducción exhaustiva.
- El árabe dialectal y las variedades regionales del chino no están cubiertos.
- La distancia de edición («Cerrda») no está cubierta: ver el docblock de
  `StructuralEvasionTest::testEditDistanceEvasionIsADeliberateGap()` para el porqué.
- Las afinidades son aproximaciones, no medidas.
- El módulo no decide por la plataforma: `decide()` propone, y los casos
  `review` requieren persona.

## Licencia

MIT
