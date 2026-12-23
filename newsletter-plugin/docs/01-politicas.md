# 01 · Especificación de políticas (v0.1, borrador)

Este documento fija las reglas. Si el código contradice este documento, gana el documento.

Convención: lo marcado como **[SUPUESTO]** debe validarse antes de implementar. Lo marcado como **[PROPUESTA]** aún no tiene decisión. Excepción: los umbrales de perfil se implementan con sus valores iniciales (decidido el 18-nov-2026; docs/05, decisión 5).

---

## 1. Política por plataforma

| Aspecto | POS | Conce |
|---|---|---|
| Modo de programación | Fecha fija: día 15 de cada mes | Ventana por usuario |
| Intervalo mínimo entre envíos | 1 mes | 7 días |
| Umbral N (máx. envíos por ventana) | 1 | 1 |
| Intervalo efectivo | Fijo | max(intervalo del perfil, intervalo mínimo) |
| Agrupación | Todo el contenido del mes en un correo | Todo lo pendiente en un correo |
| El perfil influye en | Solo contenido | Frecuencia y contenido |
| Carril de notificaciones | No aplica | Sí, en tiempo real |
| Vía urgente | No existe | No existe en el newsletter |

El umbral N es política de plataforma. No se configura por usuario.

---

## 2. Perfiles

### 2.1 Conce (frecuencia)

**[SUPUESTO]** Valores iniciales: se implementan así (decidido el 18-nov-2026) y se calibran con datos de uso.

| Perfil | Regla (último login) | Intervalo |
|---|---|---|
| Activo | Hasta 14 días | 7 días |
| Ocasional | Entre 15 y 90 días | 14 días |
| Latente | Más de 90 días | 30 días |

Quien nunca inició sesión es latente (decidido el 23-dic-2026).

Señales de contenido que **no** cambian la frecuencia: cantidad de apellidos distintos, tamaño del árbol y ramas con novedades.

### 2.2 POS (contenido)

El perfil no cambia la fecha de envío: solo segmenta el contenido (decidido el 18-nov-2026).

- **Coleccionista:** tiene colección propia con al menos M títulos guardados. **[SUPUESTO]** Valor inicial: M = 40 (decidido el 2-dic-2026), a calibrar con datos de uso. Recibe bloque de estadísticas de su colección.
- **Explorador:** con menos de M títulos guardados, o sin colección propia pero con etiquetados o lecturas. Recibe recomendaciones de autores similares.
- **Sin perfil:** sin colección ni actividad. Recibe solo el contenido general, sin bloque de perfil (decidido el 23-dic-2026; docs/05, decisión 58).

---

## 3. Cola y agrupación

- Cada contenido nuevo se encola con su ventana objetivo.
- Al vencer la ventana del usuario sale un solo correo con todo lo pendiente.
- Si no hay contenido, no se envía nada.
- Si la misma novedad está encolada más de una vez, sale una sola vez y las repetidas se retiran de la cola (decidido el 23-dic-2026).
- No existe vía urgente en el newsletter.
- Si un contenido deja de ser válido antes del envío (por ejemplo, el apellido se elimina del árbol), se retira de la cola.
- Un cambio de perfil no altera los ítems ya encolados. Aplica desde la siguiente ventana.

---

## 4. Suscripción

- Alta por opt-in explícito con doble confirmación por correo (decidido el 18-nov-2026).
- Baja en un clic desde cualquier correo, con efecto inmediato. Los enlaces de baja y de Preferencias llevan un token que no se adivina y caduca a los 30 días (decidido el 2-dic-2026). Un enlace caducado no da de baja: lleva a una página donde se pide uno nuevo con el correo, y la respuesta es la misma exista o no el correo (decidido el 3-dic-2026). Máximo 3 solicitudes por correo al día: pasado el tope sigue respondiendo lo mismo pero no envía, y el registro no guarda el correo en claro (decidido el 10-dic-2026). El token es aleatorio (32 bytes) y la base guarda solo su hash y la fecha de caducidad; se puede revocar un enlace (decidido el 3-dic-2026). Se eliminan los ítems pendientes de ese usuario en esa plataforma.
- Sin suscripción activa no hay newsletter, aunque existan novedades. Los avisos sensibles del carril de notificaciones son independientes de esta suscripción (§5).
- La desuscripción es siempre por plataforma. No hay conflicto, porque no hay integración simultánea.

