# Cambios del pulido

## Primera vuelta
- ✅ C1 · `README.md` · sección «Requisitos»: PHP 8.3 y extensiones `mbstring`, `dom`, `libxml` (obligatorias), `bz2` e `intl` (opcionales), con el `apt install` de Ubuntu 24.04.
- ✅ C1 · `src/cargar.php` · si falta una extensión obligatoria, avisa cuál y sale con código 2 (probado con `php -n`).
- ✅ D2 · `00-CONTEXTO_IA.md` · contexto para otra IA: stack, arquitectura, decisiones y comandos.
- ✅ D4 · `02-PENDIENTES.md` · lo que queda, con prioridad.

## Segunda vuelta (respuestas: VPS Ubuntu desde Windows; se copian Parsing-fb-in-mas y defamatory-content-review)
- ✅ D3 · `despliegue/desplegar-vps.sh` · sin argumentos simula; `--aplicar` respalda lo que hay en el VPS y copia con `tar` sobre `ssh`. Nunca borra. Probado en simulación y con el `.env.ejemplo` sin completar; **la copia real por ssh no se pudo probar aquí** (no hay `ssh` en este entorno).
- ✅ D3 · `despliegue/.env.ejemplo` y `despliegue/.gitignore` · variables del VPS con `<<COMPLETAR_...>>`; el `.env` no se sube.
- ✅ D1 · `00-LEEME.md` · pasos cortos de Windows al VPS.
- ✅ `02-PENDIENTES.md` · agrega probar el despliegue real.

## Tercera vuelta
- ✅ C1 · `despliegue/.gitattributes` · fuerza fin de línea LF en `*.sh` y `.env.ejemplo` (con CRLF, bash fallaba con `set: pipefail: invalid option name`).
- ✅ C2 · `despliegue/desplegar-vps.sh` · el `.env` se carga quitando los `\r` (con CRLF, cada valor quedaba con un `\r` pegado).
- ✅ `00-LEEME.md` · una línea sobre qué hacer si el script falla en Windows.

## Cuarta vuelta
- ✅ C1 · `despliegue/desplegar-vps.sh` · `VPS_RUTA` debe ser absoluta (empezar por `/`); con `~` el shell lo expandía en el equipo de la persona y entre comillas se creaba una carpeta llamada `~`. Si la ruta empieza por la carpeta personal local, avisa.
- ✅ C2 · `despliegue/desplegar-vps.sh` · `VPS_PUERTO` debe ser un número (antes el fallo aparecía recién en `--aplicar`).
- ✅ `despliegue/.env.ejemplo` y `00-LEEME.md` · aclaran que la ruta del VPS es absoluta y sin `~`.

## Analizadores más cortos
- ♻️ Cada red dice sus datos en constantes (`RED`, `DOMINIOS`, `RESERVADOS`, `PUBLICACIONES`, `DOMINIOS_DE_PUBLICACION`) en vez de repetir hasta cinco métodos que solo devolvían un valor.
- ♻️ `src/Analizador.php` (de 351 a 179 líneas) deja en `src/Analizador/Direccion.php` lo que se lee de la dirección y en `src/Analizador/Campos.php` lo que se lee del título, Open Graph y schema.org.
- ♻️ `deLaDireccion()`: el identificador que lleva la dirección, que buscaban por separado LinkedIn, Bluesky y las páginas de fallecidos.
- ✅ Dos comprobaciones nuevas: todo analizador pone su `RED`, sin repetirla, y solo Mastodon y el genérico van sin dominio.

## Errores y módulos (quinta vuelta)
- 🔒 `src/WikidataEntidad.php`: una fecha de muerte de relleno en Wikidata (`+0000-00-00`, `+1850-13-45`, un año de más de cuatro cifras) hacía fallecida a la persona, igual que el fallo ya corregido en schema.org y WikiTree. Ahora se valida con `Fechas::normalizar` (el año a. C. válido se conserva).
- 🛟 `bin/purgar.php`: con `--en-sitio` no revisaba si la escritura falló (disco lleno) y reemplazaba el archivo con una salida cortada. Ahora sale con 1 y deja el original intacto; el archivo nuevo conserva los permisos del original.
- ♻️ `Lote::lineas()` reemplaza el bucle de leer JSONL que estaba copiado en `purgar.php`, `cruzar.php` y `wikidata-nombres.php`; `Purga::flujo()` saca de `purgar.php` el recorrido, para probarlo.
- ♻️ `src/Wikidata.php` (de 400 a 261 líneas) deja en `src/WikidataEntidad.php` (151) lo que se lee de una entidad.
- ✅ 13 comprobaciones nuevas (501 en total) y el ayudante `memoria()` de las pruebas.

