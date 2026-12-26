# Acceso: qué es privado y quién puede verlo

El proyecto no tiene cuentas de usuario (es un addon de un solo operador), así que hay **una sola identidad con privilegios: el propietario**. Se identifica con un secreto compartido, `OWNER_TOKEN`. Todo lo que es privado exige ser el propietario; el resto es público. Hay un segundo rol, más chico, que no es el propietario: el **revisor de exclusiones** (ver «El revisor de exclusiones» más abajo).

La lógica está en [`src/Support/Seguridad/AccessPolicy.php`](../src/Support/Seguridad/AccessPolicy.php) y los controladores la usan a través de tres métodos de `BaseController`: `soloPropietario()`, `pedirPropietario()` y `exigirPropietario()`.

## Qué es privado y cómo responde

| Recurso | Quien no es el propietario recibe |
|---|---|
| Colección con `publica = false`: `/{id}/`, `/{id}/1/`, `/{id}/3/` (GEDCOM) | **404**, idéntico al de un id que no existe |
| Pedidos del POS: `/{código de 16 dígitos}/` y sus acciones | **404**, igual (salvo para la sesión que hizo la compra) |
| Página de edición de una colección: `/{id}/2/` | **404** si la colección es privada; **401** si es pública. El enlace «Editar» solo lo ve el propietario; para entrar, `/0/` |
| GEDCOM de una colección: `/{id}/3/` | Igual que la anterior: **solo lo baja el propietario**, también el de una colección pública |
| Área de cuenta, genealogía y POS: `/0/` y sus acciones | **401** (el navegador pide la clave); **404** si no hay `OWNER_TOKEN` |
| Búsqueda de colecciones (`/b/7/`) | las privadas no aparecen, ni buscándolas por su nombre exacto |
| Marca de «vive / falleció» de una persona: `/{id de persona}/5/` | **401** (el navegador pide la clave); **404** si no hay `OWNER_TOKEN`. Guardar exige además el token CSRF del formulario |
| Pedidos de retiro: `/0/3/` | **401**, como el resto del área de cuenta. Decidir exige además el token CSRF |
| Textos por revisar: `/0/5/` | Igual que la anterior |
| Página retirada (ver «Pedidos de retiro»): `/{id}/` y todas sus acciones | **410** «Página retirada». El propietario la sigue viendo |

**Por qué 404 y no 401 o 403.** Los ids son URLs públicas y casi secuenciales: un 401 o un 403 confirmaría cuáles existen. Es lo que la sección «Recursos privados» de `README_URLS.md` ya prometía y el código no cumplía. Lo único que responde 401 es lo que se sabe que existe: el área de cuenta, la edición de una colección pública y la marca de vida de una persona (las personas son públicas, así que pedir la clave no confirma nada). El área de cuenta es además el punto de entrada del propietario.

**Cómo se ve un error.** Un 404, 401, 403, 405, 429 (el de un pedido de retiro) o 500 es una página del sitio, con su encabezado, su caja de búsqueda y un enlace para volver (`src/Support/ErrorPage::pagina()` y `views/{sitio}/error.php`), pero **sin dirección propia**: lleva `noindex` y no lleva ni `canonical` ni `hreflang`. Eso último también protege la regla de arriba: la página oculta y la inexistente salen del mismo código y no se diferencian ni en el cuerpo (`ResponseHeadersTest` lo compara por HTTP). Si la página no se puede dibujar (un layout roto), responde el título sin diseño y el log lo dice: un error que falla taparía el error que reporta. **El 429 del limitador global** (`public/index.php`) sigue siendo el título pelado a propósito: contesta a quien abusa y no debe costar nada.

Las páginas públicas no piden nada: una colección con `publica = true`, las personas, los lugares, los grupos, las organizaciones, los sucesos, los registros y todo el catálogo del POS.

## Personas que podrían estar vivas

Quien no es el propietario no ve lo que se sabe de las personas que podrían estar vivas. Una persona se **presume viva** cuando:

- no tiene un suceso de defunción **propio**, **y**
- su nacimiento tiene fecha y fue hace menos de **110 años** (`Privacidad::ANIOS_VIVA`).

Una fecha de nacimiento a exactamente 110 años ya cuenta como antigua.

**Quien no tiene fechas se oculta** (`Privacidad::sqlSinFechas()`, como «Persona privada»; decidido por la persona a cargo el 24 de diciembre de 2026: hasta entonces se mostraba, para no vaciar el catálogo). Se muestra si algo prueba que es antigua:

- **participó en un suceso** de hace 110 años o más, con el rol que sea; **o**
- **un descendiente suyo** participó en uno, por muchas generaciones sin fechas que haya en medio: un antepasado no puede ser más joven.

Para que un antepasado sin fechas se vea, basta anotar un nacimiento, un matrimonio o una defunción antiguos, suyos o de un descendiente. La marca «Falleció» no basta, porque no dice cuándo.

**Un visitante solo ve el año de una fecha** (`Privacidad::sqlFecha()`): en las fichas, las listas, los sucesos, los registros, los miembros de una organización, el GEDCOM y los datos para buscadores. Las listas siguen en el orden de la fecha completa.

**Un visitante no lee un texto que nadie ha revisado** (`Privacidad::sqlTexto()` y `sqlRevisado()`, migración `022_textos_revisados.sql`). Un registro sin revisar no existe para él: su título y su fuente suelen nombrar a alguien. De un suceso, una colección o un apellido ve lo demás, sin la descripción (ni el origen del apellido), y no la encuentra buscando.

- El propietario los lee y decide en **`/0/5/`** («Textos por revisar»): publicar, no publicar o dejarlo para después. Puede publicar de una vez los que dejó sin marcar en la página, y volver atrás una decisión.
- **Un texto que cambia vuelve a esperar.** Se compara la revisión con `actualizado_en`, así que quien cambia una fila a mano o en una importación tiene que poner esa fecha (migración 010). Si no la pone, el texto nuevo se ve sin que nadie lo haya leído.
- **El nombre y la descripción de una colección** se cambian en su página de edición (`/{id}/2/`), y los dos pasan por el filtro de difamación. Una descripción nueva vuelve a esperar. El nombre se ve enseguida, sin pasar por la cola: si el filtro lo marca, no se guarda hasta que el propietario confirma que lo leyó.
- **Al aplicar la migración, todo lo que ya había queda sin revisar**, y por tanto oculto.
- **No cubre** el nombre de una colección, de una organización ni de un lugar, el tipo de un registro, ni el rol de un participante o de un miembro: son textos libres que se siguen mostrando.

**Quien murió hace menos de 50 años tampoco se muestra** (`Privacidad::ANIOS_DEFUNCION`, decidido por la persona a cargo el 24 de diciembre de 2026; la ley no fija un número: ver [`EVALUACION-DE-IMPACTO.md`](../../EVALUACION-DE-IMPACTO.md)). Se oculta en los mismos lugares, con el nombre «Persona privada». Cincuenta años exactos ya cuentan como antiguos.

