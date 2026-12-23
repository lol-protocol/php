# Plugin de newsletter (Conce y Plataforma POS)

Plugin reutilizable. Se integra a una plataforma a la vez, de forma independiente.
Core común, con estrategias de programación distintas por plataforma.

## Estado
Documentación v0.1 (borrador). Del plugin solo están permitidos los cálculos puros (docs/05, decisión 55), en `plugin/`: hoy, el perfil y la ventana de envío de Conce y de POS, y la agrupación de novedades. En `src/` está el código que comprueba los documentos. Antes de empujar, `php bin/comprobar-docs.php` y `php pruebas/ejecutar.php` desde esta carpeta.
Hay decisiones pendientes (ver docs/05-riesgos-y-pendientes.md, sección "Decisiones pendientes").
Resumen de lo que falta, por prioridad: 02-PENDIENTES.md. Contexto corto para otra IA: 00-CONTEXTO_IA.md.

## Fuentes de verdad
- docs/01-politicas.md: si el código contradice este documento, gana el documento.
- docs/02-diseno-funcional.md
- docs/03-arquitectura.md
- docs/00-inconsistencias.md: historial de decisiones y su resolución.
- docs/05-riesgos-y-pendientes.md: decisiones tomadas, pendientes, riesgos y supuestos.
- docs/06-ley-21719.md: la Ley 21.719 aplicada al newsletter (no es asesoría legal).

## Reglas no negociables
- No hay vía urgente en el newsletter.
- Carril de notificaciones: llamada directa, tiempo real, sin cola ni agrupación. Solo Conce. Único freno: un aviso por campo y ficha cada 10 minutos (los demás cambios se registran).
- Clasificación de cambios sensibles: la entrega el host con el evento. El plugin no llama a `defamatory-content-review/` ni ve el valor del dato, y el revisor solo lee y no decide política.
- Fail-closed ante datos sensibles.
- Los logs no contienen valores de datos personales.
- Un envío por usuario y ventana (clave única en send_log).
- En POS el perfil solo segmenta contenido; nunca cambia la fecha de envío.
- En Conce la agrupación por familia es bloque opcional dentro del correo personal. Nunca hay envío conjunto.

## Supuestos [SUPUESTO]
Están marcados en docs/. No implementarlos como definitivos sin validación.

## Pendientes [PENDIENTE]
No implementar hasta que Conce valide el contrato y la lista sensible, y se cotejen docs/06 con el texto oficial (decidido el 9-dic-2026); lo demás no bloquea el inicio. Excepción (23-dic-2026): cálculos puros, sin base de datos, sin correo y sin datos de personas. Pendientes:
- Contrato del carril de notificaciones (propuesta en docs/02; la envía el usuario a Conce).
- Base legal del aviso a familiares: consentimiento del familiar, decidido; falta confirmar con el texto oficial que baste (docs/06, pregunta 12).
- Validación de la lista de campos sensibles, con el contrato (la valida Conce; docs/05, pendiente 3).
- Ley 21.719 aplicada al newsletter: cotejar docs/06 con el texto oficial (docs/05, pendiente 4).
- Encargado del correo: faltan el nombre del proveedor y el país de sus servidores (docs/06, sección 3, punto 5).
- Respaldo del VPS del host: confirmar qué hace y que cubra el PostgreSQL del plugin (docs/05, pendiente 9).
- País del VPS del host, donde corren el cron y el PostgreSQL del plugin (docs/05, pendiente 7).

Decididos (ver docs/05):
- 18-nov-2026: destinatarios, cron en el VPS del host, lenguaje PHP, doble confirmación y umbrales con valores iniciales.
- 20-nov-2026: el host entrega la clasificación con el evento, y la lista sensible incluye opiniones políticas.
- 25-nov-2026: base del aviso sensible (interés legítimo), arranque sin fecha, correo por proveedor externo, plazos de conservación, aviso que no nombra campos de categoría especial, correo con solo los apellidos que el titular ya ve, y baja de los avisos sensibles para el titular y la persona afectada con cuenta.
- 26-nov-2026: formato de la clasificación (el host manda las categorías detectadas), sin framework (PHP plano con PDO), PostgreSQL propio del plugin en el VPS del host, un estado por destinatario en `sensitive_event` y fechas del Gantt como referencia orientativa.
- 2-dic-2026: `campo` en el evento, estado `correo_invalido` tras un rebote definitivo, máximo 3 intentos para el aviso sensible y `MailSender` del host como correo, que envía por el proveedor externo, `ventana_id` como fecha de inicio de la ventana (mes en POS), enlaces con token de 30 días, M = 40 y reconfirmación del alta tras un correo inválido.
- 9-dic-2026: el caso del abuelo entra al alcance (aviso neutro a familiares con cuenta, opt-in del titular, apagable por cada familiar), PHP 8.3, el resumen para Conce se versiona como docs/07 y el requisito para empezar a implementar.
- 9-dic-2026 (segunda ronda): el familiar acepta una vez antes de recibir avisos, un solo aviso por persona y evento, avisos independientes del boletín y todos los familiares con cuenta por defecto, con exclusiones del titular.
- 10-dic-2026: varios titulares por árbol, tabla `sensitive_event_destinatario`, familia activada por cada titular, invitación que no caduca, alerta al administrador por un aviso en `error`; el idioma queda para la implementación.
- 10-dic-2026 (segunda ronda): freno de 10 minutos contra ráfagas de avisos, máximo 3 enlaces nuevos por correo al día, alerta por correo y respaldo a cargo del VPS del host.
- 3-dic-2026: identificadores de `campo`, plazo de `preferencias_aviso` (mientras exista la cuenta), página para pedir un enlace nuevo cuando caduca y token aleatorio con hash (`tokens_enlace`, propuesta).
- 23-dic-2026: excepción para implementar cálculos puros antes de cumplir el requisito de inicio, perfil latente para quien nunca inició sesión, boletín de Conce a las 09:00 de la persona, nunca de madrugada, una novedad repetida sale una sola vez, y en POS, explorador con 1 a 39 títulos, sin perfil quien no tiene colección ni actividad, y reintentos solo el día 15. En el carril de notificaciones, `emit` responde por persona, y el aviso no nombra filiación, adopción ni campos marcados como sensibles.

## Stack
Lenguaje: PHP 8.3 (decidido el 9-dic-2026), igual que el resto del repo, plano y con PDO, sin framework. Base de datos: un PostgreSQL propio del plugin, una base por integración, en el VPS del host (decidido el 26-nov-2026). Falta confirmar que los VPS tengan PHP 8.3.