## Sexta vuelta
- 🐞 `src/Metadatos.php`: el JSON-LD con `@type` escrito como `"schema:Person"` o `"https://schema.org/Person"` (el mismo tipo con prefijo o dirección completa, solo o en una lista) no se reconocía como persona, y se perdían sus datos, la fecha de muerte incluida. Ahora lo reconoce `esPersona()` (`PersonalAssistant` y `MyPerson` siguen sin serlo).
- ✅ 7 comprobaciones nuevas (508 en total).

## Séptima vuelta
- 🔒 `src/Diagnostico.php`: `bin/diagnostico.php` (con o sin `--esqueleto`) dejaba el dominio de la URL tal cual, y el de una página personal (`ana-perez.com`, `ana.github.io`) o el usuario y la clave dentro de la dirección identifican a alguien: la salida no se podía compartir «sin datos de nadie». Ahora el dominio solo se conserva si es el de una red conocida (`DOMINIOS` de los analizadores), con `www.` o sin él; cualquier otro subdominio y cualquier otro dominio salen enmascarados.
- ✅ 6 comprobaciones nuevas (514 en total).

## Octava vuelta
- ⚡ `src/Cruce.php` y `src/IndiceCruce.php`: el índice de `bin/cruzar.php` va por nombre de pila y otra palabra del nombre (`porPrimeroYOtra`, en vez de `porPrimero`), y los nacimientos lejanos se descartan antes de comparar los nombres. Con 20.000 contra 100.000 personas inventadas, de 131 a 5 s con la misma salida, y de 220 a 266 MB de memoria.
- ✅ 7 comprobaciones nuevas (521 en total).

## Octava vuelta
- 🐞 `src/Analizador.php`: un perfil de Facebook `/people/Nombre/número` sale con usuario `id:número` y, a la vez, con el aviso «la dirección parece una publicación u otra página, no un perfil: sin usuario» (la ruta `people` está reservada). El aviso era falso y contradecía al campo. Ahora solo se da si el perfil de verdad quedó sin usuario.
- ♻️ `Campos::descripcionOPersona()` reemplaza la misma expresión copiada en `Facebook` y `LinkedIn`; `Mastodon::reconoce()` usa `titulo()` en vez de repetir su lógica. Sin cambios de comportamiento.
- ✅ 3 comprobaciones nuevas (524 en total).

## Novena vuelta
- ✅ `src/YouTube.php`: una dirección de canal `/channel/UC…`, `/c/Nombre` o `/user/nombre` da su identificador como usuario (antes salía sin usuario y sin aviso; solo `/@nombre` contaba). Decisión de la persona. La prueba «una ruta sin @ no da usuario» pasó a decir lo contrario para `/channel/`, y se agregaron `/c/`, `/user/`, `/@`, la página de inicio y una ruta sin canal. 529 comprobaciones.

## Décima vuelta
- 🔒 `src/Lote.php` (`claveUrl`): una página guardada desde un subdominio de idioma con pestaña (`es-la.facebook.com/ana/about`) o con el nombre del memorial (`es.findagrave.com/memorial/123/ana`) NO coincidía con la exclusión `facebook.com/ana` ni `findagrave.com/memorial/123`: el subdominio se quitaba después de las reglas que quitan la pestaña y el nombre, que miran el dominio ya limpio. Una persona excluida podía salir al reprocesar. Ahora el subdominio se quita primero.
- 🔒 `src/Lote.php`: `github.com/Ana.Ej/?tab=repositories` (con barra antes de `?`) no coincidía con `github.com/ana.ej`; sin la barra sí. Ahora ambas dan la misma clave.
- ✅ Una prueba de propiedad (la clave de una clave es la misma, 162 direcciones × 2 modos) y 7 casos puntuales: 537 comprobaciones. Las pruebas nuevas fallan con el código anterior.

