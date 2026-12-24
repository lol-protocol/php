# 00 · Inconsistencias detectadas y resolución

Registro de contradicciones encontradas durante el diseño, y su estado. Lo que se decidió, con su fecha, está solo en docs/05: aquí cada fila enlaza a su decisión. Las que no tienen una decisión numerada se explican en la propia fila. Una decisión nueva añade una fila aquí solo si resuelve una contradicción.

| # | Tema | Resolución | Estado |
|---|---|---|---|
| 1 | Umbral N: ¿por usuario o por plataforma? | N es política de plataforma. El perfil solo elige la frecuencia dentro de ese límite. | Resuelto |
| 2 | Perfil vs. envío global en POS | [Decisión 8](05-riesgos-y-pendientes.md#decisiones-tomadas) | Resuelto |
| 3 | Cola única vs. colas por usuario | Un core con una interfaz `ScheduleStrategy` y dos implementaciones: fecha fija (POS) y ventana por usuario (Conce). | Resuelto |
| 4 | Agrupación por familia: ¿reemplaza o es opcional? | Es un bloque dentro del correo personal. Nunca hay envío conjunto. | Resuelto |
| 5 | Caso "el abuelo informa a hijos y nietos" | [Decisiones 37 y 41](05-riesgos-y-pendientes.md#decisiones-tomadas); falta el [pendiente 1](05-riesgos-y-pendientes.md#decisiones-pendientes) | Decidido; falta confirmar la base |
| 6 | Destinatario del carril de notificaciones | [Decisiones 1 y 19](05-riesgos-y-pendientes.md#decisiones-tomadas) | Resuelto |
| 7 | Rol del submódulo de difamación | Es `defamatory-content-review/`: revisa nombres y texto libre, y no guarda registros de personas. La regla de qué se notifica vive en el plugin. [Decisión 9](05-riesgos-y-pendientes.md#decisiones-tomadas) | Resuelto |
| 8 | Contrato del carril de notificaciones | Propuesta de firmas en docs/02. El adaptador es la única superficie de contacto. [Decisión 11](05-riesgos-y-pendientes.md#decisiones-tomadas); falta el [pendiente 2](05-riesgos-y-pendientes.md#decisiones-pendientes) | Propuesta; la envía el usuario a Conce |
| 9 | Zona horaria | Las ventanas se calculan en la zona del usuario. El cron evalúa cada hora en UTC. | Resuelto |
| 10 | Letra N usada para dos cosas | [Decisiones 7 y 32](05-riesgos-y-pendientes.md#decisiones-tomadas) | Resuelto |
| 11 | Umbrales de perfil sin datos reales | [Decisión 5](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 12 | Doble confirmación en el alta | [Decisión 4](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 13 | Ubicación del cron | [Decisión 2](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 14 | Stack | [Decisiones 3, 21 y 22](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 15 | Lista de campos sensibles | [Decisiones 6 y 10](05-riesgos-y-pendientes.md#decisiones-tomadas); falta el [pendiente 3](05-riesgos-y-pendientes.md#decisiones-pendientes) | Ampliada; la valida Conce con el contrato |
| 16 | Ley 21.719 aplicada al newsletter | Cruce con `CUMPLIMIENTO-LEY-21719.md`: el boletín no estaba en el registro de tratamientos. Ver docs/06. Falta el [pendiente 4](05-riesgos-y-pendientes.md#decisiones-pendientes) | Revisada; falta cotejar con el texto oficial |
| 17 | Versión mínima de PHP | [Decisión 38](05-riesgos-y-pendientes.md#decisiones-tomadas); falta el [pendiente 5](05-riesgos-y-pendientes.md#decisiones-pendientes) | Decidido |
| 18 | Contrato con Conce | [Decisión 11](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 19 | Base del aviso sensible | [Decisión 12](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 20 | Arranque del boletín | [Decisión 13](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 21 | Correo del boletín | [Decisión 14](05-riesgos-y-pendientes.md#decisiones-tomadas); falta el [pendiente 6](05-riesgos-y-pendientes.md#decisiones-pendientes) | Pendiente de datos |
| 22 | Plazos de conservación | [Decisión 15](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 23 | Aviso sensible y categorías especiales | [Decisión 16](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 24 | Personas vivas en el correo | [Decisión 17](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 25 | Criterio de bloqueo de docs/06 | [Decisión 18](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 26 | Baja de los avisos sensibles | [Decisión 19](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 27 | Persona afectada con cuenta y los avisos | [Decisión 19](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 28 | Auditoría de coherencia | Se alinearon docs/01, docs/02, docs/03, docs/04, docs/06, CLAUDE.md, el README y los Gantt con las decisiones sobre la clasificación del host, el stack, los plazos y la baja de los avisos. Los escenarios de perfil siguen ahora la regla de docs/01, §2.1 (ocasional: de 15 a 90 días). | Resuelto (26-nov-2026) |
| 29 | Formato de la clasificación | [Decisión 20](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 30 | Estado de cada destinatario | [Decisiones 23 y 49](05-riesgos-y-pendientes.md#decisiones-tomadas) | Reemplazada |
| 31 | Servidor del PostgreSQL del plugin | [Decisión 24](05-riesgos-y-pendientes.md#decisiones-tomadas); falta el [pendiente 7](05-riesgos-y-pendientes.md#decisiones-pendientes) | Decidido; falta el país del VPS |
| 32 | Fechas del Gantt de implementación | [Decisión 25](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 33 | Campo que cambió, ausente del evento | [Decisión 26](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 34 | Rebote definitivo sin dónde guardarse | [Decisión 27](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 35 | Cuándo un aviso sensible pasa a `error` | [Decisión 28](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 36 | «Sistema de correo existente» y proveedor externo | [Decisión 29](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 37 | `ventana_id` sin definir | [Decisión 30](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 38 | Caducidad de los enlaces de baja y Preferencias | [Decisiones 31 y 35](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 39 | Umbral M del coleccionista | [Decisión 32](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 40 | Identificadores de `campo` | [Decisión 33](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 41 | Plazo de `preferencias_aviso` | [Decisión 34](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 42 | Enlace caducado | [Decisión 35](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 43 | Generación del token de los enlaces | [Decisión 36](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 44 | Caso del abuelo | [Decisión 37](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 45 | PHP mínimo | [Decisión 38](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 46 | Resumen para Conce en el repo | [Decisión 39](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 47 | Requisito para empezar a implementar | [Decisión 40](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 48 | Aceptación del familiar | [Decisión 41](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 49 | Familiar que es también afectada | [Decisión 42](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 50 | Avisos sensibles y suscripción al boletín | [Decisión 43](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 51 | A qué familiares se avisa | [Decisión 44](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 52 | Invitación a familiares | [Decisión 45](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 53 | Aviso sensible en `error` | [Decisión 46](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 54 | Idioma del boletín y de los avisos | [Decisión 47](05-riesgos-y-pendientes.md#decisiones-tomadas); falta el [pendiente 8](05-riesgos-y-pendientes.md#decisiones-pendientes) | Diferido |
| 55 | Varios titulares por árbol | [Decisión 48](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 56 | Tabla de destinatarios | [Decisión 49](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 57 | «Avisar a mi familia» con varios titulares | [Decisión 50](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 58 | Ráfagas de ediciones sensibles | [Decisión 51](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 59 | Abuso de la página de enlace nuevo | [Decisión 52](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 60 | Canal de la alerta por `error` | [Decisión 53](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 61 | Respaldo del PostgreSQL del plugin | [Decisión 54](05-riesgos-y-pendientes.md#decisiones-tomadas); falta el [pendiente 9](05-riesgos-y-pendientes.md#decisiones-pendientes) | Decidido; falta confirmar el respaldo |
| 62 | Estimación de LOC y Gantt de implementación | Se recalcularon con el alcance actual: Conce 1.770–2.460 y POS 1.150–1.600 (docs/02, §5); producción de Conce a mediados de agosto de 2027 (docs/gantt/conce-implementacion.md). Siguen siendo cifras orientativas. | Decidido (16-dic-2026) |
| 63 | Empezar el código sin cumplir la fila 47 | [Decisión 55](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 64 | Perfil de quien nunca inició sesión | [Decisión 56](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 65 | Inicio y hora de la ventana en Conce sin definir | [Decisión 57](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 66 | Personas de POS sin perfil | [Decisión 58](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 67 | Reintentos del envío de POS | [Decisión 59](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 68 | Novedades repetidas en la cola | [Decisión 60](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 69 | Reintentos por persona con una respuesta por evento | [Decisión 61](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |
| 70 | El nombre de algunos campos ya revela el dato | [Decisión 62](05-riesgos-y-pendientes.md#decisiones-tomadas) | Decidido |

## Notas
- Quedan abiertas: la 5 (falta su base legal), la 8 y la 15 (las valida Conce con el contrato), la 16 (cotejar con el texto oficial), la 54 (idioma, se decide al implementar), la 21 (falta el nombre del proveedor de correo y el país de sus servidores), la 31 (falta el país del VPS del host) y la 61 (falta confirmar el respaldo del VPS del host).
- Un supuesto no validado no es una decisión. Ver docs/05-riesgos-y-pendientes.md.
