# 00 · Inconsistencias detectadas y resolución

Registro de contradicciones encontradas durante el diseño, con la resolución propuesta y su estado. También es el historial de decisiones: las que se toman se añaden como filas.

| # | Tema | Resolución | Estado |
|---|---|---|---|
| 1 | Umbral N: ¿por usuario o por plataforma? | N es política de plataforma. El perfil solo elige la frecuencia dentro de ese límite. | Resuelto |
| 2 | Perfil vs. envío global en POS | En POS el perfil solo segmenta contenido (coleccionista o explorador). La fecha la fija la plataforma. | Resuelto (18-nov-2026) |
| 3 | Cola única vs. colas por usuario | Un core con una interfaz `ScheduleStrategy` y dos implementaciones: fecha fija (POS) y ventana por usuario (Conce). | Resuelto |
| 4 | Agrupación por familia: ¿reemplaza o es opcional? | Es un bloque dentro del correo personal. Nunca hay envío conjunto. | Resuelto |
| 5 | Caso "el abuelo informa a hijos y nietos" | Implica que un usuario dispara avisos hacia otros. Decidido (9-dic-2026): dentro del alcance, como aviso neutro a familiares con cuenta en su árbol, automático desde que el titular lo activa (opt-in previo), y cada familiar puede apagarlo desde sus Preferencias. Detalles de contrato y tablas: propuesta (docs/02). Base: consentimiento del familiar (fila 48); falta confirmarla con el texto oficial (docs/06, pregunta 12). | Decidido (9-dic-2026); falta confirmar la base |
| 6 | Destinatario del carril de notificaciones | Titular del árbol y persona afectada si tiene cuenta (decidido el 18-nov-2026). Ambos pueden apagar los avisos (filas 26 y 27). | Resuelto |
| 7 | Rol del submódulo de difamación | Identificado como `defamatory-content-review/` (18-nov-2026): revisa nombres y texto libre, y no guarda registros de personas. La regla de qué se notifica vive en el plugin. Decidido (20-nov-2026): el host guarda el resultado del revisor y lo pasa con el evento; el plugin no llama al revisor ni ve el valor del dato (docs/05, decisión 9). Si la clasificación no llega o viene incompleta, el evento se trata como sensible (fail-closed). | Resuelto |
| 8 | Contrato del carril de notificaciones | Propuesta de firmas en docs/02 (18-nov-2026). El adaptador es la única superficie de contacto. | Propuesta; la envía el usuario a Conce (decisión 11 de docs/05) |
| 9 | Zona horaria | Las ventanas se calculan en la zona del usuario. El cron evalúa cada hora en UTC. | Resuelto |
| 10 | Letra N usada para dos cosas | El máximo de envíos por ventana conserva N. El mínimo de títulos del perfil coleccionista pasa a M (a definir). | Resuelto (18-nov-2026) |
| 11 | Umbrales de perfil sin datos reales | Se implementan con los valores de docs/01 como supuesto, y se calibran con datos de uso. | Decidido (18-nov-2026) |
| 12 | Doble confirmación en el alta | Sí: doble confirmación por correo. | Decidido (18-nov-2026) |
| 13 | Ubicación del cron | En el VPS del host. | Decidido (18-nov-2026) |
| 14 | Stack | Lenguaje: PHP, igual que el resto del repo (18-nov-2026). Framework: ninguno, PHP plano con PDO. Base de datos: un PostgreSQL propio del plugin, una base por integración (26-nov-2026). | Decidido (26-nov-2026) |
| 15 | Lista de campos sensibles | Ampliada con salud, origen étnico o racial, creencias o religión, vida sexual u orientación, y opiniones políticas (20-nov-2026), a partir de PRIVACIDAD-Y-HONRA.md (Ley 19.628). Sigue [SUPUESTO] hasta validarla. | Ampliada; la valida Conce con el contrato (21-nov-2026) |
| 16 | Ley 21.719 aplicada al newsletter | Cruce con `CUMPLIMIENTO-LEY-21719.md`: el boletín no estaba en el registro de tratamientos. Ver docs/06. | Revisada; falta cotejar con el texto oficial |
| 17 | Versión mínima de PHP | PHP 8.3, igual que `cobros-ingresos-funnels/`. Falta confirmar que los VPS de Conce y POS lo tengan. | Decidido (9-dic-2026) |
| 18 | Contrato con Conce | La propuesta la envía el usuario a Conce con un resumen de una página. | Decidido (21-nov-2026) |
| 19 | Base del aviso sensible | Interés legítimo, con una ponderación documentada (decisión 12 de docs/05). Falta confirmarla con el texto oficial. | Decidido (25-nov-2026) |
| 20 | Arranque del boletín | Sin fecha por ahora; no se fija hasta cerrar docs/06. | Decidido (25-nov-2026) |
| 21 | Correo del boletín | Lo envía un proveedor externo, que va como encargado. Faltan su nombre y el país de sus servidores (docs/06, sección 3, punto 5). | Pendiente de datos |
| 22 | Plazos de conservación | `queue_item`: 30 días después del envío. `send_log` y `profile_snapshot`: 6 meses. `sensitive_event`: mientras exista la ficha. `subscriptions`: 6 meses desde la baja. Siguen como supuesto hasta cotejarlos con el texto oficial. | Decidido (25-nov-2026) |
| 23 | Aviso sensible y categorías especiales | El aviso no nombra el campo cuando es categoría especial: dice que hubo un cambio y enlaza a la ficha. | Decidido (25-nov-2026) |
| 24 | Personas vivas en el correo | El correo solo muestra apellidos que el titular ya ve en la ficha. | Decidido (25-nov-2026) |
| 25 | Criterio de bloqueo de docs/06 | Se mantienen las nueve obligaciones marcadas como bloqueantes. Es criterio del equipo, no de la ley. | Decidido (25-nov-2026) |
| 26 | Baja de los avisos sensibles | El titular y la persona afectada con cuenta pueden apagarlos desde sus Preferencias; el plugin registra el evento y no se lo envía a quien lo apagó. | Decidido (25-nov-2026) |
| 27 | Persona afectada con cuenta y los avisos | Puede apagarlos desde sus Preferencias, igual que el titular. | Decidido (25-nov-2026) |
| 28 | Auditoría de coherencia | Se alinearon docs/01, docs/02, docs/03, docs/04, docs/06, CLAUDE.md, el README y los Gantt con las decisiones sobre la clasificación del host, el stack, los plazos y la baja de los avisos. Los escenarios de perfil siguen ahora la regla de docs/01, §2.1 (ocasional: de 15 a 90 días). | Resuelto (26-nov-2026) |
| 29 | Formato de la clasificación | El host manda en `clasificacion` las categorías sensibles que detectó; el plugin las compara con su lista y decide si el aviso nombra el campo. Los identificadores son una propuesta (docs/02). | Decidido (26-nov-2026) |
| 30 | Estado de cada destinatario | `sensitive_event` guarda `estado_titular` y `estado_afectada` en la misma fila. Reemplazada el 10-dic-2026 por la fila 56. | Reemplazada (10-dic-2026) |
| 31 | Servidor del PostgreSQL del plugin | Corre en el VPS del host de cada plataforma, junto al cron, y comparte su país. Falta saber en qué país está ese VPS. | Decidido (26-nov-2026); falta el país del VPS |
| 32 | Fechas del Gantt de implementación | Se dejan como referencia orientativa, con la nota de que el arranque no tiene fecha firme. | Decidido (26-nov-2026) |
| 33 | Campo que cambió, ausente del evento | `EventoSensible` suma `campo` (identificador, sin valor), para comparar con la lista y nombrarlo solo si no es categoría especial. Identificadores: propuesta. | Decidido (2-dic-2026) |
| 34 | Rebote definitivo sin dónde guardarse | `subscriptions.status` suma `correo_invalido`; sin envíos hasta corregir el correo y volver a confirmar el alta (confirmado el 2-dic-2026). | Decidido (2-dic-2026) |
| 35 | Cuándo un aviso sensible pasa a `error` | Máximo 3 intentos, uno por ciclo del cron; los intentos se cuentan en `sensitive_event_destinatario` (fila 56). | Decidido (2-dic-2026) |
| 36 | «Sistema de correo existente» y proveedor externo | `MailSender` del host sigue siendo la superficie y envía por el proveedor externo. | Decidido (2-dic-2026) |
| 37 | `ventana_id` sin definir | Fecha UTC de inicio de la ventana en Conce; el mes en POS. | Decidido (2-dic-2026) |
| 38 | Caducidad de los enlaces de baja y Preferencias | Token que no se adivina y caduca a los 30 días, ambos. Un enlace caducado lleva a pedir uno nuevo con el correo (confirmado el 3-dic-2026). | Decidido (2-dic-2026) |
| 39 | Umbral M del coleccionista | M = 40 como valor inicial, a calibrar con datos de uso. | Decidido (2-dic-2026) |
| 40 | Identificadores de `campo` | `nombre_legal`, `fecha_nacimiento`, `fecha_defuncion`, `filiacion`, `adopcion`, `notas_biograficas` y `marcado_sensible`; Conce puede ajustarlos al validar el contrato. | Decidido (3-dic-2026) |
| 41 | Plazo de `preferencias_aviso` | Mientras exista la cuenta. | Decidido (3-dic-2026) |
| 42 | Enlace caducado | Página para pedir uno nuevo con el correo; misma respuesta exista o no el correo. | Decidido (3-dic-2026) |
| 43 | Generación del token de los enlaces | Aleatorio de 32 bytes; la base guarda el hash y la caducidad (`tokens_enlace`, propuesta; plazo: hasta que caduque). | Decidido (3-dic-2026) |
| 44 | Caso del abuelo | Dentro del alcance: aviso neutro a familiares con cuenta en su árbol, automático con opt-in previo del titular, apagable por cada familiar. El evento suma `familiares`; `sensitive_event_destinatario` y `preferencias_aviso.avisar_familia` son propuestas. | Decidido (9-dic-2026) |
| 45 | PHP mínimo | PHP 8.3. | Decidido (9-dic-2026) |
| 46 | Resumen para Conce en el repo | Se versiona como `docs/07-resumen-para-conce.md`; no es fuente de verdad, resume docs/02. | Decidido (9-dic-2026) |
| 47 | Requisito para empezar a implementar | Que Conce valide el contrato y la lista sensible, y que `docs/06` se coteje con el texto oficial de la Ley 21.719. El resto no bloquea el inicio. | Decidido (9-dic-2026) |
| 48 | Aceptación del familiar | Cada familiar acepta una vez, tras una invitación, antes de recibir avisos; puede retirar su aceptación. Base: su consentimiento. `familiares_aceptados` y la invitación por el adaptador: propuestas. | Decidido (9-dic-2026) |
| 49 | Familiar que es también afectada | Un solo aviso por persona y evento: el de titular o afectada. | Decidido (9-dic-2026) |
| 50 | Avisos sensibles y suscripción al boletín | Independientes: la baja del boletín no apaga los avisos. | Decidido (9-dic-2026) |
| 51 | A qué familiares se avisa | Por defecto todos los familiares con cuenta; el titular puede excluir a personas concretas. | Decidido (9-dic-2026) |
| 52 | Invitación a familiares | No caduca: queda `invitado` hasta que el familiar responda. | Decidido (10-dic-2026) |
| 53 | Aviso sensible en `error` | Alerta a quien administra la plataforma. | Decidido (10-dic-2026) |
| 54 | Idioma del boletín y de los avisos | Se decide al implementar. | Diferido (10-dic-2026) |
| 55 | Varios titulares por árbol | Todos reciben el aviso; el evento lleva `titulares: [user_id]`. | Decidido (10-dic-2026) |
| 56 | Tabla de destinatarios | `sensitive_event_destinatario(evento_id, user_id, rol, estado, intentos, notificado_at)`: propuesta; reemplaza las columnas `estado_*` e `intentos_*` y `sensitive_event_familiar`. | Decidido (10-dic-2026) |
| 57 | «Avisar a mi familia» con varios titulares | Cada titular lo activa y excluye por su cuenta; `familiares` lleva el `titular_id` de cada candidato. | Decidido (10-dic-2026) |
| 58 | Ráfagas de ediciones sensibles | Un aviso por campo y ficha cada 10 minutos y destinatario; las demás se registran y quedan `omitido`. Único freno del carril; valor inicial. | Decidido (10-dic-2026) |
| 59 | Abuso de la página de enlace nuevo | Máximo 3 solicitudes por correo al día; misma respuesta; el registro no guarda el correo en claro. | Decidido (10-dic-2026) |
| 60 | Canal de la alerta por `error` | Correo a una dirección de la plataforma que define cada integración. | Decidido (10-dic-2026) |
| 61 | Respaldo del PostgreSQL del plugin | Lo cubre el respaldo del VPS del host; falta confirmar qué hace. | Decidido (10-dic-2026); falta confirmar el respaldo |
| 62 | Estimación de LOC y Gantt de implementación | Se recalcularon con el alcance actual: Conce 1.770–2.460 y POS 1.150–1.600 (docs/02, §5); producción de Conce a mediados de agosto de 2027 (docs/gantt/conce-implementacion.md). Siguen siendo cifras orientativas. | Decidido (16-dic-2026) |
| 63 | Empezar el código sin cumplir la fila 47 | Excepción solo para cálculos puros: sin base de datos, sin correo y sin datos de personas (docs/05, decisión 55). | Decidido (23-dic-2026) |
| 64 | Perfil de quien nunca inició sesión | Latente (docs/01, §2.1). | Decidido (23-dic-2026) |
| 65 | Inicio y hora de la ventana en Conce sin definir | Cuenta desde el último envío o el alta, y vence a las 09:00 de la persona; nada sale de madrugada (docs/01, §7). | Decidido (23-dic-2026) |
| 66 | Personas de POS sin perfil | Entre 1 y 39 títulos, como explorador; sin colección ni actividad, solo el contenido general (docs/05, decisión 58). | Decidido (23-dic-2026) |
| 67 | Reintentos del envío de POS | Hasta que termine el día 15 en Santiago (docs/05, decisión 59). | Decidido (23-dic-2026) |
| 68 | Novedades repetidas en la cola | Sale una sola vez y las demás se retiran (docs/01, §3). | Decidido (23-dic-2026) |
| 69 | Reintentos por persona con una respuesta por evento | `emit` y `estado` responden por persona (docs/02, §2). | Propuesta (23-dic-2026) |
| 70 | El nombre de algunos campos ya revela el dato | El aviso no nombra `filiacion`, `adopcion` ni `marcado_sensible`, ni ningún campo si falta la clasificación (docs/01, §5). | Propuesta (23-dic-2026) |

## Notas
- Quedan abiertas: la 5 (falta su base legal), la 8 y la 15 (las valida Conce con el contrato), la 16 (cotejar con el texto oficial), la 54 (idioma, se decide al implementar), la 21 (falta el nombre del proveedor de correo y el país de sus servidores), la 31 (falta el país del VPS del host), la 61 (falta confirmar el respaldo del VPS del host), la 69 (la valida Conce con el contrato) y la 70 (campos que el aviso no nombra).
- Un supuesto no validado no es una decisión. Ver docs/05-riesgos-y-pendientes.md.