- Si tiene dos defunciones con fechas distintas, manda la más reciente.
- Si se sabe que murió pero **no cuándo** (una defunción sin fecha, o la marca «Falleció»), se oculta mientras haya nacido hace menos de 110 años.
- **Lo que no cubre:** quien nació hace más de 110 años y no tiene defunción registrada se muestra, aunque pudo morir hace menos de 50.

**Qué sucesos cuentan como suyos.** Un nacimiento o una defunción es de quien figura en él con el rol `principal` (`Privacidad::ROL_PRINCIPAL`). Registrar una defunción (`declarante`), ser madre, padre o padrino en un nacimiento, o ser testigo, es estar presente, no morir ni nacer: quien firmó la defunción de otra persona sigue presumiéndose viva, y en su ficha, en los lugares de nacimiento y en los apellidos solo cuentan su propio nacimiento y su propia defunción. Una defunción registrada con otro rol no da por fallecida a la persona: si nació hace menos de 110 años, o no tiene fechas, queda oculta (de más, no de menos); se corrige poniéndole el rol `principal`. Hay una excepción, a propósito: quien no tiene nacimiento propio se toma por no más joven que su hijo, así que queda oculta mientras el hijo lo esté.

**Corregir la deducción.** La columna `personas.viva` (migración `002_personas_viva.sql`) manda sobre las fechas: `TRUE` = vive, `FALSE` = ya falleció, `NULL` = deducirlo. Sirve para marcar a quien vive pero no tiene fechas, o a quien ya murió sin que conste su defunción (deja de figurar como viva, pero para mostrarla hace falta una defunción con fecha de hace 50 años o más). El propietario la cambia en la ficha de la persona, en **Privacidad** (`/{id de persona}/5/`, un enlace que solo ella ve): «Vive», «Falleció» o «Deducirlo de las fechas». Una persona que solo está en colecciones privadas se oculta de todos modos, sea cual sea la marca.

| Dónde aparece | Qué ve un visitante |
|---|---|
| La persona (`/{id}/` y sus acciones) | La página existe, para que un enlace desde un árbol no se rompa, pero solo dice «Persona viva»: sin nombre, sexo, apellido, fechas, lugar, familiares ni sucesos. Sus padres también la identificarían |
| Árboles (colección, ascendencia, descendencia, vínculos) | Aparece como «Persona viva» en su lugar, para que el árbol conserve su forma; va después de los demás y ordenada por id, para que el orden no diga nada de ella |
| Búsqueda | **No aparece**, y no se puede encontrar por su nombre ni por «persona viva»: si se la encontrara aunque solo se viera la máscara, cualquiera podría comprobar si existe alguien con ese nombre |
| Apellidos (grupos) | No cuenta, no sale en la red del apellido y no pesa en los lugares de nacimiento. Tampoco pesa un nacimiento con un participante vivo |
| Lugares, miembros de organizaciones | No aparece. La lista de nacidos en un lugar tampoco incluye los nacimientos con un participante vivo: el lugar es justo lo que la delataría |
| Sucesos | Un suceso con **algún** participante vivo no existe para el visitante (404, ni en búsquedas ni en listas ni en la cronología de nadie), porque su fecha, lugar o descripción lo delatarían. Lo único que sobrevive es **el año**, en la ficha de la persona fallecida a quien pertenece el suceso (su nacimiento o su defunción): `1950`, nunca el día ni el lugar |
| Registros | Un registro que documenta un suceso así tampoco existe: su título y su fuente suelen nombrar a la persona |
| GEDCOM | La persona sale como «Persona viva», sin sexo, fechas ni lugar; la forma del árbol se conserva y todos los punteros siguen resolviendo. De un suceso oculto, el GEDCOM lleva solo el año (`2 DATE 1950`) y ningún `PLAC` |

El propietario lo ve todo y sus consultas son las de siempre.

**Exclusiones.** Una persona con una exclusión **activa** (la tabla `exclusion`, migración `016_exclusion.sql`) se oculta igual que una persona viva o privada, con el mismo disfraz y en los mismos lugares: `Privacidad::sqlExcluida()` es una causa más de `sqlOculta()` y de `personas()`. La pidió ella, un familiar directo si ya murió, o su apoderado, con una prueba escrita; oculta una exclusión **activa**, o una **pendiente con su bloqueo temporal aplicado** (`exclusion_bloqueo`, migración `020_exclusion_bloqueo.sql`); las demás pendientes, una rechazada y una revocada no. **El bloqueo temporal** se pide con una casilla del formulario y no oculta nada hasta que el revisor lo aplica en `/x/`, escribiendo qué vio para comprobar quién pide; termina solo cuando la solicitud se verifica o se rechaza. La ley da dos días hábiles para responderlo (art. 11): el panel pone primero los que esperan, y el cron de `bin/solicitudes.php` avisa de que llegó una (cuántas, nunca de quién). Una excluida que nació hace más de 110 años se ve como «Persona privada»; si se presume viva, como «Persona viva». La tabla guarda quién pidió, un motivo y una razón de rechazo de listas cerradas, la prueba y las fechas, y ninguna categoría de la persona. Su historial (quién hizo qué con cada solicitud y cuándo, sin razón ni prueba; el actor es un identificador opaco) está en `exclusion_evento`, migración `017_exclusion_evento.sql`: solo se agrega, y eso lo garantiza `ExclusionRepository`, no un trigger (el `Migrator` no admite cuerpos procedurales): nada del sitio hace UPDATE ni DELETE sobre ella, y una prueba lo comprueba leyendo el código. Ese repositorio es quien pide, verifica, rechaza y revoca una exclusión (cada paso, un `UPDATE` guardado por el estado de origen más su evento, en una transacción); lo llaman el panel `/x/` (revisor y propietario) y el formulario público `/q/{id}/`. Es el mismo esquema que el módulo [`personas-especiales/`](../../personas-especiales/README.md), en su versión portable; si cambias uno, cambia el otro. Queda fuera de todas las consultas derivadas (búsqueda, apellidos, lugares, organizaciones, sucesos, registros, árbol, GEDCOM y sitemap: `ExclusionEnTodasLasConsultasTest` las compara con ocultar a la misma persona con `viva = TRUE`). Una persona con una exclusión **pendiente o activa** no se puede fusionar con otra (`FusionRepository`); las rechazadas y revocadas pasan a la que se queda. Su ficha existe como la de cualquier oculta, con el disfraz: no se distingue de ellas, y sí de un id que no existe (404).

