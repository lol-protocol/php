# Diseño: formulario, panel de revisión y revisor

**Estado (16 de diciembre de 2026): solo diseño, nada construido.** Es lo que falta para que una exclusión se pueda
pedir y resolver sin cargar filas a mano (ver «Lo que falta» en [`INTEGRACION.md`](INTEGRACION.md)). Va en
`url-routing/`, que tiene PR abiertos de otras sesiones (#960, #961 y #962 al escribir esto): **la persona a cargo
decidió esperar a que se fusionen** antes de tocar esa carpeta. Lo que se vio al leer `url-routing/` (en `master`,
el 16 de diciembre) está dicho como tal; lo que no se comprobó, también.

## Decisiones de la persona a cargo (2026-12-16)

1. **Esperar** a que se fusionen esos PR antes de escribir código en `url-routing/`.
2. **El panel lo usan el propietario y un revisor aparte.** Hoy el sitio no tiene cuentas: `AccessPolicy` conoce una
   sola identidad privilegiada, el propietario, que se prueba con un secreto (`OWNER_TOKEN`). Un revisor es un rol
   nuevo, y es la parte con más riesgo de este diseño (ver «El revisor»).

## El formulario

Se parece al pedido de retiro (`/r/{id}/`, `RetiroController`) y reutiliza lo que ese ya resolvió, en lugar de
inventar otra forma:

- Un `GET` muestra el formulario y un `POST` lo recibe, con token CSRF, un campo trampa invisible para los robots
  y un tope por hora y por IP (con una huella, no la IP) en el limitador.
- **Campos:** quién pide (`persona`, `familiar_fallecido`, `apoderado`) y el motivo, de listas cerradas. Ningún texto
  libre sobre la persona: es lo que el módulo no debe guardar.
- **La prueba no entra por el formulario.** Es la que vio quien revisa («prueba con la que se verificó a quien pide»),
  y la escribe el revisor al verificar. Subir cédulas o actas por un formulario público sería guardar documentos de
  identidad: es la pregunta 34 de [`PREGUNTAS-PARA-ABOGADO.md`](../../PREGUNTAS-PARA-ABOGADO.md), y mientras no se
  conteste, no se hace.
- **El contacto es el problema abierto.** Sin un modo de responder, nadie puede pedir la prueba. El módulo no guarda
  correos (a propósito). Si el sitio los guarda, tiene que ser como `pedidos_retiro`: aparte, con un plazo y una
  depuración (`--depurar`), y solo después de la pregunta 34. **Decisión pendiente.**
- **Respuesta uniforme.** El mismo mensaje exista o no la persona, y esté o no excluida ya, sin decir por qué: lo que
  responde el formulario no puede confirmar que hay un registro.
- **Un pendiente no oculta a nadie** (decisión del 2026-12-02): cualquiera puede mandar solicitudes falsas sobre un
  tercero sin efecto, pero llenan la cola. De ahí un tope de pendientes por persona, como `RETIRO_MAX_PENDIENTES`.
- La ruta concreta (`/r/` es la del retiro) hay que elegirla contra las rutas reservadas del router: **no se miró**.

## El panel

Una cola en el área privada (`/0/…`, como `/0/3/` para los pedidos de retiro), con tres acciones por solicitud, cada
una con su token CSRF y cada una en **una sola transacción** que escribe la solicitud y su evento de auditoría:

| Acción | Desde | Pide | Deja |
|---|---|---|---|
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

- **Propuesta:** `REVISOR_TOKEN`, con las mismas reglas (largo mínimo, falla cerrado, sesión que caduca). Un método
  `esRevisor()` aparte de `esPropietario()`: **el revisor no es el propietario** y no ve lo que ve el propietario.
  El propietario también puede actuar como revisor.
- **Qué puede hacer:** solo las tres acciones del panel sobre exclusiones, y nada más de `/0/`.
- **Qué ve de la persona.** Para comprobar una prueba hace falta saber a quién se refiere. Si ve el nombre real de
  una persona viva u oculta, el revisor ve justo lo que la exclusión protege. **Decisión pendiente:** ver solo su id
  y lo que ve un visitante, o su nombre real (con lo que eso significa para quien tenga el token).
- **La auditoría no distingue personas.** Con un secreto compartido, todos los revisores son «el revisor»: el `actor`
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
3. El revisor en `AccessPolicy` (PR propio, por ser seguridad).
4. El panel.
5. El formulario (el último: es lo único que abre la puerta al público).

Los pasos 2 a 5 esperan a que se fusionen los PR abiertos de `url-routing/`.

## Decisiones que faltan

- Cómo se responde a quien pide: si el sitio guarda un contacto, por cuánto tiempo y con qué base de licitud
  (pregunta 34).
- Qué ve el revisor de la persona: su nombre real o solo lo que ve un visitante.
- Un secreto compartido para todos los revisores, o uno por revisor.
- La auditoría en SQLite: solo por código y prueba, o un disparador con un migrador que sepa leerlo.
- La ruta del formulario.
