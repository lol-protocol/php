# personas-especiales

Registro de **exclusiones**: personas que no deben ser conectadas en un árbol ni
mostradas en una plataforma de genealogía, porque así lo pide la propia persona
o quien tiene derecho a pedirlo.

## Qué es y qué no es

- **Es** una lista de solicitudes de exclusión, cada una con quién la pide, con
  qué prueba, en qué estado y cuándo cambió.
- **No es** una lista de personas por religión, origen étnico, pertenencia a una
  organización ni por el cargo o la fama de su familia. La plataforma no
  clasifica a nadie: quien tiene derecho a pedir la exclusión es quien la pide.
- **No es pública.** Ninguna respuesta de la plataforma debe revelar que existe
  un registro, ni quién está en él.

La decisión de no guardar categorías está en
[`PRIVACIDAD-Y-HONRA.md`](../PRIVACIDAD-Y-HONRA.md) y en el plan que se acordó
para este módulo.

## Estado: el modelo, su registro, la política de visibilidad y la auditoría

**La política ya restringe** (en este módulo): una persona con una exclusión activa no se
conecta, no se muestra en listas y no sale en una exportación. La coincidencia por apellido
existe pero solo marca para revisión. Cada paso de una solicitud deja un evento de auditoría. La
ocultación ya está integrada en `url-routing/` (migración `016_exclusion.sql` y `Privacidad::sqlExcluida()`), y
su historial tiene tabla (`017_exclusion_evento.sql`); el sitio ya tiene el repositorio que escribe la auditoría, el rol de revisor y el panel de revisión en `/x/` (#1039, #1062 y #1073); y el formulario público en `/q/{id}/` (#1079) (ver [`docs/INTEGRACION.md`](docs/INTEGRACION.md)).

| Pieza | Qué hace |
|---|---|
| `src/Exclusion.php` | La solicitud, inmutable. Transiciones: `solicitar` → `verificar` (activa) o `rechazar`; `activa` → `revocar`. Cada estado lleva lo que le corresponde: `pendiente`, nada; `activa` y `revocada`, la **prueba** con la que se verificó a quien pide; `rechazada`, la **razón** del rechazo, de una lista cerrada (y no una prueba). La persona es un entero positivo (`BIGINT`), como `personas.id` de `url-routing/`. Entradas inválidas lanzan `InvalidArgumentException`; transiciones no permitidas, `DomainException`. |
| `src/Reglas.php`, `src/ExclusionLecturas.php`, `src/ExclusionCopia.php`, `src/ExclusionTransiciones.php` | Las partes de `Exclusion`: lo que exige de lo que entra (ids, textos, listas cerradas, coherencia por estado), lo que deja leer, y cómo pasa a la siguiente versión (estado de origen, tiempo que no retrocede, copia). |
| `src/Estado.php` | `pendiente`, `activa`, `rechazada`, `revocada`. |
| `src/Solicitante.php` | `persona`, `familiar_fallecido`, `apoderado`. |
| `src/RazonRechazo.php` | `sin_prueba_suficiente`, `no_corresponde`, `duplicada`, `otra`. Lista cerrada, **sin texto libre**, por lo mismo que `Motivo`. |
| `src/Motivo.php` | `privacidad_personal`, `seguridad`, `asociacion_con_familiar`, `otro`. Lista cerrada, **sin texto libre**: lo elige quien pide, y ninguno nombra una religión, un origen ni una organización. |
| `src/Visibilidad.php` | La política: `esVisible`, `puedeConectar`, `puedeExportar` y `filtrar` (quita excluidas de una lista, sin cambiar el orden). Solo dice sí o no, sin decir por qué. |
| `src/Coincidencias.php` | Compara apellidos normalizados para revisión humana. No oculta a nadie. |
| `src/LetrasLatinas.php` | Las 251 letras latinas con marca, a su letra base; la usa `Coincidencias`, sin exigir la extensión intl. |
| `src/RegistroExclusiones.php` | Interfaz del registro: `activasDe`, `conExclusionActiva` (por lote, para listas largas), `porId`, `insertar` (nunca reemplaza) y `actualizar` (solo lo que cambia una transición, y solo si el estado sigue siendo el leído). |
| `src/RegistroPdo.php` | Implementación sobre la tabla `exclusion` (PostgreSQL). Dentro de una transacción, `porId` bloquea la fila (`FOR UPDATE`). |
| `src/FilaDeExclusion.php` | Una solicitud como la guarda la tabla y al revés: columnas, lo que una transición cambia, valores y cómo se arma una a partir de una fila. De aquí sale el SQL del `RegistroPdo`. |
| `src/RegistroEnMemoria.php` | Implementación sin base de datos, para pruebas. |
| `src/Gestion.php` | El camino de una solicitud: aplica la transición, la guarda y deja el evento de auditoría. Con un `PDO`, las tres cosas van en una transacción. |
| `src/Evento.php`, `src/TipoEvento.php`, `src/Auditoria.php` | Un hecho de la auditoría: quién (identificador opaco), qué y cuándo. No lleva razones ni pruebas. |
| `src/AuditoriaPdo.php`, `src/AuditoriaEnMemoria.php` | Las dos implementaciones de la auditoría. |
| `src/Texto.php` | Valida los textos que entran (ids, actor, prueba): rechaza UTF-8 inválido, caracteres de control (un NUL, un salto de línea dentro de un id) y lo vacío o demasiado largo, antes de escribir nada. La prueba admite varias líneas. |
| `src/Fila.php` | Lectura comprobada de lo que devuelve la base: un tipo inesperado falla con un error claro en vez de convertirse en `""`. `Fila::todas()` y `Fila::una()` hacen además el «preparar, ejecutar y leer filas» que usan el registro, la auditoría y el migrador. |
| `src/CarpetaDeMigraciones.php` | La carpeta de migraciones: sus archivos `NNN_nombre.sql` en orden, su contenido y su suma. No toca la base. |
| `src/RegistroDeMigraciones.php` | La tabla `schema_migraciones`: qué migraciones se aplicaron y con qué suma. Es lo único que lee y escribe de ella. |
| `src/Migrador.php`, `bin/migrar.php` | Aplican en orden las migraciones que faltan, cada una en su transacción, con un candado asesor de PostgreSQL para que dos instancias no choquen, y anotan la suma SHA-256 de cada una: si el archivo de una ya aplicada cambia, se detienen antes de aplicar nada. `bin/migrar.php` sale con 0 (sin errores, haya o no pendientes), 1 (falló la conexión o una migración: un mensaje de una línea, sin traza) o 2 (falta `PE_DSN`). |
| `database/migraciones/` | `001_exclusion.sql`: tabla `exclusion`, con `CHECK` de longitudes, estados y motivos, y de que una activa tenga prueba. `002_exclusion_evento.sql`: la auditoría. `003_razon_del_rechazo.sql`: la razón de un rechazo en su propia columna, y un `CHECK` que exige a cada estado lo que le corresponde. `004_razon_cerrada_y_persona_numerica.sql`: la razón pasa a la lista cerrada (lo que ya estaba escrito a mano pasa a `otra`: el texto se pierde a propósito) y `persona_id` pasa de `TEXT` a `BIGINT`. `005_una_solicitud_abierta.sql`: un índice único que admite una sola solicitud abierta (pendiente o activa) por persona. |

### Respuesta uniforme

Quien llama a la plataforma debe dar **la misma respuesta** cuando una persona no
existe y cuando está excluida. `Visibilidad` solo devuelve `true` o `false`, sin
motivo, para que la respuesta no revele que existe un registro.

### Alcance

- Solo la persona excluida queda fuera de las listas, las conexiones y las exportaciones.
- **Parientes (decisión de la persona a cargo, 2026-12-02, que reemplaza la del 2026-11-20):** la
  persona excluida se muestra como ya muestra `url-routing` a una persona oculta, sin nombre ni datos:
  «Persona viva» si se presume viva y, si no, «Persona privada». No se agrega un marcador nuevo, y una
  excluida fallecida no se distingue de una persona solo privada o retirada por un pedido de retiro.
  Esto ya lo hace `url-routing/` (ver [`docs/INTEGRACION.md`](docs/INTEGRACION.md)); este módulo solo dice,
  persona por persona, si es visible.
- Una exclusión pendiente o rechazada no excluye. Una revocada vuelve a verse.
- **Pendientes (decisión de la persona a cargo, 2026-12-02):** mientras una solicitud espera su
  verificación, la persona sigue siendo visible; solo oculta lo verificado. Así nadie puede ocultar a un
  tercero con una solicitud falsa antes de que se compruebe quién pide. El costo, aceptado: quien pide
  protección queda expuesto hasta que se la verifica, así que conviene que la verificación sea rápida.
  **Ajustado el 2026-12-24:** si quien pide acredita quién es y pide un **bloqueo temporal**, la persona se oculta
  hasta resolver. Está hecho en `url-routing/` (tabla `exclusion_bloqueo`, migración 020), **no en este módulo**: su
  `Visibilidad` sigue mirando solo las activas, y quien lo use fuera del sitio tiene que resolverlo aparte.

### Coincidencia por apellido: solo para revisión

`src/Coincidencias.php` marca posibles homónimos o familiares. **No oculta a nadie**:
ocultar por apellido tendría falsos positivos (una familia entera), así que la
decisión queda en una persona.

- Dos apellidos coinciden si, normalizados, son iguales y tienen al menos 3 letras.
  La normalización pasa a minúsculas, quita tildes y eñes (también las tildes **descompuestas**,
  «e» + una marca aparte, pero solo detrás de una letra latina), borra el apóstrofo en cualquiera de
  sus formas (`'`, `’`, `‘`, `ʼ`, `ʻ`…: «O'Brien» = «OBrien») y separa con espacio el guion y lo demás.
  Vale para todas las letras latinas con marca, no solo las del español: «Šimić» = «Simic».
- Conserva las letras de otros alfabetos, y sus marcas (un apellido en cirílico o en devanagari no se
  vacía ni se parte con un espacio).
- **Límites conocidos**: no hay coincidencia fonética ni difusa, y «Müller» no es
  «Mueller» ni «Sørensen» es «Sorensen» (ø, ł, đ y æ no son una letra con marca). Cada una agrega falsos positivos; se decide aparte.
- No usa la librería de `defamatory-content-review` a propósito: depender de otra
  carpeta por composer acopla dos proyectos. Si se decide la fonética, se reusa entonces.

### Auditoría

Cada paso de una solicitud (`solicitada`, `verificada`, `rechazada`, `revocada`) deja un
evento con el actor y la hora. La base **no deja editar ni borrar** esa tabla: un
disparador rechaza `UPDATE`, `DELETE` y `TRUNCATE`. Si falla el registro del evento, no
queda el cambio de estado (misma transacción). El actor es un identificador opaco, no un
nombre, y el evento no copia la razón ni la prueba, para que el historial no acumule datos
personales.

### Concurrencia

- **Un id repetido nunca pisa a otra solicitud.** `insertar` falla con `DomainException` si el
  id ya existe, y lo decide la base (la llave primaria), no una lectura previa: vale también
  cuando dos solicitudes llegan a la vez. Los ids los genera quien llama (que sean UUID).
- **Dos revisores sobre la misma solicitud no se pisan.** `actualizar` recibe el estado que se
  leyó y cambia la fila solo si sigue en ese estado (`WHERE id = … AND estado = …`, en un solo
  paso). Si otro la cambió antes, falla en vez de deshacerle el cambio. Tampoco puede tocar la
  persona, quien pide, el motivo ni la fecha de alta: solo estado, prueba y fecha del cambio.
- **Dos instancias que migran a la vez** se turnan: `Migrador` toma un candado asesor de
  PostgreSQL (`Migrador::CLAVE_CANDADO`), la segunda espera y luego no encuentra nada pendiente.
  El candado se libera al terminar, también si una migración falla, y si la conexión se cae.

### Autorización: es de quien usa el módulo

Este módulo **no autentica ni autoriza**. `Gestion` acepta cualquier `actor` para verificar, rechazar o
revocar, y solo **registra** quién actuó: confía en que quien lo llama ya comprobó que esa persona puede
hacerlo. Quien lo integre (hoy el sitio no usa `Gestion`: su panel escribe con su propio repositorio, que exige el rol de revisor o el de propietario) debe decidir y
comprobar:

- quién puede **verificar o rechazar** (un revisor, nunca quien pide);
- quién puede **revocar** (la propia persona o un familiar, y cómo se comprueba);
- que quien dice ser quien pide, lo es (la pregunta 33 de `PREGUNTAS-PARA-ABOGADO.md`).

Sin esas comprobaciones, cualquiera que pueda llamar a `Gestion` podría revocar una exclusión ajena.
(Decisión de la persona a cargo, 2026-12-02: se documenta, no se agrega una política de permisos mientras
no existan los roles reales de la plataforma.)

### El motivo es una lista cerrada

Un campo de texto libre invitaría a escribir justo lo que el módulo no debe guardar («es
judío», «hijo de tal político»). Por eso `motivo` es una lista cerrada (`Motivo`), y la base
también la exige con un `CHECK`. «Otro» no pide ni guarda cuál es la razón. Si hace falta un
motivo más, se agrega al `enum` y a la migración, a propósito y a mano.

Esta lista la decidió la persona a cargo el 2026-11-20 (se dejan los cuatro motivos).

### La razón del rechazo también es una lista cerrada

Por el mismo motivo que el del motivo: un texto que escribe quien revisa podría traer un dato
sensible de quien pidió («no es judío», «no es hijo de tal político»). `RazonRechazo` tiene cuatro
casos y la base los exige con un `CHECK`. El detalle de un caso se queda fuera del registro.
Decidido por la persona a cargo el 2026-12-09.

### Pendiente

- Conectar la coincidencia con el registro: hoy `Exclusion` guarda el id de la persona, no su
  apellido, y el apellido lo tiene la plataforma. Quien consulte pasa los apellidos de las excluidas.
- ~~Integrar la exclusión en la privacidad de `url-routing`.~~ **Hecho** (#858 y #872, ver
  [`docs/INTEGRACION.md`](docs/INTEGRACION.md)). El repositorio del sitio (#1039), el rol de revisor (#1062) y el panel en `/x/` (#1073) y el formulario público en `/q/{id}/` (#1079) también están hechos, y el formulario se enlaza desde el pie de toda página de persona (#1300); la pregunta 34 se respondió el 2026-12-24: el sitio pide un correo y lo guarda aparte.
- El esquema de `exclusion` y `exclusion_evento` está también en `url-routing/database/genealogy/migrations/016_exclusion.sql`, `017_exclusion_evento.sql` y `018_exclusion_una_abierta.sql` (la 005 de aquí: una sola solicitud abierta, pendiente o activa, por persona), en su
  versión portable. Si cambias una columna o un valor permitido aquí, cámbialo allí: `tests/EsquemaDelSitioTest.php` aplica la 016, la 017 y la 018 en un esquema aparte y comprueba que las tablas tengan las mismas columnas (del historial, las que comparten), las mismas listas cerradas (las de los `enum`) y acepten y rechacen las mismas filas. El workflow del módulo corre también cuando cambian la 016 o la 017.
- Quién puede pedir la exclusión: **decidido por la persona a cargo (2026-12-09)**, la persona viva, un
  familiar directo de una persona fallecida o un apoderado, con prueba escrita. Desde el 2026-12-24, por una
  fallecida pide un familiar hasta el segundo grado **o cualquier heredero**: los dos se guardan como
  `familiar_fallecido`. La ley no nombra documentos, así que qué prueba basta lo decide quien revisa (pregunta 33 de
  [`PREGUNTAS-PARA-ABOGADO.md`](../PREGUNTAS-PARA-ABOGADO.md)).
- ~~Guardar las pruebas de forma segura, y el contacto del solicitante.~~ **Decidido (2026-12-24):** no se guardan
  documentos, solo qué se vio; el correo lo guarda el sitio, aparte (`exclusion_contacto`), y se borra 12 meses después.

## Pruebas

```bash
composer install
export TEST_PG_DSN="pgsql:host=127.0.0.1;port=5432;dbname=pe_test" TEST_PG_USER=pe_test TEST_PG_PASSWORD=pe_test
./vendor/bin/phpunit --fail-on-skipped
phpstan analyse                 # nivel max sobre src/ (phpstan.neon.dist)
PE_DSN=$TEST_PG_DSN PE_USER=pe_test PE_PASSWORD=pe_test php bin/migrar.php   # idempotente
```

Las pruebas que usan PostgreSQL **borran las tablas del módulo**: usa solo una base de
prueba. Sin `TEST_PG_DSN` esas pruebas se omiten y el resto corre; con `--fail-on-skipped`
una omisión es un fallo, como en la CI.

La CI (`.github/workflows/pruebas-personas-especiales.yml`) corre PHPUnit en PHP 8.1 a 8.4
contra PostgreSQL 16 (con `--fail-on-skipped`), aplica las migraciones dos veces con
`bin/migrar.php` y comprueba que la base rechace lo que debe (una activa sin prueba, un
motivo o una razón de texto libre, una persona que no es un entero positivo, y editar o borrar la auditoría), y corre PHPStan 2.1 en nivel `max`.

## Dependencias

Sin paquetes de runtime. Necesita `ext-mbstring`; los registros y la auditoría sobre PostgreSQL
(`RegistroPdo`, `AuditoriaPdo` y `Migrador`) necesitan además `ext-pdo_pgsql`, que `composer.json` solo
sugiere porque las implementaciones en memoria funcionan sin ella. PHPUnit 10 solo para pruebas.