Cómo está hecho: `Privacidad` entrega **expresiones de tabla** (`personas()`, `sucesos()`, `registros()`) que sustituyen a las tablas en cada consulta, así que una consulta no puede olvidarse de ocultar algo: solo ve la versión ya oculta. Los repositorios reciben el `Privacidad` de la petición y, si nadie se lo pasa, usan el del visitante: olvidarse oculta de más, nunca de menos. `PagesTest::testNoPageShowsAVisitorAnythingAboutLivingPeople` recorre todas las páginas que la base de demostración puede producir y falla si una consulta o página nueva olvida a `Privacidad`.

## Personas de colecciones privadas

**Un árbol nuevo es privado** (migración `023_colecciones_privadas.sql`): quien lo guarda sin decir nada en `publica`, como una importación, no lo publica. Se publica, o se vuelve a hacer privado, en su página de edición (`/{id}/2/`), que dice antes cuántas de sus personas ve hoy un visitante. Los árboles que ya existían al aplicar la migración quedan como estaban.

Una colección privada oculta **la colección** (su página, su árbol y su GEDCOM). Para que además no se pueda llegar a sus personas por su id, por la búsqueda o por una página de lugar, apellido o suceso, una persona es **privada** cuando **no está en ninguna colección pública** (`colecciones.publica`): solo en privadas, o en ninguna.

Basta una colección pública para que la persona se vea: lo que alguien decidió publicar no se oculta porque otra persona lo haya guardado también en un borrador. Una persona que **no está en ninguna** colección también es privada: nadie ha decidido publicarla (hasta diciembre de 2026 se veía). Así, una importación que se olvide del árbol no publica a nadie.

`/0/1/` («Mis colecciones») le dice al propietario cuántas hay sueltas. Se ponen en un árbol en su página de edición (`/{id}/2/`), que lista a las sueltas, busca a las demás por nombre y agrega o quita a las marcadas. Quitar a alguien no borra su ficha. Ninguna de las dos cosas cambia `actualizado_en`: la descripción de la colección no vuelve a la cola de revisión. Para agregarlas a todas de una vez, con SQL:

```sql
INSERT INTO coleccion_personas (coleccion_id, persona_id)
SELECT 1234567, p.id FROM personas p  -- 1234567: el número del árbol
 WHERE NOT EXISTS (SELECT 1 FROM coleccion_personas cp WHERE cp.persona_id = p.id);
```

Se oculta igual que una persona viva (ver la tabla de arriba: ficha vacía, sin búsqueda, sin lugares ni apellidos, sin sus sucesos ni los registros que la documentan, GEDCOM sin datos), con una diferencia: su nombre se lee **«Persona privada»**, no «Persona viva», porque no se trata de que viva. Los sucesos que comparte con una persona visible desaparecen de la cronología de esta, como pasa con los de una persona viva.

Es una regla de lectura, no un estado: se evalúa en cada consulta. Si la colección se publica, sus personas se ven en la siguiente petición; si la única colección pública de alguien pasa a privada, deja de verse. Lo mismo ocurre con la deducción de «viva»: ninguna de las dos se guarda.

El propietario lo ve todo.

## Configurar

1. Generar el secreto: `openssl rand -hex 32`.
2. Ponerlo en `.env` (o en el entorno del servidor) como `OWNER_TOKEN=...`.
3. Opcional: otro secreto para el revisor de exclusiones, `REVISOR_TOKEN=...` (distinto del anterior).

**Falla cerrado.** Sin `OWNER_TOKEN`, o con uno de menos de 20 caracteres, nadie es el propietario y todo lo privado queda cerrado para todos. Olvidar configurarlo nunca abre nada; el log lo avisa con un *warning* cada vez que alguien abre `/0/`, que es el punto de entrada del propietario.

## Entrar como propietario

- **Navegador:** abrir `/0/`. El navegador pide usuario y clave: el usuario da igual y la clave es `OWNER_TOKEN`. Al aceptarla se abre una sesión (con un id de sesión nuevo) y desde ahí se navega por las páginas privadas sin volver a escribirla.
- **Otros clientes (`curl`, scripts):** `Authorization: Bearer <token>`, o `curl -u x:<token> ...`. Cada petición con las credenciales correctas vale por sí sola.

La sesión del propietario caduca a la hora sin actividad y, en cualquier caso, a las 12 horas. Cuenta como actividad cualquier página que abra el propietario, pública o privada (antes solo contaban las privadas, y quien se quedaba leyendo páginas públicas volvía a ser visitante sin aviso). Está ligada al token: **cambiar `OWNER_TOKEN` cierra todas las sesiones abiertas**; quitarlo también. No hay una página de «salir»: cerrar el navegador termina la sesión.

**La hora depende también de quién limpia las sesiones.** La sesión vive en un archivo de PHP, y quien lo borra la cierra antes de tiempo. La app le pide a PHP `session.gc_maxlifetime = 3600` al abrirla, y eso basta donde PHP limpia por su cuenta (la configuración que trae PHP por omisión). En Debian y Ubuntu, que es lo que arma [`vps-setup/`](../../vps-setup/README.md), PHP no limpia (`session.gc_probability = 0`): un cron (`/etc/cron.d/php`) borra los archivos de sesión que llevan más de `session.gc_maxlifetime` **del `php.ini`** sin tocarse, 1440 segundos (24 minutos) si nadie lo cambió, y no mira lo que la app pida en ejecución. Para que valga la hora hay que subirlo ahí (`session.gc_maxlifetime = 3600` en `/etc/php/8.3/fpm/php.ini`) y recargar PHP-FPM. Si no se sube, la sesión se pierde a los 24 minutos sin actividad: falla cerrado, el propietario vuelve a ser visitante hasta que escriba la clave otra vez.

## El revisor de exclusiones

Quien verifica, rechaza o revoca las solicitudes de exclusión (`ExclusionRepository`) puede ser alguien que no sea el propietario. Se identifica con un segundo secreto, **`REVISOR_TOKEN`**, igual que el propietario (Basic o Bearer; una sesión propia que caduca igual y se cierra al cambiar el token). Decidido el 2026-12-18: **un solo secreto compartido**, y el revisor ve **solo lo que ve un visitante**.

