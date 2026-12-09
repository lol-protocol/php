# Integración con `url-routing/`: análisis y plan

**Estado:** nada está integrado. Este documento deja por escrito lo que se vio al leer `url-routing/`
(el 2 de diciembre de 2026, sobre `master`), la decisión que tomó la persona a cargo y lo que haría
falta, para que quien lo haga no parta de cero. Lo que no se pudo comprobar está marcado como tal.

## Lo que `url-routing/` ya hace: el pedido de retiro

Antes de construir este módulo no se había leído la implementación del retiro, y se solapa bastante.

| | Pedido de retiro (`url-routing/`) | Este módulo |
|---|---|---|
| Quién pide | Cualquiera, sin cuenta (`/r/{id}/`) | La persona, un familiar directo de una fallecida o un apoderado, con prueba |
| Qué guarda | Motivo, **texto libre y el correo** de quien pide | Motivo de **lista cerrada**; sin texto libre ni correo |
| Estados | `pendiente`, `oculto`, `retirado`, `rechazado` | `pendiente`, `activa`, `rechazada`, `revocada` |
| Quién decide | El propietario, en `/0/3/` (plazo de 24 h para avisar) | Quien llame a `Gestion` (el módulo no autoriza) |
| Historial | `pedido_retiro_eventos`, solo se agrega | `exclusion_evento`, solo se agrega, actor opaco |
| Qué hace | Oculta la página en el sitio y en el sitemap | Dice si una persona es visible, conectable y exportable |
| Datos personales | Conserva correo y texto 12 meses y luego los borra (`--depurar`) | No guarda correo |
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

## Dónde engancharse

La privacidad de `url-routing/` se aplica **en SQL**: `Support/Privacidad.php` devuelve expresiones que
**reemplazan las tablas**, para que una consulta no pueda olvidar ocultar algo. Por eso `Visibilidad` de
este módulo (PHP, persona por persona) no encaja tal cual: la integración es una condición SQL.

- `Privacidad::sqlOculta($q)` es hoy `sqlViva($q) OR sqlPrivada($q) OR sqlRetirada($q)`. La exclusión sería
  una cuarta causa (`sqlExcluida($q)`), con la misma regla de alias que las demás.
- `Privacidad::personas()` calcula `oculta` con las tres causas y enmascara nombre, sexo, apellidos, grupo,
  aportante y fecha de alta, **conservando** `id`, `padre_id` y `madre_id` para que el árbol no pierda su
  forma. Hay que sumar la cuarta causa en su subconsulta.
- Según la documentación de la clase, lo derivado de nombres o sucesos (búsqueda, grupos de apellidos,
  lugares de nacimiento, miembros de organizaciones, sucesos y registros con un participante oculto) cuelga
  de la misma condición. **No se comprobó** que cada una la use; hay que cubrirlo con pruebas.
- `Support/Retiros.php` retira la página y, según la documentación de `RetiroRepository`, el sitemap la
  deja fuera (`Support/SitemapEstado.php` está en esa zona, pero **no se leyó**). Una excluida tiene que
  recibir el mismo trato.
- `Repositories/Genealogy/FusionRepository.php` y `bin/fusionar.php` copian `padre_id` y `madre_id` al
  fusionar personas: es el único lugar visto donde se «conecta» a alguien. Una excluida no debería poder
  fusionarse con otra persona.
- `Support/GedcomExporter.php` **no menciona `Privacidad`** (se comprobó con una búsqueda): quien lo llama
  tendría que filtrar antes. **No se verificó** que lo haga; hay que revisarlo.

## Restricciones que cambian el diseño

1. **Dos motores.** La CI de `url-routing/` corre su suite en SQLite y otra vez en PostgreSQL (lo dice el
   comentario de su workflow), y las migraciones de su sitio de genealogía (hoy 001 a 015) no usan nada de lo
   que usan las de este módulo: `btrim`, `TIMESTAMPTZ`, disparadores `plpgsql` (se comprobó con una búsqueda).
   Las de este módulo **no** son portables: además de eso usan un índice parcial. Una migración del sitio
   necesita una versión portable de `exclusion`, y el disparador que impide editar la auditoría solo puede
   existir en PostgreSQL.
2. **Tipo del id.** `personas.id` es `BIGINT` de 10 dígitos (`CHECK (id BETWEEN 1000000000 AND 9999999999)`).
   **Decidido el 2026-12-09:** `exclusion.persona_id` pasa a `BIGINT` (migración 004 del módulo), así la comparación
   es directa y con índice, sin un `CAST` en cada consulta. Costo aceptado: el módulo queda atado a ids numéricos.
   En el sitio, la columna llevará además su `REFERENCES personas (id)`.
