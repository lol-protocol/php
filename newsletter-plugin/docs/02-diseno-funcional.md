# 02 · Diseño funcional interno

Describe qué hace el plugin con firmas que no dependen del lenguaje (el lenguaje es PHP; ver docs/05). Las reglas están en docs/01-politicas.md.

---

## 1. Componentes

- **Suscripciones:** alta, baja y estado.
- **Resolutor de perfil:** calcula el perfil desde datos actuales (Conce y segmentación en POS).
- **Políticas:** `ScheduleStrategy` y umbral N.
- **ContentProvider:** interfaz con dos implementaciones, una por plataforma.
- **Cola de newsletter** y **agrupación**.
- **Renderizador** de plantilla por segmento.
- **Adaptador de correo:** `MailSender` del host, que envía por el proveedor externo, el encargado (decidido el 2-dic-2026).
- **Regla sensible** y **adaptador de notificaciones** (solo Conce).
- **Preferencias de aviso** (solo Conce): guardan si cada destinatario apagó los avisos sensibles y si cada titular activó el aviso a sus familiares.
- **Recepción de la clasificación de cambios sensibles**, que el host entrega con el evento. El submódulo `defamatory-content-review/` no se consulta desde el plugin.
- **Scheduler:** cron horario (UTC) en ambas plataformas. En Conce evalúa las ventanas de cada usuario; en POS solo envía el día 15 a las 09:00, hora de Santiago (docs/01, §7).
- **Registro** de envíos y eventos.

---

## 2. Interfaces mínimas

```
ContentProvider.collect(usuario, desde) -> [ContentItem]
ScheduleStrategy.intervalo(perfil) -> duración
ScheduleStrategy.vencida(usuario, ahora) -> bool
MailSender.send(destinatario, asunto, html, texto)
```

**Nota (18-nov-2026):** el submódulo es `defamatory-content-review/`. Su API pública revisa nombres y texto libre (`DefamatoryContentReviewer::validateName`, `ChatLineReviewer::review`). No consulta registros, así que `consultar(ref_registro)` no existe tal cual. **Decidido (20-nov-2026):** el host guarda el resultado del revisor y lo pasa con el evento (`EventoSensible.clasificacion`). El plugin no llama al revisor ni ve el valor del dato.

**Propuesta de contrato del carril de notificaciones** [PROPUESTA, la valida Conce]:

```
NotificationAdapter.emit(evento: EventoSensible) -> [{user_id, ack | error}]
NotificationAdapter.estado(evento_id, user_id) -> pendiente | entregado | error
EventoSensible = { id, arbol_id, ref_registro, campo, tipo_cambio, clasificacion: [categoria], titulares: [user_id], afectada_id | null, familiares: [{user_id, titular_id}], detectado_at }
```

La clave de idempotencia es la pareja (`id`, `user_id`): `emit` responde por persona, y un reintento del cron lleva solo a quienes fallaron, así que no duplica el aviso a los demás (decidido el 23-dic-2026; docs/05, decisión 61). El evento no lleva valores del dato (docs/01, sección 5), y el aviso no nombra el campo cuando es de categoría especial (decidido el 25-nov-2026). Tampoco lo nombra si `campo` es `filiacion`, `adopcion` o `marcado_sensible`, ni si la clasificación falta o viene incompleta (decidido el 23-dic-2026; docs/05, decisión 62). Un árbol puede tener varios titulares (decidido el 10-dic-2026). Si un destinatario apagó los avisos desde Preferencias, el plugin lo quita de `titulares` (o deja `afectada_id` en `null`) y el aviso no se le envía; si no queda ningún destinatario, registra el evento y no llama al adaptador (decidido el 25-nov-2026).

`familiares` son los familiares candidatos con cuenta de los titulares que activaron «avisar a mi familia», cada uno con el `titular_id` de quien lo avisa (decidido el 9 y el 10-dic-2026). La arma el host, con todos los familiares con cuenta menos los que ese titular excluyó, y queda vacía si ningún titular lo activó. Cada titular activa y excluye por su cuenta. El plugin quita de la lista a quien no aceptó la invitación de ese titular, a quien apagó los avisos desde sus Preferencias y a quien ya es titular o persona afectada del mismo evento (un aviso por persona). Es **[PROPUESTA]** como campo del contrato, y la valida Conce.

`campo` es el identificador del campo que cambió (por ejemplo `fecha_nacimiento`), nunca su valor (decidido el 2-dic-2026). El plugin lo compara con su lista de campos sensibles (docs/01, §5) y lo nombra en el aviso solo si no es categoría especial. Los identificadores son `nombre_legal`, `fecha_nacimiento`, `fecha_defuncion`, `filiacion`, `adopcion`, `notas_biograficas` y `marcado_sensible`, este último para cualquier otro campo que el host marque (decidido el 3-dic-2026). Conce puede ajustarlos al validar el contrato.

`clasificacion` es la lista de categorías sensibles que el revisor del host detectó en el cambio; queda vacía si no detectó ninguna (decidido el 26-nov-2026). **[PROPUESTA]** Identificadores: `salud`, `origen_etnico`, `creencias`, `vida_sexual` y `opinion_politica`. El revisor etiqueta cada coincidencia como «dato sensible (…)»; el host las traduce, y el suicidio se informa como `salud`. El plugin las compara con su lista (docs/01, §5): si coincide alguna, el aviso no nombra el campo. Si `clasificacion` falta o viene incompleta, el evento se trata como sensible.