- **No es el propietario.** `AccessPolicy::esPropietario()` es falso para quien llega con `REVISOR_TOKEN`: no entra a nada que sea solo del propietario (`/0/`, colecciones privadas, la ficha sin disfraz, los pedidos de retiro...), y `Privacidad::paraSolicitud()` le da la vista pública. Para saber si alguien puede actuar como revisor, `AccessPolicy::esRevisor()`: el propietario también lo es (puede actuar como revisor), y el que trae `REVISOR_TOKEN`.
- **Falla cerrado**, con las reglas del propietario: sin `REVISOR_TOKEN`, o con uno de menos de 20 caracteres, no hay revisor y solo puede revisar el propietario. Un `REVISOR_TOKEN` **igual** a `OWNER_TOKEN` es un error del `.env`: cuenta como no puesto, para que el secreto del propietario no se vuelva de un revisor.
- **Su sesión es suya**: otra clave de sesión y otra marca (derivada del `REVISOR_TOKEN` y de la palabra «revisor»), así que ninguna sesión de un rol vale como la del otro.
- **El historial no distingue entre revisores**: con un secreto compartido, el `actor` de los eventos es «revisor» para todos. Si hiciera falta saber cuál de dos personas actuó, habría que pasar a un secreto por revisor (más trabajo: alta, baja y rotación).
- **El panel está en `/x/`** (`ExclusionController`), fuera de `/0/` a propósito: quien entra con `REVISOR_TOKEN` no debe pisar el área de la cuenta. Lo abren el revisor y el propietario; sin ninguno de los dos secretos configurados da 404, y con alguno configurado, 401 sin credencial. Muestra la cola de solicitudes pendientes y las exclusiones en vigor (hasta 200), con el historial de cada una, y deja bloquear mientras se resuelve, verificar (los dos con la prueba, hasta 1000 caracteres), rechazar (con una razón de la lista cerrada) y revocar. No muestra nombres ni la prueba ya guardada, solo el id de la persona con un enlace a su página pública y el correo de quien pide; al rechazar, el aviso recuerda a quién responder y que puede reclamar ante la Agencia en 30 días hábiles; los POST llevan token CSRF y el registro solo anota la acción y el actor. `robots.txt` lo excluye.
- **El formulario público está en `/q/{id}/`** (`ExclusionSolicitudController`), abierto a cualquiera, como `/r/` y `/s/`. Pide dos listas cerradas (quién pide y el motivo), una casilla para pedir el bloqueo temporal y un correo para responder: ni nombre, ni texto libre, ni la prueba, que nunca entra por aquí (decidido el 24 de diciembre de 2026). El correo va en su propia tabla (`exclusion_contacto`, migración `019_exclusion_contacto.sql`), lo ven solo el revisor y el propietario en `/x/`, no pasa al historial ni al registro, y `php bin/solicitudes.php --depurar` lo borra 12 meses después de verificar o rechazar la solicitud. **Lo que no se guarda no se responde:** si la persona no existe o ya tiene una solicitud abierta, el correo se descarta, y decírselo a quien envía delataría lo que la exclusión protege; por eso la confirmación no promete un correo. **Responde igual para cualquier id** con forma de persona (10 dígitos, sin cero a la izquierda): el formulario es un 200 aunque la persona no exista, y al enviarlo la confirmación es la misma si la persona existe, si no existe, si ya tiene una solicitud pendiente o en vigor (no se agrega otra: lo decide un índice único de la base, migración `018_exclusion_una_abierta.sql`, y no una lectura previa, así que dos envíos a la vez tampoco la duplican), o si quien envía es un bot (campo trampa). Si no, la página diría qué personas existen y cuáles están excluidas, que es lo que la exclusión protege. Solo difieren las respuestas que no dependen de la persona: formulario inválido (422), token CSRF malo (403) y demasiadas solicitudes (429). Cuando la cola llega a su tope, el registro lo dice en una línea («Formulario de exclusión cerrado»), sin datos de nadie: quien pide solo ve un 429. Los topes: `EXCLUSION_MAX_POR_HORA` (3 por visitante y hora; `0` cierra el formulario) y `EXCLUSION_MAX_PENDIENTES` (200 solicitudes por revisar en total, no por persona, para que el tope tampoco delate nada). El registro solo anota que llegó una solicitud, no de quién ni sobre quién. Enviarla no oculta nada: la persona se oculta cuando el revisor la verifica. Se enlaza desde el pie de toda página de persona.

### Credenciales rechazadas

Cuando una petición trae una credencial (del propietario o del revisor) y no coincide, el registro deja una línea «Credencial rechazada en una página privada», sin la credencial y sin quién la mandó. La primera petición de un navegador, que aún no trae ninguna, no cuenta. Es para enterarse de que alguien está probando: **no limita los intentos** (con un token de al menos 20 caracteres adivinar no es práctico, y limitarlos antes de comprobar la credencial dejaría fuera también al propietario).

## Cuándo se abre una sesión

El sitio solo pone su cookie de sesión (`PHPSESSID`) a quien la necesita. **Quien solo lee páginas no recibe ninguna cookie, y el servidor no guarda nada de esa visita**:

| Quién | ¿Cookie? |
|---|---|
| Un visitante que lee páginas (personas, árboles, búsqueda, apellidos, un 404) | No |
| Una página con formulario (`/r/{id}/`, el carrito y el pago del POS, las pantallas del propietario) | Sí: guarda el token CSRF que valida el envío |
| El propietario que entra con la clave | Sí: es la sesión de la que habla la sección anterior |
| Quien vuelve con la cookie que ya tenía | Se retoma la sesión que tenía |

Antes se abría una sesión en **cada** petición. Un buscador no devuelve la cookie, así que cada una de sus visitas dejaba un archivo en el servidor, y todo visitante recibía una cookie (relevante para la pregunta 29 de [`PREGUNTAS-PARA-ABOGADO.md`](../../PREGUNTAS-PARA-ABOGADO.md)). Lo que no cambió: **ninguna página se puede guardar en una caché**. PHP mandaba `Cache-Control: no-store` solo porque abría la sesión, y ahora lo manda siempre la aplicación (`HttpSecurityHeaders`); es a propósito, para que un retiro se vea en la petición siguiente y no cuando venza una caché. Cachear páginas públicas sería otra decisión, con ese costo.

Un límite: quien envía a mano una cookie `PHPSESSID` con cualquier valor sí abre una sesión (PHP crea una nueva en vez de aceptar un id que no conoce). Es un envío deliberado, no el de un lector.

## Despliegue

La guía paso a paso, con las comprobaciones, está en [`DESPLIEGUE.md`](./DESPLIEGUE.md). Lo que importa para el acceso:

- **HTTPS, obligatorio en producción.** El token viaja en la cabecera `Authorization`. Sin HTTPS lo ve cualquiera en la red.
- **Nginx:** pasa la cabecera a PHP-FPM por defecto; no hace falta nada (probado con nginx 1.24 y PHP-FPM 8.3: clave correcta 200, equivocada 401). Ver [`deploy/nginx.conf.example`](../deploy/nginx.conf.example).
- **Apache:** `public/.htaccess` incluye la regla que entrega la cabecera a PHP (CGI/FPM la descartan). **No se probó en un Apache real**: comprobarlo con `curl -u x:<token> https://tudominio/0/` (debe dar 200).
- **Cachés compartidas (CDN, proxy inverso):** las respuestas del propietario, que dependen de quién pregunta, llevan `Cache-Control: private, no-store` y `Vary: Authorization`. La caché no debe quitarlas ni guardar esas respuestas. Lo que se le niega a un visitante es, en cambio, un 404 **sin cabeceras propias**, igual al de una página que no existe: una cabecera que solo tuviera el 404 de lo privado delataría qué ids existen. Si la caché añade o cambia cabeceras, tiene que hacerlo igual en los dos.
- **Fuerza bruta:** un token de 32 bytes aleatorios no es adivinable. El único freno es el limitador global (100 peticiones por minuto y por IP, `RateLimiter`; al pasarse responde 429 con `Retry-After`).