---

## 5. Carril de notificaciones (solo Conce)

- **Alcance:** cambios en campos sensibles de una persona del árbol.
  **[SUPUESTO]** Lista de campos: nombre legal, fechas de nacimiento y defunción, filiación, adopción, notas biográficas, cualquier campo marcado como sensible, y las categorías salud, origen étnico o racial, creencias o religión, vida sexual u orientación, y opiniones políticas (ampliada el 18-nov-2026, y con opiniones políticas el 20-nov-2026, a partir de PRIVACIDAD-Y-HONRA.md). Falta validarla: la valida Conce junto con el contrato del carril (21-nov-2026).
- **Campo:** el evento trae el identificador del campo que cambió, sin su valor, y el plugin lo compara con esta lista (decidido el 2-dic-2026; docs/02, §2). Identificadores: `nombre_legal`, `fecha_nacimiento`, `fecha_defuncion`, `filiacion`, `adopcion`, `notas_biograficas` y `marcado_sensible` (cualquier otro campo que el host marque), decididos el 3-dic-2026.
- **Clasificación:** el host revisa el texto del cambio con `defamatory-content-review/` y pasa el resultado con el evento (decidido el 20-nov-2026). El plugin no llama al revisor, no ve el valor del dato y decide si notifica.
- **Destinatarios:** los titulares del árbol (puede haber varios, decidido el 10-dic-2026) y la persona afectada si tiene cuenta (decidido el 18-nov-2026). Los titulares y la persona afectada con cuenta pueden apagar los avisos que reciben, cada uno desde sus Preferencias (decidido el 25-nov-2026).
- **Aviso a familiares:** si un titular lo activa, los familiares con cuenta en su árbol pueden recibir el mismo aviso neutro (decidido el 9-dic-2026). Cada familiar debe aceptar una vez, tras una invitación, antes de recibir avisos; sin aceptación no recibe ninguno. Base: el consentimiento del familiar. Puede apagarlos o retirar su aceptación desde sus Preferencias, como el titular y la persona afectada. Por defecto se avisa a todos los familiares con cuenta, y el titular puede excluir a personas concretas (decidido el 9-dic-2026). Con varios titulares, cada uno activa y excluye por su cuenta, y el familiar acepta la invitación de cada titular por separado (decidido el 10-dic-2026). La invitación no caduca. Quien ya es titular o persona afectada del mismo evento recibe un solo aviso, el de ese rol. El host resuelve quiénes son los familiares candidatos; el plugin no escribe a quien no tiene cuenta ni a quien no aceptó. La activación se guarda en `preferencias_aviso.avisar_familia` y la aceptación en `familiares_aceptados` (ambos **[PROPUESTA]**, docs/02, §3). La invitación sale por el mismo adaptador de notificaciones **[PROPUESTA]**.
- **Independencia del boletín:** los avisos sensibles no dependen de estar suscrito al boletín. La baja del boletín no los apaga; solo lo hace el apagado desde Preferencias (decidido el 9-dic-2026).
- **Base:** interés legítimo, con una ponderación documentada (decidido el 25-nov-2026). Falta confirmar con el texto oficial que la ley acepte esta base (docs/06).
- **Fail-closed:** si la clasificación no llega o viene incompleta, el evento se trata como sensible.
- **Tiempo real:** no pasa por cola, ventana, umbral ni agrupación. Un solo freno contra ráfagas: si el mismo campo de la misma ficha cambia varias veces, el plugin registra todas las ediciones pero avisa a cada destinatario una vez cada 10 minutos; las demás quedan `omitido` (decidido el 10-dic-2026). **[SUPUESTO]** Los 10 minutos son un valor inicial, a calibrar.
- **Contenido neutral:** el aviso indica que hubo un cambio y enlaza a la ficha. No reproduce el valor del dato, y no nombra el campo si es categoría especial (decidido el 25-nov-2026). Tampoco si es `filiacion`, `adopcion` o `marcado_sensible`, ni si falta la clasificación (decidido el 23-dic-2026; docs/05, decisión 62).
- **Categoría especial:** el host manda en `clasificacion` las categorías sensibles que detectó. El plugin las compara con su lista; si coincide alguna, el aviso no nombra el campo (decidido el 26-nov-2026).
- **Trazabilidad:** cada evento se registra antes de llamar al carril. Si un destinatario apagó los avisos, el evento se registra y no se le envía a él.