## Undécima vuelta
- ⚠️ `src/LinkedIn.php` + `src/Analizador.php` (gancho nuevo `avisosDeLaRed`, vacío por defecto): una dirección de `/company/`, `/school/`, `/showcase/`, `/groups/` o `/jobs/` avisa «no es una persona: no es un perfil que cruzar». Antes se procesaba como si fuera un perfil, sin aviso.
- 🛠️ `src/Metadatos.php`: el JSON-LD envuelto en `//<![CDATA[ … //]]>` (o `/*<![CDATA[*/ … /*]]>*/`) se leía mal y la persona se perdía en silencio; ahora se quita la envoltura antes de `json_decode`.
- ✅ 2 pruebas nuevas (547 comprobaciones); fallan con el código anterior.

## Pasada del 25-dic-2026
- ✅ C6 · `02-PENDIENTES.md` · quita «Acelerar `WordListScanner`»: ya se hizo en `../defamatory-content-review/` (#1769).

## Duodécima vuelta
- ♻️ `src/Cli.php`: `Cli::fallar($mensaje, $codigo = 2)` escribe en la salida de errores y termina; sustituye 15 pares `fwrite(STDERR, …); exit(N);` repetidos en `Cli`, `cruzar.php`, `purgar.php`, `wikidata.php` y `wikidata-nombres.php` (el 2 es error de uso; el 1, trabajo fallido). `usoIncorrecto()` y `noSePudoLeer()` lo usan. Mismos mensajes y mismos códigos de salida (lo cubren las pruebas de los programas).
- 🔎 Revisé además cada programa de `bin/` con archivos vacíos, carpetas, rutas que no existen, BOM, líneas en blanco y JSON que no son objetos: ningún fallo nuevo.

## Decimotercera vuelta
- 🔒 `src/Lote.php` (`claveUrl`): una exclusión por dirección de un video de YouTube no coincidía con el mismo video con `&t=5s` (desde qué segundo), `feature`, `pp` o `ab_channel`, ni con `youtu.be/…?t=30`; y una de Threads no coincidía con el enlace de compartir (`?xmt=…&slof=1`). Esos parámetros solo dicen desde dónde se llegó o dónde empieza el video, así que ahora se quitan de la clave. `list=` sigue contando (otra lista, otra página) y el id del video sigue distinguiendo mayúsculas en `repetida`.
- ✅ 1 prueba nueva (553 comprobaciones).

## Decimocuarta vuelta
- 🛠️ `src/Wikidata.php` y `bin/wikidata.php`: un volcado cortado (el `.json.gz` de varios GB bajado a medias) terminaba «bien»: PHP lee hasta donde hay y `fgets` devuelve false sin error, así que salía con código 0 y el único rastro era «1 corruptas, saltadas». `recorrer()` devuelve ahora `completo` (llegó al `]` final, o se paró por `--max`) y el programa avisa y sale con 1 si no. Se verificó con la muestra comprimida y cortada a 300 bytes.
- ✅ 1 prueba nueva con 4 comprobaciones (557 en total); la de volcado cortado falla con el código anterior.

## Decimoquinta vuelta
- 🔒 `src/Diagnostico.php` (`enmascarar`): el esqueleto que se puede compartir «sin el nombre de nadie» dejaba sin enmascarar las marcas combinables (categoría `\p{M}`): en `अनिता शर्मा` salía `xxिxा xx्xा` y en `สมชาย ใจดี`, `xxxxx xxxี`, o sea las vocales del nombre. Ahora las marcas se enmascaran como letras (`xxxxx xxxxx`). Los acentos sueltos (e + U+0301) también.
- ✅ 3 comprobaciones nuevas (560 en total); fallan con el código anterior.

## Decimosexta vuelta
- 🔒 `src/Fechas.php` (`normalizar`): aceptaba fechas que no existen (`1850-02-30`, `1851-02-29`, `1850-04-31`) y un año de cinco cifras recortado a cuatro (`12345-01-01` daba `1234`). Como una fecha de muerte válida es lo que abre las fechas, lugares y parientes de un perfil, una fecha de relleno o mal escrita ya no la abre: ahora da null y la persona sigue como posiblemente viva. Se usa `checkdate` (con años bisiestos) y el año y el mes deben ser de cifras justas.
- ✅ 2 comprobaciones nuevas (562 en total); fallan con el código anterior.

## Decimoséptima vuelta
- 🛠️ `src/Metadatos.php` (`aUtf8`): una página guardada en Latin-1, Windows-1252 o Windows-1251 (un blog viejo con `schema.org/Person`) se leía forzada como UTF-8: sin `<meta charset>` salía «JosÃ Muñoz» (se perdía una letra), y con él, el nombre quedaba doblemente decodificado. Ahora una página que no es UTF-8 válido se pasa desde la codificación que declara (o Windows-1252 si no declara ninguna), y el `<meta charset>` se reescribe a UTF-8 para que libxml no decodifique dos veces; una página UTF-8 que declara otra cosa por error se lee como UTF-8. Si declara UTF-8 y trae un byte malo, solo se sustituye ese byte.
- ✅ 7 comprobaciones nuevas (569 en total); 3 de ellas fallan con el código anterior.

## Decimoctava vuelta
- 🛠️ `src/Metadatos.php` (`filtrarPersona`, `cadena`): una `Person` de JSON-LD que da el nombre como `givenName` + `familyName` (muy común) salía sin nombre y con el aviso «sin nombre»; y un `name` que fuera una lista (`["Ana", "Anita"]`) o un objeto de valor (`{"@value": "Ana"}`) se ignoraba. Ahora se arma el nombre con `givenName`, `additionalName` y `familyName` si no hay `name` (que sigue teniendo prioridad), y `name`, `jobTitle`, `description` y `url` aceptan esas formas.
- ✅ 8 comprobaciones nuevas (577 en total); 4 fallan con el código anterior.

## Decimonovena vuelta
- ⚠️ `src/Sensibles.php`: la lista de religión no tenía «cristiano/a» (ni en portugués, francés y alemán) ni hinduismo y sijismo: «Soy cristiana y madre» no marcaba nada. Se agregan `cristiano`, `cristiana`, `cristianos`, `cristianas`, `cristao`, `chretien*`, `christlich*`, `hindu`, `hinduista` y `sikh`. No se usa la raíz `cristian*` para que el nombre «Cristian» no dé falsas alarmas. Solo suma marcas para que una persona lea el texto con más cuidado; no cambia qué se guarda.
- 🔎 Revisé también, sin hallar fallos: el cruce es simétrico (60 rondas de 25×25 perfiles al azar dan las mismas parejas y puntajes al cruzar A con B que B con A).
- ✅ 6 comprobaciones nuevas (583 en total).

## Vigésima vuelta
- 🛠️ `src/GitHub.php`: leía solo `og:title`, a diferencia de las demás redes (`Campos::titulo()`, que cae a `<title>`): una página de GitHub guardada sin `og:title` salía con usuario pero sin nombre. Ahora usa `self::titulo($d)`.
- 🔎 Revisé sin hallar fallos: `Revision`, `Detector`, `Mastodon` y los 15 analizadores en el reparto por dominio.
- ✅ 2 comprobaciones nuevas (585 en total); 1 falla con el código anterior.

## Vigésima primera vuelta
- ✅ C1 · `despliegue/desplegar-vps.sh` · la directiva de ShellCheck silencia también SC1090, que es el aviso que da la carga del `.env`. No cambia el funcionamiento.

## Vigesimoprimera vuelta (pulido: aplicar todo)
- ⚠️ C1 · `src/Lote.php` `claveUrl`: `fb.me` y `instagr.am` ahora valen como `facebook.com` e `instagram.com`. Una exclusión escrita con el enlace corto no coincidía con la dirección larga, y esa persona no se excluía.
- 📝 C2 · `README.md`: `RECLAMOS.md` se nombra con su ruta, `../RECLAMOS.md`.
- 🛠️ C3 · `src/Wikidata.php` `leerNombres` y `bin/wikidata-nombres.php`: avisan (código 1) si el volcado termina sin su «]» final y faltan nombres pedidos, como ya hacía `bin/wikidata.php`. `leerNombres` recibe un tercer parámetro por referencia, `$completo`.
- 🧪 C4 · `src/Metadatos.php` `limpiar`: **sin cambio de comportamiento, a propósito**. La segunda decodificación de entidades hace que «O&amp;#39;Brien» salga «O'Brien»; quitarla perdería apóstrofos de nombres para ganar un «&lt;» literal que casi no aparece. Se dejó comentado y con una prueba que lo fija.
- 🔡 C5 · `src/Diagnostico.php` `enmascarar`: con `intl`, el texto pasa a NFC antes de enmascarar, y un acento suelto da lo mismo que uno precompuesto («Jose» + U+0301 → `xxxx`, antes `xxxxx`). Sin `intl`, igual que antes.
- ⏭️ C6, C7 y C8 no se aplican: piden una decisión tuya o una máquina que no tengo; quedaron en `02-PENDIENTES.md` (ítem 9).
- ✅ 10 comprobaciones nuevas (595 en total); 7 fallan con el código anterior.