## Pedidos de retiro

Cada página de una persona, un suceso, un registro, una colección, un apellido o
una organización, con sus acciones, lleva al pie «Pedir el retiro de esta
página», que lleva a `/r/{id}/` (al propietario no se le ofrece: el formulario es para un
visitante y responde 404 sobre lo que un visitante no ve, y el propietario sí ve esas páginas; ella
decide desde la cola de `/0/3/`). Ahí **cualquiera, con cuenta o sin ella**,
elige un motivo (habla de mí, de un familiar fallecido, infringe los términos de
uso u otro), cuenta qué hay que retirar y deja un correo para la respuesta. Es lo
que prometen las secciones 5 y 6 del borrador de
[`TERMINOS-DE-USO.md`](../../TERMINOS-DE-USO.md).

- **Recibir un pedido no oculta nada.** Si bastara con pedirlo, cualquiera podría
  bajar cualquier página. El pedido espera en `/0/3/`, donde el propietario
  decide con una nota: **ocultar mientras revisa**, **retirar** o **rechazar**.
  En la cola el correo de quien pidió sale enmascarado (`a***@example.com`: su primera
  letra y el dominio) y el completo queda a un clic, en un `<details>` plegado:
  así no está entero a la vista en una captura ni a espaldas de quien mira la pantalla.
  Las dos primeras dejan la página en 410 para quien no es el propietario, con
  todas sus acciones (el chequeo está en el router, antes del controlador:
  `src/Support/Dominio/Retiros.php`), y la sacan del sitemap y de la búsqueda (`/b/`) de los
  visitantes. La cola dice cuántos días lleva esperando cada pedido pendiente. Rechazar la vuelve a mostrar,
  salvo que otro pedido la mantenga oculta.
- **Sólo se pide sobre lo que un visitante ve.** Un suceso o un registro que
  delataría a una persona viva, o una colección privada, ya son un 404 para él:
  `/r/{id}/` también responde 404, y un pedido sobre una página que después
  quede oculta por privacidad no convierte su 404 en un 410 que confirme que
  existe (`RetiroRepository::existe()` usa la misma `Privacidad` que el resto).
- **El registro.** `pedidos_retiro` guarda cada pedido (página, motivo, detalle,
  correo, estado) y `pedido_retiro_eventos` todo lo que pasó con él, numerado y
  con fecha y nota: recibido, oculto, retirado, rechazado. Esas filas sólo se
  agregan, nunca se cambian. El log de la aplicación anota el número de pedido y
  la página, nunca quién lo pidió ni qué escribió.
- **Se deja de nombrar en las demás páginas.** Una persona oculta o retirada pasa a ser, para el visitante, una «Persona privada» en todas las páginas que la nombran (la familia de sus parientes, los árboles, los listados y el GEDCOM): `Privacidad` la trata como a una persona oculta por privacidad (`sqlRetirada()`). Los sucesos en los que participa dejan de verse, y con ellos los registros que los documentan, como pasa con una persona viva. Un suceso o un registro retirado sale también de las listas que lo nombran (`sucesos()` y `registros()`). El propietario lo ve todo.
- **Contra el abuso.** El formulario no pide cuenta, así que tiene frenos que no
  guardan quién es el visitante: un tope de pedidos por visitante y por hora
  (`RETIRO_MAX_POR_HORA`, 3; se cuenta con una huella de la IP en el limitador, no
  en la base), un tope de pedidos pendientes por página (`RETIRO_MAX_PENDIENTES`, 10;
  responde 429 con `Retry-After`) y un campo trampa (`sitio_web`, invisible) que
  descarta al bot dándole la misma respuesta que a una persona.
- **El filtro marca el texto, nunca lo bloquea.** Al recibir un pedido, el texto
  pasa por `defamatory-content-review` (`src/Support/Dominio/FiltroPedidos.php`, que carga la
  librería de la carpeta hermana o de `FILTRO_DIFAMACION_DIR`, sin Composer) y lo que
  encuentra («insulto», «acusación de delito», «dato personal (RUT)»…) queda en
  `pedidos_retiro.marcas` y se muestra en `/0/3/` como «El filtro encontró». Es un
  aviso para quien revisa: quien se queja de una acusación suele repetirla, así que
  bloquearlo perdería reclamos reales. Sin la librería, el pedido se guarda sin marcas.
- **Responder.** El sitio no le escribe a quien pidió. Las respuestas tipo, en 16
  idiomas y como borrador sin revisión nativa, están en
  [`respuestas-tipo/`](./respuestas-tipo/README.md).
- **Avisar y vigilar el plazo.** `bin/pedidos-retiro.php` está hecho para cron,
  que manda por correo lo que un trabajo imprime: lista los pedidos que esperan
  (número, página, motivo y cuánto llevan, **nunca quién lo pidió ni qué
  escribió**, porque el correo de cron viaja sin cifrar) y no imprime nada si no
  hay ninguno. Marca como `VENCIDO` el que pasó del plazo (`RETIRO_PLAZO_HORAS`,
  24 por omisión) y sale con código 1. **Ocultar solo lo hace con `--ocultar`**,
  y entonces deja la página como si el propietario hubiera elegido «ocultar
  mientras revisa», con una nota en el registro que dice que fue automático y
  por qué. Nunca toca un pedido que el propietario ya decidió. **El propietario
  decidió activarlo (26 de octubre de 2026)**: la línea de cron de
  [`DESPLIEGUE.md`](./DESPLIEGUE.md) lo trae puesto, con `--solo-ocultados` para
  que el correo salga solo en la corrida que ocultó algo y no cada media hora.
  Tiene el costo que ya dice el primer punto: quien pide el retiro puede bajar
  una página si el propietario no contesta a tiempo.
