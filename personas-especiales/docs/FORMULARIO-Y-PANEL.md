# Diseño: formulario, panel de revisión y revisor

**Estado (24 de diciembre de 2026): hecho todo: el repositorio, el revisor, el panel y el formulario (`/q/{id}/`, #1079). Se enlaza desde el pie de toda página de persona (#1300). El correo para responder (#1626) y el bloqueo temporal (#1633) también están hechos.** Es lo que
falta para que una exclusión se pueda pedir y resolver sin cargar filas a mano (ver «Lo que falta» en
[`INTEGRACION.md`](INTEGRACION.md)). Va en `url-routing/`. El texto de abajo conserva el diseño del 16 de diciembre,
con lo ya construido marcado como hecho; lo que se vio al leer `url-routing/` ese día está dicho como tal.

## Decisiones de la persona a cargo (2026-12-16)

1. **Esperar** a que se fusionen esos PR antes de escribir código en `url-routing/`.
2. **El panel lo usan el propietario y un revisor aparte.** Hoy el sitio no tiene cuentas: `AccessPolicy` conoce una
   sola identidad privilegiada, el propietario, que se prueba con un secreto (`OWNER_TOKEN`). Un revisor es un rol
   nuevo, y es la parte con más riesgo de este diseño (ver «El revisor»).

## El formulario

**Hecho (#1079), en `/q/{id}/`** (no en `/x/solicitar/`: `/x/` pide credencial y no se mezcla con una ruta pública). Pide quién pide, el motivo y un correo para responder, con una casilla para el bloqueo temporal, y confirma igual para cualquier id, exista o no, tenga ya una solicitud o no. Topes: `EXCLUSION_MAX_POR_HORA` (3) y `EXCLUSION_MAX_PENDIENTES` (200 en total, no por persona, para que el tope tampoco delate nada: cambió respecto a lo de abajo). El resto es el diseño original.

Se parece al pedido de retiro (`/r/{id}/`, `RetiroController`) y reutiliza lo que ese ya resolvió, en lugar de
inventar otra forma:

- Un `GET` muestra el formulario y un `POST` lo recibe, con token CSRF, un campo trampa invisible para los robots
  y un tope por hora y por IP (con una huella, no la IP) en el limitador.
- **Campos:** quién pide (`persona`, `familiar_fallecido`, `apoderado`) y el motivo, de listas cerradas. Ningún texto
  libre sobre la persona: es lo que el módulo no debe guardar.
- **La prueba no entra por el formulario.** Es la que vio quien revisa («prueba con la que se verificó a quien pide»),
  y la escribe el revisor al verificar. Subir cédulas o actas por un formulario público sería guardar documentos de
  identidad, y se decidió que no (2026-12-24, pregunta 34 de
  [`PREGUNTAS-PARA-ABOGADO.md`](../../PREGUNTAS-PARA-ABOGADO.md)): solo se anota qué se vio.
- **El contacto era el problema abierto.** Sin un modo de responder, nadie puede pedir la prueba. El módulo no guarda
  correos (a propósito). Si el sitio los guarda, tiene que ser como `pedidos_retiro`: aparte, con un plazo y una
  depuración (`--depurar`). **Decidido y hecho así** (2026-12-24, #1626): `exclusion_contacto`, 12 meses.
- **Respuesta uniforme.** El mismo mensaje exista o no la persona, y esté o no excluida ya, sin decir por qué: lo que
  responde el formulario no puede confirmar que hay un registro.
- **Un pendiente no oculta a nadie** (decisión del 2026-12-02; desde el 2026-12-24, salvo que el revisor aplique el
  bloqueo temporal tras comprobar quién pide): cualquiera puede mandar solicitudes falsas sobre un
  tercero sin efecto, pero llenan la cola. De ahí un tope de pendientes por persona, como `RETIRO_MAX_PENDIENTES`.
- La ruta concreta (`/r/` es la del retiro) hay que elegirla contra las rutas reservadas del router: **no se miró**.

## El panel

**Hecho (#1073), con un cambio respecto al diseño:** el panel está en `/x/`, **fuera de `/0/`**, para que el revisor no pise el área de la cuenta. Una cola con estas acciones por solicitud, cada
una con su token CSRF y cada una en **una sola transacción** que escribe la solicitud y su evento de auditoría:

| Acción | Desde | Pide | Deja |
|---|---|---|---|
| Bloquear (#1633) | pendiente | la prueba que se vio | pendiente, con la persona oculta hasta decidir |
| Verificar | pendiente | la prueba que se vio (texto, hasta 1000 caracteres) | activa |
| Rechazar | pendiente | una razón de la lista cerrada (`RazonRechazo`) | rechazada |
| Revocar | activa | nada | revocada |

La transición se aplica con un `UPDATE … WHERE id = ? AND estado = ?` (el estado leído): si dos revisores actúan a la
vez, el segundo no pisa al primero. Es lo mismo que hace `RegistroPdo::actualizar()` en este módulo.

**Dónde vive la lógica.** El sitio no puede usar este módulo tal cual: `RegistroPdo` y `Migrador` son solo PostgreSQL
(`FOR UPDATE`, un código de error de PostgreSQL), y el sitio corre también en SQLite. Dos caminos:

- **A (recomendado): un repositorio propio en el sitio**, con las tres transiciones como `UPDATE` protegidos, y las
  reglas de coherencia en los `CHECK` de la tabla (que ya están en la 016). Costo: la regla de las transiciones queda
  escrita en dos lugares.
- B: que el sitio dependa de este módulo por Composer. Obliga a que `url-routing/` instale un paquete que hoy no
  necesita, y a que el módulo funcione en SQLite. No se recomienda.

## La auditoría en el sitio

Hace falta `exclusion_evento` (quién, qué y cuándo; sin razón ni prueba), que **solo se agrega**. En este módulo lo
garantiza un disparador de PostgreSQL. En el sitio hay un obstáculo concreto, que sí se miró: `Migrator::statements()`
parte el script en cada `;` al final de una línea, y el cuerpo de un disparador (`BEGIN … ; … END;`) trae `;` en
medio, así que **un disparador no cabe en una migración portable tal como está el migrador**. Opciones: que el
repositorio no tenga ningún `UPDATE` ni `DELETE` sobre esa tabla y una prueba lo vigile (`PrivacidadSinAtajosTest`
hace algo parecido con las lecturas), o enseñarle al migrador a leer un cuerpo de disparador. **Decisión pendiente.**

## El revisor

`AccessPolicy` hoy es «el propietario o nadie», y falla cerrado: sin `OWNER_TOKEN`, o con uno de menos de 20
caracteres, nadie es el propietario. Un revisor sería un segundo secreto con el mismo trato.

- **Hecho (#1062).** Propuesta que se siguió: `REVISOR_TOKEN`, con las mismas reglas (largo mínimo, falla cerrado, sesión que caduca). Un método
  `esRevisor()` aparte de `esPropietario()`: **el revisor no es el propietario** y no ve lo que ve el propietario.
  El propietario también puede actuar como revisor.
- **Qué puede hacer:** solo las tres acciones del panel sobre exclusiones, y nada más de `/0/`.
- **Qué ve de la persona.** Para comprobar una prueba hace falta saber a quién se refiere. Si ve el nombre real de
  una persona viva u oculta, el revisor ve justo lo que la exclusión protege. **Decidido por la persona a cargo:** solo ve
  lo que ve un visitante (el id de la persona y su enlace público), no el nombre real.
- **La auditoría no distingue personas.** **Decidido por la persona a cargo: un solo secreto compartido.** Todos los revisores son «el revisor»: el `actor`
  del evento solo puede decir «propietario» o «revisor». Si importa saber cuál de dos personas actuó, hace falta un
  secreto por revisor, y es más trabajo.
- Es un cambio de seguridad en el núcleo del sitio: va en su propio PR, con pruebas de que **sin** el token del revisor
  nadie actúa, y de que el revisor **no** entra a lo que es solo del propietario.

## La prueba que compara los dos esquemas (hecha)

Las tablas `exclusion` y `exclusion_evento` están en la 016 y la 017 del sitio y en las migraciones de este módulo.
`tests/EsquemaDelSitioTest.php` (#977, ampliada a la 017) aplica las dos en un esquema aparte de la base de pruebas y
comprueba que tengan las mismas columnas, que las listas cerradas sean los `enum` del módulo (también `tipo` contra
`TipoEvento`) y que acepten y rechacen las mismas filas. Del historial compara las cuatro columnas que comparten
(`exclusion_id`, `tipo`, `actor`, `ocurrido_en`): la clave cambia a propósito (aquí una identidad; en el sitio
`(exclusion_id, orden)`). El workflow del módulo corre también cuando cambian la 016 o la 017.

## Orden propuesto (un PR por paso, cada uno cuando el anterior esté en `master`)

1. ~~Esta prueba de los dos esquemas.~~ Hecha (#977).
2. ~~Migración `017_exclusion_evento.sql`~~ (hecha, #1022; ahora la prueba de los dos esquemas la cubre) y un repositorio de exclusiones en el sitio, con sus transiciones, que escriba el historial.
3. ~~El revisor en `AccessPolicy`~~ (hecho, #1062; el repositorio, #1039).
4. ~~El panel.~~ Hecho (#1073), en `/x/`.
5. ~~El formulario~~ (hecho, #1079).

Los cinco pasos están hechos, y el formulario está enlazado (#1300).

## Decisiones que faltaban

- ~~Cómo se responde a quien pide.~~ Decidido (2026-12-24): a un correo que se borra 12 meses después de decidir.
- ~~Qué ve el revisor de la persona.~~ Decidido: lo que ve un visitante.
- ~~Un secreto compartido o uno por revisor.~~ Decidido: uno compartido.
- ~~La auditoría en SQLite.~~ Decidido: por código y prueba, sin disparador.
- ~~La ruta del formulario.~~ Decidido: `/q/{id}/`.
- ~~Dónde enlazar el formulario y con qué texto.~~ Decidido: en el pie de todas las páginas de persona por igual, con «Pedir que no se muestre esta persona» (#1300); el enlace sale igual en una persona libre y en una excluida, y no sale en un 404, en la portada ni para el propietario.