---

## 3. Modelo de datos

Almacenamiento propio por integración, en un PostgreSQL propio del plugin, que corre en el VPS del host (decidido el 26-nov-2026). Ninguna tabla es compartida entre plataformas.

- `subscriptions(user_id, status, zona_horaria, opt_in_at, baja_at)`: `status` toma `pendiente_de_confirmar`, `activa`, `baja` o `correo_invalido` (rebote definitivo, decidido el 2-dic-2026), y `opt_in_at` es el momento de la confirmación (doble confirmación, docs/01, §4) **[PROPUESTA]**
- `profile_snapshot(user_id, calculado_at, perfil, señales)`
- `queue_item(id, user_id, ref_contenido, creado_at, estado)`
- `send_log(user_id, ventana_id, enviado_at, estado)`, con clave única (user_id, ventana_id). `ventana_id` es la fecha UTC de inicio de la ventana en Conce y el mes (`2027-01`) en POS (decidido el 2-dic-2026)
- `sensitive_event(id, ref_registro, campo, tipo_cambio, clasificacion, detectado_at)`, solo en Conce.
- `sensitive_event_destinatario(evento_id, user_id, rol, estado, intentos, notificado_at)`, solo en Conce **[PROPUESTA]** (decidido el 10-dic-2026; reemplaza las columnas `estado_*` y `intentos_*` de `sensitive_event`, y la tabla `sensitive_event_familiar`): un registro por persona y evento, con clave (evento_id, user_id). `rol` toma `titular`, `afectada` o `familiar`; si alguien tiene dos roles, queda el primero de esa lista. `estado` toma `pendiente`, `enviado`, `omitido` (el destinatario apagó los avisos o no existe, o ya recibió un aviso del mismo campo y ficha en los últimos 10 minutos) o `error`, que llega tras 3 intentos fallidos contados en `intentos`.
- `preferencias_aviso(user_id, avisos_sensibles, avisar_familia, actualizado_at)`, solo en Conce **[PROPUESTA]**: guarda si cada destinatario (titular o persona afectada con cuenta) apagó los avisos sensibles (decidido el 25-nov-2026; la tabla es una propuesta, y su plazo, mientras exista la cuenta, se decidió el 3-dic-2026)
- `familiares_aceptados(titular_id, familiar_id, estado, actualizado_at)`, solo en Conce **[PROPUESTA]**: `estado` toma `invitado`, `aceptado`, `rechazado`, `retirado` (el familiar retiró su aceptación) o `excluido` (el titular lo quitó). Solo `aceptado` recibe avisos (decidido el 9-dic-2026). La invitación no caduca: queda `invitado` hasta que el familiar responda (decidido el 10-dic-2026). Cada titular tiene sus propios registros.
- `tokens_enlace(token_hash, user_id, tipo, caduca_at)` **[PROPUESTA]**: `tipo` es `baja` o `preferencias`. El token es aleatorio (32 bytes) y solo se guarda su hash; caduca a los 30 días y se puede revocar (decidido el 3-dic-2026)

---

## 4. Casos de uso

- **Suscribirse:** opt-in con doble confirmación por correo, zona horaria y alta en `subscriptions`.
- **Darse de baja:** estado a baja y borrado de ítems pendientes.
- **Calcular perfil:** snapshot y cálculo del intervalo efectivo.
- **Acumular contenido:** el proveedor encola novedades.
- **Enviar ventana:** si hay ítems y la ventana venció, se arma y envía el correo.
- **Invitar a un familiar:** cuando el titular activa el aviso a su familia, cada familiar con cuenta recibe una invitación por el adaptador de notificaciones **[PROPUESTA]** y queda `invitado` hasta que acepte o rechace.
- **Detectar cambio sensible:** registro, evaluación y, si corresponde, notificación a cada destinatario que no haya apagado los avisos: titulares, persona afectada y, si un titular lo activó, sus familiares con cuenta que aceptaron. Es independiente de la suscripción al boletín.

---

## 5. Estimación de LOC (productivas, sin pruebas)

| Componente | Conce | POS |
|---|---|---|
| Core: suscripciones, cola, agrupación, cron, renderizador, registro | 600–800 | 600–800 |
| ScheduleStrategy (ventana por usuario / fecha fija) | 120–160 | 60–90 |
| Perfiles y segmentación | 120–180 | 60–90 |
| ContentProvider de la plataforma | 200–280 | 200–280 |
| Adaptador de correo | 80–120 | 80–120 |
| Tokens de enlace: baja, Preferencias y «pedir enlace nuevo» con su límite diario | 150–220 | 150–220 |
| Regla sensible, adaptador de notificaciones, reintentos y alerta por correo | 250–350 | — |
| Destinatarios: titulares, afectada y familiares (preferencias, invitación, exclusiones, freno de 10 minutos) | 250–350 | — |
| **Total** | **1.770–2.460** | **1.150–1.600** |

- Las pruebas suman entre 35 % y 45 % adicional, no incluido.
- El core es el mismo código para ambas plataformas. Solo cambian las estrategias y los proveedores.
- Recalculado el 16-dic-2026 (antes: 1.270–1.760 y 1.000–1.380): suman tokens de enlace, varios titulares, familiares, reintentos y alertas.
- Cifras orientativas. Dependen del stack: PHP plano con PDO y un PostgreSQL propio del plugin (docs/05, decisiones 21 y 22).