- **Los ocultos que nadie decide.** Un pedido deja de salir en el listado de lo que espera en cuanto se oculta, y mientras nadie lo decida su página sigue en 410 y el correo y el texto de quien pidió siguen guardados (`--depurar` solo borra los ya `retirados` o `rechazados`). Por eso el recordatorio diario de `bin/pedidos-retiro.php` también los lista, con los días que llevan ocultos y un aviso cuando pasaron los `RETIRO_CONSERVAR_MESES` meses. Los lista y no los decide: retirar o rechazar es del propietario. El trabajo de cada media hora (`--solo-ocultados`) no los repite.
- **Depuración (opcional).** Un pedido guarda el correo de quien lo envió y lo que
  escribió, sin límite de tiempo. `php bin/pedidos-retiro.php --depurar` borra
  `contacto`, `detalle` y las marcas del filtro de los pedidos **retirados o
  rechazados** cuyo último evento tiene más de 12 meses (`--meses=N` o
  `RETIRO_CONSERVAR_MESES`), y anota `depurado_en`; la cola `/0/3/` pasa a decir
  «Datos personales borrados el …». Se conservan el número, la página, el motivo, el
  estado y el historial. Un pedido pendiente u oculto sigue en revisión y no se toca.
  Solo corre con la opción, e imprime un conteo, nunca lo que borró. El plazo de 12
  meses lo decidió la persona a cargo: la ley no fija un número (`CUMPLIMIENTO-LEY-21719.md`, §7).
- **Lo que falta.** No escribe a quien lo pidió (el propietario responde por
  correo, por su cuenta). Retirar una página
  no borra los datos: para borrar a una persona está `bin/persona.php suprimir` (ver
  «Acceso y supresión de una persona»); lo demás se corrige o se borra a mano. Un apellido, una
  organización o una colección retirados sí salen de la búsqueda y del sitemap, pero
  siguen nombrados donde los enlaza una persona.

## Acceso y supresión de una persona

Cuando alguien pide **ver qué se tiene de él o de ella**, o que se **borre**, el propietario lo atiende
desde la línea de comandos con `bin/persona.php`. La web **no cambia ni borra nada**: lo único que hace el panel del
propietario (`/0/4/`) es crear la entrega con clave de una solicitud y **simular** una corrección (dice qué haría y no
cambia nada). Rectificar y suprimir de verdad son solo del comando, y solo los usa quien administra el servidor.

```
php bin/persona.php acceso 6128473105                             # todo lo que hay de ella, en JSON
php bin/persona.php resumen 6128473105                            # un borrador de lo que decirle: cuentas, nunca fechas ni nombres
php bin/persona.php suprimir 6128473105 --pedido=12               # muestra qué se quitaría y no cambia nada
php bin/persona.php suprimir 6128473105 --pedido=12 --confirmar   # lo hace
php bin/persona.php rectificar 6128473105 personas.apellidos='Quintana Soto'    # muestra qué cambiaría y no cambia nada
php bin/persona.php rectificar 6128473105 personas.apellidos='Quintana Soto' --confirmar   # lo hace y lo anota
php bin/persona.php rectificacion 6128473105 personas.apellidos   # solo anota que se corrigió a mano ese campo (sin valores)
php bin/persona.php entrega 6128473105                            # un enlace y una clave para que ella lea todo, lo oculto incluido
```

- **`acceso`** imprime la ficha, sus sucesos con la descripción, los registros que los documentan, sus
  colecciones y organizaciones, los ids que redirigen a ella, los pedidos de retiro que hay sobre ella (el
  número, el motivo y el estado: **no** quién los pidió ni lo que escribió, que son datos de quien pidió) y las
  correcciones anotadas (qué campo y cuándo, nunca los valores). Los
  parientes aparecen solo como cantidades: sus nombres son sus datos. Es lo que mira quien administra, **no lo que se le manda** a quien lo pide: el JSON
  trae también lo que el sitio oculta y no viaja por correo en claro. A la persona se le manda un resumen legible
  (ver [`SOLICITUDES.md`](SOLICITUDES.md), «Qué responder»); **`resumen`** imprime el borrador, hecho de modo que no pueda
  incluir una fecha, un lugar, una descripción ni un nombre.
- **Las solicitudes llegan por `/s/{id}/`**, un formulario abierto a cualquiera, sin cuenta, que enlaza el pie de la
  página de cada persona (y solo de las personas: un apellido o un suceso no tienen datos que pedir). Pide qué
  se quiere (ver, corregir o borrar), el texto y un correo. **No entrega, cambia ni borra nada por sí solo**: la
  solicitud espera a quien administra. Tiene el mismo campo trampa, el mismo token CSRF y topes parecidos a los del
  retiro (3 por visitante y por hora, 5 esperando por persona). Se atienden con `php bin/solicitudes.php`
  (`--ver=N`, `--atender=N`, `--rechazar=N`, `--depurar`), que no dice por cron quién pidió ni qué escribió, o en el panel
  del propietario, **`/0/4/`** (`Solicitudes de datos` en el menú de la cuenta), con el correo enmascarado y el completo a un clic. En cada solicitud pendiente tiene dos acciones más: **crear una entrega con clave** para la persona de esa solicitud (el enlace y la clave se muestran una sola vez) y **simular una corrección** (dice qué haría `rectificar` y no cambia nada: hacerla sigue siendo `php bin/persona.php rectificar … --confirmar`);
  ver [`DESPLIEGUE.md`](DESPLIEGUE.md), sección 8, y [`SOLICITUDES.md`](SOLICITUDES.md).
- **`rectificar`** corrige un campo de la ficha (nombres, apellidos, sexo, y la fecha o la descripción de un suceso que es solo de
  ella), dice si el cambio la oculta o la muestra a un visitante y lo anota. Sin `--confirmar` lo prueba en una
  transacción y la deshace. Ver [`SOLICITUDES.md`](SOLICITUDES.md), «Rectificar».
- **`rectificacion`** no cambia la ficha: solo anota en `rectificaciones_persona` qué campo se corrigió **a mano**, para
  poder probarlo. Esa fila se conserva si la persona se suprime.
- **`entrega`** crea un enlace (`/e/{token}/`) y una clave para que la persona lea, con una página, todo lo que el sitio guarda
  de ella, **lo que se oculta incluido**: la única forma de dárselo sin mandar el JSON por correo en claro. Solo después de
  comprobar quién pide. Vigencia corta, 3 aperturas, 5 claves malas; ver [`SOLICITUDES.md`](SOLICITUDES.md), «Entrega con
  clave». `entrega <id> --revocar` termina las vigentes.
- **`suprimir`** quita a la persona y deja el resto del árbol en pie, en una transacción:
  - se borran sus sucesos en los que **es la única participante**, con sus enlaces a registros;
  - los sucesos que comparte con otras personas **se conservan** (también son datos de las otras) y a ella se la
    quita de la lista; revisa su descripción;
  - se borran sus vínculos, su lugar en colecciones y organizaciones, los ids que redirigían a ella y sus entregas con clave;
  - sus hijos **conservan su fila** y pierden el enlace a ella como padre o madre;
  - se borra su fila.
- **Lo que no puede hacer** es leer texto libre: una descripción, el título de un registro o una nota de una
  colección puede nombrarla sin estar ligada a ella. Antes y después de suprimir, el script lista esos textos
  (tabla, columna y ids) **para que alguien los lea y los corrija a mano**; no los toca. La búsqueda es una red
  con agujeros (un apodo, «Quintana Soto, Rosa», una falta de ortografía): acota lo que hay que leer, no lo
  reemplaza.