---

## 6. Privacidad en el correo

- El newsletter muestra apellidos y conteos, nunca nombres de terceros ni datos sensibles.
- El bloque familiar muestra apellidos compartidos y conteos, sin identificar personas.
- El correo solo muestra apellidos que el titular ya ve en la ficha (decidido el 25-nov-2026).

---

## 7. Zona horaria

- Las ventanas se calculan en la zona horaria de su suscripción (`subscriptions.zona_horaria`, docs/02, §3).
- Conce: la ventana cuenta desde el último envío o, si no hubo ninguno, desde la confirmación del alta. Vence a las 09:00, hora de la persona, del día que toca según su intervalo, contado en días de calendario. Si venció sin novedades, la primera que llegue sale enseguida, salvo entre las 00:00 y las 09:00 de la persona, que espera a las 09:00 (decidido el 23-dic-2026; docs/05, decisión 57).
- El cron corre cada hora en UTC y evalúa qué ventanas vencieron.
- POS: envío el día 15 a las 09:00, hora de Santiago. Se reintenta hasta que termina ese día; quien no lo recibe espera al mes siguiente (decidido el 23-dic-2026; docs/05, decisión 59). **[SUPUESTO]** No hay fecha firme para el primer envío (decidido el 18-nov-2026).

---

## 8. Idempotencia y no envío

- Un envío por usuario y por ventana. La clave única (usuario, ventana) está en `send_log`.
- Volver a ejecutar el cron no duplica envíos.
- Los rebotes definitivos no se reintentan y la suscripción pasa a `correo_invalido` (decidido el 2-dic-2026). No recibe envíos hasta que la persona corrija su correo en el host y vuelva a confirmar el alta con doble confirmación (decidido el 2-dic-2026).

---

## 9. Manejo de errores

- **Correo falla:** reintento en el siguiente ciclo, máximo 3 intentos. **[SUPUESTO]**
- **Proveedor de contenido falla:** no encola ni envía, y registra el error.
- **Notificación falla:** el estado del destinatario que falló queda `pendiente` en `sensitive_event_destinatario` y se reintenta en el cron, máximo 3 intentos; al tercer fallo queda `error` y se alerta por correo a una dirección de la plataforma que define cada integración; la alerta lleva el id del evento y no valores de datos (decidido el 2-dic y el 10-dic-2026).
- **Clasificación ausente o incompleta:** fail-closed según la sección 5.

---

## 10. Conservación de datos

**[SUPUESTO]** Plazos decididos el 25-nov-2026; falta cotejarlos con el texto oficial de la ley (docs/06).

| Tabla | Plazo |
|---|---|
| `queue_item` | 30 días después del envío |
| `send_log` y `profile_snapshot` | 6 meses |
| `sensitive_event` | Mientras exista la ficha; se borra con ella |
| `subscriptions` | 6 meses desde la baja |
| `preferencias_aviso` | Mientras exista la cuenta (decidido el 3-dic-2026) |
| `familiares_aceptados` | **[PROPUESTA]** Mientras exista la cuenta del titular, o hasta que el familiar retire su aceptación |
| `sensitive_event_destinatario` | **[PROPUESTA]** Mientras exista la ficha, igual que `sensitive_event` |
| `tokens_enlace` | **[PROPUESTA]** Hasta que caduque (30 días) |
