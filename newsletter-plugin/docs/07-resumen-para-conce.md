> Resumen derivado de docs/02 para enviar a Conce. No es fuente de verdad: si difiere de docs/02, gana docs/02. Hay que regenerarlo cuando cambie el contrato.

# Propuesta de contrato: carril de notificaciones del newsletter

**Qué es.** Un plugin de boletín reutilizable para Conce y Plataforma POS. Además del boletín periódico de novedades del árbol, avisa en tiempo real cuando cambia un campo sensible de una persona del árbol. Este resumen cubre la parte que Conce tiene que validar.

**Lo que proponemos (interfaz del adaptador de notificaciones).**

- `NotificationAdapter.emit(evento: EventoSensible) -> ack | error`: entrega el aviso.
- `NotificationAdapter.estado(evento_id) -> pendiente | entregado | error`: dice si un aviso ya salió, para no duplicarlo al reintentar.
- `EventoSensible = { id, arbol_id, ref_registro, campo, tipo_cambio, clasificacion: [categoria], titulares: [user_id], afectada_id | null, familiares: [{user_id, titular_id}], detectado_at }`. Un árbol puede tener varios titulares. `afectada_id` en `null` significa que no hay persona afectada con cuenta o que apagó los avisos; el plugin quita de `titulares` a quien los apagó.
- `familiares` son los familiares candidatos con cuenta de los titulares que activaron «avisar a mi familia», cada uno con el `titular_id` de quien lo avisa. La arma el host (conoce el árbol): todos los familiares con cuenta menos los que ese titular excluyó; queda vacía si ningún titular lo activó. El plugin quita de la lista a quien no aceptó la invitación de ese titular, a quien apagó los avisos y a quien ya es titular o afectada del mismo evento (un aviso por persona).
- `campo` es el identificador del campo que cambió, nunca su valor. Identificadores propuestos: `nombre_legal`, `fecha_nacimiento`, `fecha_defuncion`, `filiacion`, `adopcion`, `notas_biograficas` y `marcado_sensible` (cualquier otro campo que el host marque).
- `clasificacion` es la lista de categorías sensibles que el revisor del host detectó en el cambio; queda vacía si no detectó ninguna. Identificadores propuestos: `salud`, `origen_etnico`, `creencias`, `vida_sexual` y `opinion_politica`. El revisor etiqueta cada coincidencia como «dato sensible (…)»; el host las traduce, y el suicidio se informa como `salud`.

**Reglas que el adaptador debe respetar.**

1. El aviso no lleva el valor del dato. Tampoco nombra el campo cuando `clasificacion` trae alguna categoría sensible (salud, origen étnico o racial, creencias o religión, vida sexual u orientación, u opiniones políticas).
2. `id` es la clave de idempotencia: un reintento no duplica el aviso.
3. Destinatarios: los titulares del árbol y la persona afectada si tiene cuenta. Cada uno puede apagar los avisos desde sus Preferencias, y el plugin no se los envía. Los familiares solo reciben avisos si aceptaron una invitación, y pueden apagarlos o retirar su aceptación. Si no queda ningún destinatario, registra el evento y no llama al adaptador.
4. Freno de ráfagas: si el mismo campo de la misma ficha cambia varias veces, el plugin llama al adaptador una vez cada 10 minutos por destinatario; las demás ediciones se registran y no llegan al adaptador.
5. Reintentos: si `emit` falla, el plugin lo reintenta en el siguiente ciclo horario, hasta 3 intentos por destinatario; al tercer fallo el estado de ese destinatario queda `error`.
6. Si la clasificación no llega o viene incompleta, el evento se trata como sensible (fail-closed).
7. La clasificación la produce la plataforma con su revisor de textos (`defamatory-content-review/`). El plugin no la calcula ni ve el valor del dato.

**Lo que necesitamos de Conce.**

1. Confirmar o corregir las firmas y los nombres de arriba, incluidos los identificadores de `campo` y de `clasificacion`.
2. Confirmar el canal de entrega, los reintentos (3 intentos) y si ya existe un registro de avisos que podamos reutilizar.
3. Validar la lista de campos sensibles: nombre legal, fechas de nacimiento y defunción, filiación, adopción, notas biográficas, salud, origen étnico o racial, creencias o religión, vida sexual u orientación, opiniones políticas, y cualquier campo marcado como sensible.
4. Confirmar qué datos recibe el revisor, quién lo llama y si puede informar las categorías con los identificadores propuestos.
5. Decir en qué país está el servidor del host y quién envía el correo. Ya decidimos que el correo sale por `MailSender` del host a través de un proveedor externo; falta su nombre y el país de sus servidores. Esto afecta a la Ley 21.719.
6. Decir si la preferencia de avisos sensibles (apagar o encender) vive en Conce o en el plugin. El plugin guarda sus tablas en un PostgreSQL propio, que corre en el VPS del host, incluida `preferencias_aviso`; avisen si Conce prefiere guardar esa preferencia en su plataforma.
7. Los enlaces de baja y de Preferencias de los correos llevan un token aleatorio que caduca a los 30 días; el plugin guarda solo su hash. Avisen si Conce ya tiene un mecanismo equivalente que prefieran reutilizar.
8. Confirmar que el host puede entregar la lista `familiares` y decir dónde vive la activación de «avisar a mi familia» (en Conce o en el plugin, igual que la preferencia del punto 6). Proponemos que la invitación al familiar salga por el mismo adaptador de notificaciones, como otro tipo de mensaje: confirmen si es posible.

**Caso del abuelo (decidido el 9-dic-2026).** Cada titular que activa «avisar a mi familia» avisa a sus familiares: cada familiar con cuenta recibe una invitación (que no caduca) y, solo si acepta, el mismo aviso neutro; puede apagarlo o retirar su aceptación desde sus Preferencias. Base: el consentimiento del familiar; falta confirmarla con el texto oficial (Ley 21.719). Los avisos sensibles no dependen de estar suscrito al boletín.

Referencias: carpeta `newsletter-plugin/` del repositorio `lol-protocol/php`, docs/02 (propuesta de contrato) y docs/06 (Ley 21.719). Fecha: 21-nov-2026, actualizado el 10-dic-2026 (segunda ronda).