- **`--pedido=N`** es el pedido de retiro que originó la supresión (tiene que ser sobre esa persona). Queda
  anotado y el pedido pasa a «retirado» con una nota con la fecha.
- **Queda un registro** en `supresiones_persona`: el id que desapareció, cuándo, el pedido y cuántas filas se
  quitaron de cada tipo. **Nunca el nombre.**
- **Es definitivo**: sin una copia de seguridad no se deshace. Y una copia vieja trae a la persona de vuelta: después de
  restaurar una, `php bin/persona.php reaplicar` lista a quien volvió y `reaplicar --confirmar` la quita otra vez,
  a partir de ese registro.
- Los datos se corrigen (**rectificación**) con `bin/persona.php rectificar` (un campo de la lista, con simulación antes y
  la corrección anotada sin sus valores); lo que el comando no cubre, a mano en la base. El recorrido completo de una
  solicitud (comprobar quién pide, rectificar, qué responder) está en [`SOLICITUDES.md`](SOLICITUDES.md).

## Lo que esto NO cubre

Esto hace privados los **objetos** que ya se presentaban como privados, oculta a las personas que podrían estar vivas, a las que murieron hace menos de 50 años, a las que no tienen fechas y a las que no están en ninguna colección pública. No es una garantía de privacidad de los datos de todas las personas. Antes de afirmar en público algo sobre cuidado de datos, hay que tener presente:

- **El catálogo de personas es compartido.** Una persona puede estar en varias colecciones, de varios usuarios. Basta que una sea pública para que cualquiera la vea, y esa persona se ve en todas las páginas aunque también esté en un borrador privado. Quien guarda una persona en su colección privada no puede impedir que otra colección pública la incluya. Una persona que no está en ninguna colección también se ve.
- **La protección de personas vivas es una deducción, no una certeza.** Cubre a quien tiene fecha de nacimiento reciente y ninguna defunción, o la marca `viva`. No cubre a quien nació hace más de 110 años y vive, ni a quien tiene una fecha antigua por error. Tampoco cubre texto libre: si alguien escribe el nombre de una persona viva en la descripción de un suceso que no la tiene como participante, o en el título de un registro sin sucesos, se verá cuando el propietario publique ese texto sin notarlo.
- **La persona oculta se reconoce por su ausencia.** Su página existe y dice «Persona viva» o «Persona privada», y sus padres ya muestran que tienen un descendiente oculto. Eso revela la forma del árbol, no a quién pertenece.
- **El coste de decidir quién vive crece con el catálogo, salvo en la búsqueda de personas.** Decidirlo son varias consultas por persona. La búsqueda (`/b/10/…`) lo decide solo para las filas que alcanza (lee las personas en el orden del índice `personas_orden_idx` hasta juntar la página), así que su coste ya no depende del tamaño del catálogo: con 80.000 personas, 11 ms en SQLite y 16 ms en PostgreSQL, donde antes eran 5,4 s y 5,7 s. Las listas de un lugar y la búsqueda de sucesos (en PostgreSQL, según el tamaño de las tablas) siguen calculándolo para todas las filas. Con millones de personas convendrá guardar el resultado en una columna calculada; hoy no hace falta.
- **Un solo propietario y un solo secreto.** No hay cuentas por persona ni roles. Quien tenga el token lo ve todo, incluidas las colecciones y los pedidos de otros usuarios de la base de datos. Las páginas de cuenta actúan siempre sobre la cuenta fija (`DEFAULT_USER_ID`).
- **Un pedido del POS lo ven el propietario y la sesión que lo hizo.** Al confirmar la compra (`/p/3/`), el código de la orden queda en esa sesión; si se pierde la sesión (otro navegador, cookies borradas), quien compró ya no la puede abrir: el enlace solo no basta, a propósito. Como no hay cuentas, la orden queda a nombre de la cuenta fija (`DEFAULT_USER_ID`), así que en `/0/2/` el propietario ve todas las órdenes.

## Pruebas

- `tests/App/Support/PrivacidadSinAtajosTest.php`: cuenta, archivo por archivo, las veces que el código lee `personas`, `sucesos` o `registros` directamente, y falla si cambia. Una consulta nueva que salte `Privacidad` no pasa sin quedar escrita ahí, con el motivo.
- `tests/App/Repositories/RetiroRendimientoTest.php`: que preguntar si una persona está retirada use su índice (se comprobó que falla sin él), que una página de la búsqueda no lea el catálogo ni los pedidos, y que la vista completa del visitante siga rápida con 3000 personas y 400 pedidos.
- `tests/App/Repositories/SupresionRepositoryTest.php` y `tests/App/Integration/PersonaCliTest.php`: `bin/persona.php` en SQLite y PostgreSQL. Que el acceso no traiga datos de parientes ni de quien pidió, que suprimir quite a la persona y conserve lo que no es suyo (sucesos compartidos, hijos), que un pedido de otra persona se rechace antes de borrar nada, que el registro no lleve el nombre, y que `reaplicar` quite de nuevo a quien volvió con una copia vieja.
- `tests/App/Integration/RetiroTest.php` también cubre los frenos (tope por visitante y por página, el campo trampa) y las marcas del filtro.

