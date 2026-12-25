# Integración con `url-routing/`: análisis y plan

**Estado (24 de diciembre de 2026): la ocultación, la auditoría, el rol de revisor y el panel ya están integrados; el formulario público (`/q/{id}/`, #1079) también está hecho.**
Está en `master` (#858 y #872): la tabla `exclusion` en el sitio de genealogía (migración `016_exclusion.sql`),
`Privacidad::sqlExcluida()` como cuarta causa de ocultamiento, todas las consultas derivadas, y el bloqueo de la
fusión. Lo que falta está en «Lo que falta», al final. El resto del documento conserva el análisis que se hizo
al leer `url-routing/` el 2 de diciembre, con lo que ya se hizo marcado como hecho.

## Lo que `url-routing/` ya hace: el pedido de retiro

Antes de construir este módulo no se había leído la implementación del retiro, y se solapa bastante.

| | Pedido de retiro (`url-routing/`) | Este módulo |
|---|---|---|
| Quién pide | Cualquiera, sin cuenta (`/r/{id}/`) | La persona, un familiar directo o heredero de una fallecida o un apoderado, con prueba |
| Qué guarda | Motivo, **texto libre y el correo** de quien pide | Motivo de **lista cerrada**; sin texto libre ni correo |
| Estados | `pendiente`, `oculto`, `retirado`, `rechazado` | `pendiente`, `activa`, `rechazada`, `revocada` |
| Quién decide | El propietario, en `/0/3/` (plazo de 24 h para avisar) | Quien llame a `Gestion` (el módulo no autoriza) |
| Historial | `pedido_retiro_eventos`, solo se agrega | `exclusion_evento`, solo se agrega, actor opaco |
| Qué hace | Oculta la página en el sitio y en el sitemap | Dice si una persona es visible, conectable y exportable |
| Datos personales | Conserva correo y texto 12 meses y luego los borra (`--depurar`) | El módulo no guarda correo; el sitio sí, aparte y con los mismos 12 meses (`exclusion_contacto`) |
| Dónde actúa | Una sola plataforma (el sitio) | Pensado para cualquiera que lo consulte |

Lo que este módulo aporta y el retiro no: el motivo cerrado y sin correo, quién pide con su prueba, las
garantías de concurrencia y las migraciones con suma de verificación. Lo que duplica: los estados, la
decisión y el historial.

## Decisión de la persona a cargo (2026-12-02)

1. **Dos mecanismos paralelos.** La exclusión pasa a ser una causa más de ocultamiento en la privacidad
   de `url-routing/`, junto a «viva», «privada» y «retirada», sin fusionarla con el retiro. Costo
   conocido y aceptado: dos colas, dos historiales y dos formas de pedir lo mismo.
2. **Marcador: el que ya usa `url-routing/`.** Reemplaza lo decidido el 2026-11-20 («Persona viva» para toda
   excluida). Una excluida se muestra como `Privacidad::NOMBRE_OCULTO` («Persona viva») si se presume
   viva, y si no como `Privacidad::NOMBRE_PRIVADO` («Persona privada»). No hay una rama nueva.
   Consecuencia: «Persona privada» se distingue de «Persona viva», y una excluida fallecida es
   indistinguible de una persona que solo está en colecciones privadas o fue retirada por un pedido.

## Dónde engancharse (hecho)

La privacidad de `url-routing/` se aplica **en SQL**: `Support/Privacidad.php` devuelve expresiones que
**reemplazan las tablas**, para que una consulta no pueda olvidar ocultar algo. Por eso `Visibilidad` de
este módulo (PHP, persona por persona) no encaja tal cual: la integración es una condición SQL.

- **Hecho.** `Privacidad::sqlOculta($q)` es ahora `sqlViva($q) OR sqlPrivada($q) OR sqlRetirada($q) OR
  sqlExcluida($q)`. `sqlExcluida()` mira si hay una exclusión en estado `activa`, o pendiente con su
  bloqueo temporal aplicado (#1633); no lee nada más.
- **Hecho.** `Privacidad::personas()` calcula `oculta` con las cuatro causas y enmascara igual que antes,
  conservando `id`, `padre_id` y `madre_id`.
- **Hecho y probado.** Lo derivado (búsqueda, grupos de apellidos, lugares, organizaciones, sucesos, registros,
  árbol, GEDCOM y sitemap) cuelga de esa condición. `ExclusionEnTodasLasConsultasTest` compara cada consulta
  contra ocultar a la misma persona con `viva = TRUE`, y tiene que ser idéntico. El GEDCOM no necesitaba
  cambios: sale de `personas()`, la vista enmascarada.
- **Hecho.** `FusionRepository` se niega a fusionar si una de las dos personas tiene una exclusión pendiente
  o activa; las rechazadas y revocadas pasan a la que se queda.
- **Decidido, no cambiado.** La ficha de una excluida existe, como la de cualquier persona oculta, y trae solo el
  disfraz; un id que no existe da 404. Es el diseño del sitio (que un enlace desde un árbol no se rompa), y lo
  que importa es que una excluida no se distinga de las demás ocultas. Igualarla con una inexistente sería otra
  decisión, con costo en los árboles.

## Restricciones que cambian el diseño

1. **Dos motores.** La CI de `url-routing/` corre su suite en SQLite y otra vez en PostgreSQL, y las migraciones de
   su sitio de genealogía no usan lo que usan las de este módulo: `btrim`, `TIMESTAMPTZ`, disparadores `plpgsql`.
   **Resuelto:** la 016 es la versión portable de `exclusion` (`trim`, `TIMESTAMP`, sin disparador). El disparador
   que impide editar la auditoría solo puede existir en PostgreSQL. **Resuelto:** la 017 (`exclusion_evento`) llegó al
   sitio sin disparador (su `Migrator` no admite cuerpos procedurales): que el historial solo se agrega lo garantizará el
   repositorio que lo escriba, con su prueba.
2. **Tipo del id.** `personas.id` es `BIGINT` de 10 dígitos (`CHECK (id BETWEEN 1000000000 AND 9999999999)`).
   **Decidido el 2026-12-09:** `exclusion.persona_id` pasa a `BIGINT` (migración 004 del módulo), así la comparación
   es directa y con índice, sin un `CAST` en cada consulta. Costo aceptado: el módulo queda atado a ids numéricos.
   En el sitio, la columna **no** lleva `REFERENCES personas (id)`, como `pedidos_retiro`: así borrar o fusionar
   una persona no falla por una exclusión (la fusión se encarga de ellas, ver arriba).
3. **Dos migradores y dos esquemas.** `url-routing/src/Support/Datos/Migrator.php` anota en `schema_migrations`
   (`<sitio>/NNN_nombre`); este módulo, en `schema_migraciones`. **Decidido:** manda la migración del sitio
   (016). El esquema queda definido en dos lugares, y `tests/EsquemaDelSitioTest.php` los compara (columnas, listas
   cerradas y las filas que cada uno acepta, también para el historial); el workflow de este módulo corre también
   cuando cambian la 016, la 017 o la 018.
   Quien cambie una columna o un valor permitido en uno debe cambiarlo en el otro: si no, esa prueba falla.
4. **Número de migración.** La 018 del sitio (`exclusion_una_abierta`) es la 005 de este módulo. Las siguientes del sitio
   (019, correo; 020, bloqueo) son solo suyas. Antes de crear otra, mirar `master` y los PR y ramas
   abiertos (regla de `CLAUDE.md`).
5. **Carpeta ocupada.** `url-routing/` suele tener PR de otras sesiones abiertos: mirarlos antes de tocarla.

## Lo que queda fuera: la lista `--excluir` de `Parsing-fb-in-mas/`

Es otro consumidor, y hoy se mantiene **a mano**: su README dice que no está conectada a los pedidos de
retiro y que quien decide uno debe agregar la entrada. Pero trabaja con **URL y `red:usuario`**
(`twitter:ana`, `wikidata:Q42`), no con ids de persona, y este módulo no guarda esos identificadores.
Alimentarla exigiría guardar identificadores de personas que pidieron no aparecer: es una decisión de
producto y una pregunta legal (una lista de supresión necesita guardar lo mínimo para cumplirse).
**Decisión de la persona a cargo (2026-12-09): no por ahora.** No se guardan esos identificadores y la
lista sigue a mano, como hoy.

## Orden seguido (un PR por paso, cada uno cuando el anterior estuvo en `master`)

1. ~~Migración portable de `exclusion`, `Privacidad::sqlExcluida()`, sumarla a `sqlOculta()` y a `personas()`.~~
   Hecho en #858.
2. ~~Que cada consulta derivada la respete, y bloquear la fusión de una excluida.~~ Hecho en #872.
3. ~~Revisar `GedcomExporter` y cualquier otra salida.~~ Hecho en #872 (no necesitaba cambios).
4. Solo si se decide: puente con `--excluir` de `Parsing-fb-in-mas/` (hoy, «no por ahora»).

Pruebas que no deben faltar (todas están hechas en `url-routing/`): una excluida activa se enmascara como
cualquier otra oculta; una pendiente (salvo bloqueada), una rechazada y una revocada **no**; la excluida no aparece en la
búsqueda, el sitemap ni la exportación; y sus parientes conservan su forma en el árbol.

## Lo que falta

- ~~**Formulario** para pedir una exclusión.~~ **Hecho** (#1079): `/q/{id}/`, en `url-routing/`. **Enlazado** (#1300): el pie de toda página de persona lleva «Pedir que no se muestre esta persona», igual en todas, para no delatar cuáles están excluidas. Lo demás que sigue abierto está en [`FORMULARIO-Y-PANEL.md`](FORMULARIO-Y-PANEL.md).
- ~~**Panel de revisión** (verificar, rechazar, revocar).~~ **Hecho** (#1073): `/x/`, con el rol de revisor (#1062).
- ~~**Auditoría en el sitio.**~~ **Hecha:** la tabla `exclusion_evento` (017, #1022) la escribe `ExclusionRepository` (#1039) en la misma transacción que el cambio de estado; que solo se agrega lo garantiza el código y una prueba que busca `UPDATE`/`DELETE` sobre esa tabla, sin disparador.
- ~~**Quién puede verificar o rechazar.**~~ **Decidido y hecho:** el propietario y un revisor aparte, con un solo secreto compartido (`REVISOR_TOKEN`), que ve lo mismo que un visitante (#1062, #1073). El módulo sigue sin autenticar: lo hace el sitio.
- **Preguntas legales** de `PREGUNTAS-PARA-ABOGADO.md`: la 33, la 34 y la 35 se respondieron el 2026-12-24 leyendo una
  copia de la ley, sin abogado. La 36 (si el disfraz basta para que no se deduzca a la excluida) sigue abierta.
- ~~Una prueba que compare el esquema del sitio con el del módulo.~~ **Hecha** (#977, `tests/EsquemaDelSitioTest.php`).

## Decisiones tomadas

- ~~¿La exclusión vive en la base del sitio o se consulta a este módulo?~~ **Decidido el 2026-12-09:** una
  migración portable en el sitio (la 016).
- ¿Se conecta alguna vez con el pedido de retiro (por ejemplo, que decidir «retirar» a una persona cree
  la exclusión)? Hoy se decidió que no.
- ~~¿Se guardan identificadores para alimentar a `Parsing-fb-in-mas/`?~~ **Decidido el 2026-12-09:** no por
  ahora (ver arriba).
- La razón de un rechazo es una lista cerrada (`RazonRechazo`), igual que el motivo.
- «Familiar directo» llega hasta el segundo grado (cónyuge, hijos, padres, hermanos, abuelos y nietos). Desde el
  2026-12-24 también puede pedir cualquier heredero (pregunta 33).