3. **Dos migradores.** `url-routing/Support/Migrator.php` anota en `schema_migrations` (`<sitio>/NNN_nombre`);
   este módulo, en `schema_migraciones`. No chocan por nombre, pero tener la tabla `exclusion` definida en
   dos lugares es una fuente de deriva: la integración debe decidir cuál manda (una migración del sitio, o
   que el despliegue corra `bin/migrar.php` contra la base del sitio, solo en PostgreSQL).
4. **Número de migración.** La última del sitio, vista hoy, es la 015. Antes de crear una, mirar `master` y
   los PR y ramas abiertos (regla de `CLAUDE.md`).
5. **Carpeta ocupada.** Al escribir esto hay un PR abierto de otra sesión que toca `url-routing/` (#730) y
   varias ramas con trabajo sin fusionar. `CLAUDE.md` pide no tocar una carpeta así: la integración espera.

## Lo que queda fuera: la lista `--excluir` de `Parsing-fb-in-mas/`

Es otro consumidor, y hoy se mantiene **a mano**: su README dice que no está conectada a los pedidos de
retiro y que quien decide uno debe agregar la entrada. Pero trabaja con **URL y `red:usuario`**
(`twitter:ana`, `wikidata:Q42`), no con ids de persona, y este módulo no guarda esos identificadores.
Alimentarla exigiría guardar identificadores de personas que pidieron no aparecer: es una decisión de
producto y una pregunta legal (una lista de supresión necesita guardar lo mínimo para cumplirse).
**Decisión de la persona a cargo (2026-12-09): no por ahora.** No se guardan esos identificadores y la
lista sigue a mano, como hoy.

## Orden sugerido (un PR por paso, cada uno cuando el anterior esté en `master`)

1. Migración portable de `exclusion` en el sitio de genealogía, `Privacidad::sqlExcluida()`, y sumarla a
   `sqlOculta()` y a `personas()`, con pruebas en SQLite y PostgreSQL.
2. Que cada consulta derivada (búsqueda, grupos, lugares, sucesos, registros, sitemap) la respete, y bloquear
   la fusión de una excluida.
3. Revisar `GedcomExporter` y cualquier otra salida.
4. Solo si se decide: puente con `--excluir` de `Parsing-fb-in-mas/`.

Pruebas que no deben faltar: una excluida activa se enmascara como cualquier otra oculta; una pendiente,
una rechazada y una revocada **no**; la excluida no aparece en la búsqueda, el sitemap ni la exportación;
sus parientes conservan su forma en el árbol; y dos peticiones, una a una excluida y otra a una que no
existe, no se distinguen.

## Preguntas abiertas

- ~~¿La exclusión vive en la base del sitio (una migración portable) o se consulta a este módulo?~~ **Decidido el
  2026-12-09:** una migración portable en el sitio (ver abajo).
- ¿Se conecta alguna vez con el pedido de retiro (por ejemplo, que decidir «retirar» a una persona cree
  la exclusión)? Hoy se decidió que no.
- ~~¿Se guardan identificadores para alimentar a `Parsing-fb-in-mas/`?~~ **Decidido el 2026-12-09:** no por
  ahora (ver arriba).

Sobre la primera: **decidido el 2026-12-09, una migración portable en el sitio** (la 016 de su sitio de
genealogía), a costa de definir el esquema en dos lugares: la del sitio, que corren SQLite y PostgreSQL, y la de
este módulo, solo PostgreSQL. Para que no se desvíen, las dos deben tener las mismas columnas, los mismos
valores permitidos (`motivo`, `solicitante`, `estado` y `razon`) y la misma coherencia por estado. **No hay una
prueba que compare los dos esquemas** (cada proyecto tiene su CI y su filtro de rutas): quien cambie uno
tiene que cambiar el otro, y el PR que lo haga debe decirlo.

También se decidió el 2026-12-09 que la razón de un rechazo sea una lista cerrada (`RazonRechazo`), igual que el
motivo, y que el grado de parentesco de un «familiar directo» llegue **hasta el segundo grado** (cónyuge, hijos,
padres, hermanos, abuelos y nietos); esto último queda anotado en la pregunta 33 de `PREGUNTAS-PARA-ABOGADO.md`.