- `tests/App/Support/AccessPolicyTest.php`: lectura de credenciales (Basic y Bearer), comparación del token, caducidad de la sesión y las dos formas de negar.
- `tests/App/Repositories/PrivacidadSinFechasTest.php`: quién se oculta por no tener fechas, qué lo prueba antiguo (el borde de los 110 años, varias generaciones, un bucle en los datos) y que ninguna consulta le dé a un visitante un día o un mes.
- `tests/App/Repositories/RevisionRepositoryTest.php` y `tests/App/Integration/RevisionPanelTest.php`: que ningún texto sin revisar llegue a un visitante, tampoco buscando; que uno que cambia vuelva a esperar; y quién puede decidir.
- `tests/App/Support/GedcomExporterTest.php`: fecha completa, solo el año y lugar.
- `tests/App/Support/PrivacidadTest.php`: el umbral, que el SQL del propietario sea el de siempre y que un alias inválido se rechace antes de llegar al SQL.
- `tests/App/Repositories/Privacidad*Test.php` (en SQLite y PostgreSQL, con fecha fija): quién se oculta y quién no, el borde exacto de los 110 años y el de los 50 desde la defunción, la marca `viva`, el rol de cada participante (firmar una defunción no es morir), el año que deja un suceso oculto y qué ve un visitante en cada repositorio.
- `tests/App/Integration/ResponseHeaders*Test.php`: contra el servidor integrado de PHP, porque las pruebas de páginas (`PagesTest` y sus hermanas) no ven cabeceras (en la CLI `header()` no hace nada): que lo oculto responda con el mismo estado, cuerpo y cabeceras que lo que no existe, que las páginas del propietario salgan `private, no-store` y que el área de cuenta pida credenciales.
- `tests/App/Integration/PersonasVivasGuardarTest.php` y `PersonasVivasPaginasTest.php` también cubren la página de la marca de vida: cerrada a visitantes, formulario y enlace solo para el propietario, y guardar con token CSRF y valores válidos (cada prueba que guarda deja la base como estaba).
- `tests/App/Repositories/BusquedaDePersonasTest.php` (en SQLite y PostgreSQL): que la búsqueda de personas devuelva exactamente las visibles, en su orden y con el nombre real, para cualquier texto, límite y desplazamiento; que dé las mismas filas que la consulta de antes (la que pasaba por `personas()` para todo el catálogo); y, en SQLite, que una página no lea el catálogo entero (se comprobó que falla con la consulta de antes).
- `tests/App/Integration/RetiroTest.php`: el enlace al pie, el formulario (sólo sobre lo que un visitante ve), sus validaciones y su token CSRF; que recibir un pedido no oculte nada; que ocultar, retirar y rechazar cambien lo que ve un visitante (410 en la página y en sus acciones, fuera del sitemap) pero no el propietario, y que cada paso quede en el historial. `tests/App/Repositories/RetiroRepositoryTest.php` hace lo mismo con el repositorio, en SQLite y PostgreSQL.
- `tests/navegador/` (Node, Playwright y axe-core; **no lo corre `phpunit`**, lo corre el job `url-routing / navegador (accesibilidad)` de la CI): levanta el servidor de PHP de verdad sobre una base SQLite con tres pedidos de ejemplo, dos solicitudes de datos y una entrega con clave (`preparar.php`) y audita en Chromium el formulario de `/r/{id}/` (también con sus errores), el de `/s/{id}/` (también con sus errores), la entrega con clave `/e/{token}/` (pedir la clave, una clave mala y la buena), la cola de `/0/3/` y el panel de solicitudes `/0/4/` del propietario (con sus acciones abiertas, la entrega creada, la simulación de una corrección y una simulación con error), y también **las páginas de error**: un 404 de genealogía y otro del POS (cada sitio tiene su vista, `views/{sitio}/error.php`), un 401 (la cuenta sin la clave) y un 403 (un formulario sin su token), **y el formulario de `/r/{id}/` y un 404 en inglés** (`eng.` es otro nombre de host del mismo servidor; se comprueba además `<html lang="en">`), **una persona y un lugar con migas, en español y bajo `eng.`** (el cuerpo declara `es` y el encabezado `en`) **y un producto del POS**, con las reglas WCAG 2.0 a 2.2 AA y las buenas prácticas de axe: cualquier violación, o un punto que axe no pueda decidir, falla. Además comprueba que cada control tenga su etiqueta y que el campo trampa (`sitio_web`) quede fuera de la pantalla, sin foco de teclado y oculto a los lectores de pantalla. Se corre con `cd tests/navegador && npm ci && npx playwright install chromium && npm test` (en la nube de las sesiones usa el Chromium que ya hay: `CHROMIUM` o `/opt/pw-browsers/chromium`). Para auditar la página se salta la CSP (`script-src 'self'` no deja inyectar axe, que es un script en línea): lo que mira es el HTML y la hoja de estilos, no la CSP. Lo que **no** prueba: un lector de pantalla real, otros navegadores ni el contraste donde axe no puede calcularlo.
- `tests/App/Integration/SolicitudTest.php`, `SolicitudesCliTest.php`, `SolicitudesPanelTest.php`, `EntregaTest.php` y `tests/App/Repositories/SolicitudRepositoryTest.php`, `EntregaRepositoryTest.php`: el formulario de `/s/{id}/` (que recibir una solicitud no entregue ni cambie nada, sus topes y el campo trampa), `bin/solicitudes.php` como lo corre cron (silencio, `--solo-nuevas` una vez por solicitud, `--depurar`), el panel `/0/4/` (cerrar, crear la entrega con clave, simular una corrección; nada de esto sin propietario ni sin token CSRF, y el log sin el enlace, la clave ni el correo) y la entrega `/e/{token}/` (7 días, 3 aperturas, 5 claves malas, y una entrega vencida o revocada responde igual que un enlace inventado).
- `tests/App/Support/Copias*Test.php` y `tests/App/Integration/CopiasCliTest.php`: `bin/copias.php` con SQLite, `pg_dump`/`createdb`/`pg_restore` y age reales (copia comprobada, cifrada, rotación por la fecha del nombre, `--vigilar` y `--verificar`).
- `tests/App/Integration/PedidosRetiroCliTest.php` (también `--solo-nuevos`: silencio si no llegó nada, cada pedido se anuncia una vez y sin datos personales, no oculta ni lista, y va solo): `bin/pedidos-retiro.php` como lo corre cron (un proceso de verdad y una base SQLite): que no diga nada si no hay pedidos, que no imprima quién pidió ni qué escribió, el código de salida, que `--ocultar` oculte solo lo vencido, el plazo por opción y por entorno, `--depurar` (solo lo resuelto y viejo, nada sin la opción) y los errores de uso. `tests/App/Repositories/RetiroRepositoryTest.php` prueba `pendientes()` y `ocultarVencidos()` (el borde exacto del plazo, el registro y que no pise una decisión).
- `tests/App/Repositories/PrivadasRepositoriesTest.php` (en SQLite y PostgreSQL): quién es privado (una colección pública basta para no serlo; quien no está en ninguna lo es), qué se oculta de él en cada repositorio y que el propietario lo vea todo.
- `tests/App/Integration/AccesoDelPropietarioTest.php` y `PersonasVivasPropietarioTest.php`: cada URL privada, sin token configurado, con token y sin credenciales, con credenciales equivocadas, como propietario y por sesión; que una colección oculta sea idéntica a una inexistente; que rotar o quitar el token cierre las sesiones; y un recorrido exhaustivo de todas las páginas de la demostración como visitante, que no puede mostrar nada de Carlos, de Lucía ni de Manuel, que está solo en una colección privada (se comprobó que falla si se apaga el enmascarado).

## Texto que escriban los usuarios

Hoy la aplicación no tiene formularios de genealogía: los datos entran por
semillas e importaciones. El día que se pueda escribir (descripciones, notas,
nombres de colecciones, importaciones GEDCOM), **todo texto libre tiene que
pasar por `defamatory-content-review` antes de publicarse**, y lo que quede en
`review` no se muestra hasta que alguien lo apruebe. El porqué, y el resto de
lo que falta, está en [`../../PRIVACIDAD-Y-HONRA.md`](../../PRIVACIDAD-Y-HONRA.md).
