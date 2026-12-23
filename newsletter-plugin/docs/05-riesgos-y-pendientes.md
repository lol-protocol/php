# 05 · Riesgos, supuestos y pendientes

## Decisiones tomadas

Esta es la única lista de decisiones. Los problemas que las originaron están en docs/00-inconsistencias.md, que enlaza aquí.

1. **Destinatarios del carril de notificaciones** (18-nov-2026): los titulares del árbol (puede haber varios, decisión 48) y la persona afectada si tiene cuenta. Todos pueden apagar los avisos (decisión 19).
2. **Cron** (18-nov-2026): en el VPS del host.
3. **Lenguaje** (18-nov-2026): PHP, igual que el resto del repo (versión: decisión 38). Framework y base de datos: decisiones 21 y 22.
4. **Doble confirmación en el alta** (18-nov-2026): sí.
5. **Umbrales de perfil** (18-nov-2026): se implementan con los valores de docs/01 como supuesto, y se calibran con datos de uso.
6. **Campos sensibles** (18-nov-2026, ampliada el 20-nov-2026): la lista se amplía con salud, origen étnico o racial, creencias o religión, vida sexual u orientación, y opiniones políticas, a partir de `PRIVACIDAD-Y-HONRA.md` (Ley 19.628). Falta validarla.
7. **Letra N** (18-nov-2026): el máximo de envíos por ventana conserva N; el mínimo de títulos del perfil coleccionista pasa a M.
8. **POS** (18-nov-2026): el perfil solo segmenta contenido; la fecha la fija la plataforma. El primer envío no tiene fecha firme.
9. **Clasificación de cambios sensibles** (20-nov-2026): el host guarda el resultado de `defamatory-content-review/` y lo pasa con el evento. El plugin no llama al revisor ni ve el valor del dato. Si la clasificación no llega o viene incompleta, el evento se trata como sensible (docs/01, §5).
10. **Validación de la lista sensible** (21-nov-2026): la valida Conce junto con el contrato del carril.
11. **Contrato del carril** (21-nov-2026): lo envía el usuario a Conce, con un resumen de una página.
12. **Base del aviso sensible** (25-nov-2026): interés legítimo, con una ponderación documentada. Falta confirmar con el texto oficial que la ley acepte esa base para este caso.
13. **Arranque del boletín** (25-nov-2026): sin fecha por ahora. No se fija hasta cerrar docs/06.
14. **Correo** (25-nov-2026): lo envía un proveedor externo, que va como encargado. Falta su nombre y el país de sus servidores.
15. **Plazos de conservación** (25-nov-2026): `queue_item`, 30 días después del envío; `send_log` y `profile_snapshot`, 6 meses; `sensitive_event`, mientras exista la ficha; `subscriptions`, 6 meses desde la baja. Siguen como supuesto hasta cotejarlos con el texto oficial.
16. **Aviso sensible y categorías especiales** (25-nov-2026): el aviso no nombra el campo cuando es categoría especial; dice que hubo un cambio y enlaza a la ficha.
17. **Personas vivas en el correo** (25-nov-2026): el correo solo muestra apellidos que el titular ya ve en la ficha.
18. **Criterio de bloqueo de docs/06** (25-nov-2026): se mantienen las nueve obligaciones marcadas como bloqueantes. Es criterio del equipo, no de la ley.
19. **Baja de los avisos sensibles** (25-nov-2026): los titulares y la persona afectada con cuenta pueden apagarlos, cada uno desde sus Preferencias. El plugin registra el evento y no se lo envía a quien lo apagó.
20. **Formato de la clasificación** (26-nov-2026): el host manda en `clasificacion` las categorías sensibles que detectó; el plugin las compara con su lista y, si coincide alguna, el aviso no nombra el campo. Los identificadores son una propuesta (docs/02).
21. **Framework** (26-nov-2026): ninguno; PHP plano con PDO, como el resto del repo.
22. **Base de datos** (26-nov-2026): un PostgreSQL propio del plugin, una base por integración (docs/02, §3).
23. **Estado por destinatario** (26-nov-2026): `sensitive_event` guarda `estado_titular` y `estado_afectada` en la misma fila. Reemplazada el 10-dic-2026 por la decisión 49.
24. **Servidor del PostgreSQL del plugin** (26-nov-2026): corre en el VPS del host de cada plataforma, junto al cron, y comparte su país.
25. **Fechas del Gantt de implementación** (26-nov-2026): se dejan como referencia orientativa, con la nota de que el arranque no tiene fecha firme (docs/gantt/conce-implementacion.md).
26. **Campo en el evento** (2-dic-2026): `EventoSensible` suma `campo`, el identificador del campo que cambió, sin su valor. Los identificadores son una propuesta (docs/02).
27. **Rebote definitivo** (2-dic-2026): la suscripción pasa a `correo_invalido` y no recibe envíos hasta que la persona corrija su correo y vuelva a confirmar el alta con doble confirmación (confirmado el 2-dic-2026).
28. **Reintentos del aviso sensible** (2-dic-2026): máximo 3 intentos, uno por ciclo del cron, como el correo; al tercer fallo el estado del destinatario queda `error`.
29. **Correo existente y proveedor** (2-dic-2026): `MailSender` del host sigue siendo la superficie y envía por el proveedor externo.
30. **Identificador de ventana** (2-dic-2026): `ventana_id` es la fecha UTC de inicio de la ventana en Conce y el mes en POS.
31. **Token de los enlaces** (2-dic-2026): los enlaces de baja y de Preferencias caducan a los 30 días, ambos.
32. **Umbral M** (2-dic-2026): M = 40 títulos como valor inicial del perfil coleccionista, a calibrar.
33. **Identificadores de `campo`** (3-dic-2026): `nombre_legal`, `fecha_nacimiento`, `fecha_defuncion`, `filiacion`, `adopcion`, `notas_biograficas` y `marcado_sensible`. Conce puede ajustarlos al validar el contrato.
34. **Plazo de `preferencias_aviso`** (3-dic-2026): mientras exista la cuenta.
35. **Enlace caducado** (3-dic-2026): lleva a una página donde se pide uno nuevo con el correo; la respuesta es la misma exista o no el correo.
36. **Token de los enlaces** (3-dic-2026): aleatorio de 32 bytes; la base guarda su hash y su caducidad (`tokens_enlace`, propuesta).
37. **Caso del abuelo** (9-dic-2026): dentro del alcance. Aviso neutro a familiares con cuenta en el árbol del titular, automático desde que el titular lo activa, y cada familiar puede apagarlo. El evento suma `familiares`; `sensitive_event_destinatario` y `preferencias_aviso.avisar_familia` son propuestas.
38. **Versión de PHP** (9-dic-2026): 8.3, igual que `cobros-ingresos-funnels/`.
39. **Resumen para Conce** (9-dic-2026): se versiona como docs/07; no es fuente de verdad.
40. **Requisito para empezar a implementar** (9-dic-2026): Conce valida el contrato y la lista sensible, y `docs/06` se coteja con el texto oficial. El resto no bloquea el inicio. Excepción: los cálculos puros (decisión 55).
41. **Aceptación del familiar** (9-dic-2026): cada familiar acepta una vez, tras una invitación, antes de recibir avisos; puede retirar su aceptación. Base: su consentimiento. La tabla `familiares_aceptados` y que la invitación salga por el adaptador de notificaciones son propuestas.
42. **Un aviso por persona** (9-dic-2026): quien ya es titular o persona afectada del mismo evento no recibe además el aviso de familiar.
43. **Independencia del boletín** (9-dic-2026): la baja del boletín no apaga los avisos sensibles; solo el apagado desde Preferencias lo hace.
44. **Selección de familiares** (9-dic-2026): por defecto todos los familiares con cuenta; el titular puede excluir a personas concretas.
45. **Invitación a familiares** (10-dic-2026): no caduca; queda `invitado` hasta que el familiar responda.
46. **Alerta por aviso en `error`** (10-dic-2026): un aviso sensible que llega a `error` genera una alerta a quien administra la plataforma.
47. **Idioma del boletín y de los avisos** (10-dic-2026): se decide al implementar (pendiente 8).
48. **Varios titulares por árbol** (10-dic-2026): todos reciben el aviso; `EventoSensible` pasa de `titular_id` a `titulares: [user_id]`.
49. **Tabla de destinatarios** (10-dic-2026): `sensitive_event_destinatario(evento_id, user_id, rol, estado, intentos, notificado_at)` reemplaza las columnas `estado_*` e `intentos_*` y `sensitive_event_familiar` (propuesta). Sustituye la decisión 23.
50. **«Avisar a mi familia» con varios titulares** (10-dic-2026): cada titular lo activa y excluye por su cuenta; `familiares` lleva el `titular_id` de cada candidato.
51. **Freno contra ráfagas** (10-dic-2026): un aviso por campo y ficha cada 10 minutos y destinatario; las demás ediciones se registran y quedan `omitido`. Es el único freno del carril. Los 10 minutos son un valor inicial.
52. **Límite de enlaces nuevos** (10-dic-2026): máximo 3 solicitudes por correo al día, con la misma respuesta y sin guardar el correo en claro.
53. **Canal de la alerta** (10-dic-2026): correo a una dirección de la plataforma que define cada integración.
54. **Respaldo del PostgreSQL** (10-dic-2026): lo cubre el respaldo del VPS del host (pendiente 9).
55. **Excepción para cálculos puros** (23-dic-2026): se pueden implementar antes de cumplir la decisión 40 las funciones que solo calculan, sin base de datos, sin correo y sin datos de personas. La primera es el perfil de frecuencia de Conce (`plugin/Perfil/PerfilConce.php`), y la segunda, su ventana de envío (`plugin/Ventana/VentanaConce.php`). Les siguen el perfil de contenido y la ventana mensual de POS (`PerfilPos.php` y `VentanaPos.php`), y la agrupación de novedades (`plugin/Cola/Agrupacion.php`). Todo lo demás sigue esperando.
56. **Quien nunca inició sesión** (23-dic-2026): en Conce tiene el perfil latente, un correo cada 30 días.
57. **Hora del boletín en Conce** (23-dic-2026): la ventana cuenta desde el último envío o, si no hubo ninguno, desde la confirmación del alta, y vence a las 09:00 en la zona de la persona. Nada sale entre las 00:00 y las 09:00: una novedad de madrugada espera.
58. **Perfiles de POS, casos sin definir** (23-dic-2026): quien tiene entre 1 y 39 títulos es explorador; quien no tiene colección ni actividad no tiene perfil y recibe solo el contenido general.
59. **Reintentos de POS** (23-dic-2026): hasta que termine el día 15 en Santiago. Quien no lo reciba ese día espera al mes siguiente.
60. **Novedades repetidas** (23-dic-2026): si la misma novedad está en la cola más de una vez, sale una sola vez en el correo y las demás se retiran.
61. **Respuesta del adaptador por persona** (23-dic-2026): `emit` y `estado` responden por persona (docs/02, §2). Con una sola respuesta por evento, el reintento repetía el aviso a quien ya lo tenía o dejaba sin él a quien falló. Va en el contrato que valida Conce (pendiente 2).
62. **Campos cuyo nombre ya revela el dato** (23-dic-2026): el aviso no nombra `filiacion`, `adopcion` ni `marcado_sensible`, ni ningún campo si falta la clasificación. Amplía la decisión 16.

## Decisiones pendientes

Necesarias antes de implementar, salvo los cálculos puros (decisión 55).

1. **Base legal del aviso a familiares** (decisión 41): consentimiento del familiar, decidido; falta confirmar con el texto oficial que baste (docs/06, pregunta 12).
2. **Contrato del carril de notificaciones:** propuesta de firmas en docs/02, pendiente de validación con Conce (decisión 11). Incluye `clasificacion` en el evento (decisión 9).
3. **Lista de campos sensibles:** la valida Conce junto con el contrato (decisión 10).
4. **Ley 21.719 aplicada al newsletter:** revisada en docs/06 (21-nov-2026, actualizada el 25-nov-2026). Falta cotejarla con el texto oficial.
5. **PHP 8.3 en los VPS:** confirmar que los VPS de Conce y POS lo tengan (decisión 38).
6. **Encargado del correo** (25-nov-2026): falta el nombre del proveedor y el país de sus servidores (docs/06, sección 3, punto 5).
7. **País del VPS del host** (26-nov-2026): el cron y el PostgreSQL del plugin corren allí; falta saber en qué país está (docs/06, sección 3, punto 5).
8. **Idioma del boletín y de los avisos** (10-dic-2026): se decide al implementar. No bloquea los documentos.
9. **Respaldo del VPS del host** (10-dic-2026): confirmar frecuencia, cifrado y conservación de las copias, y que cubran el PostgreSQL del plugin (docs/06, sección 3, punto 9).

## Riesgos

- **Dominio público de Project Gutenberg:** el sitio indica el estado según la ley de EE. UU. Antes de publicar fragmentos desde Chile hay que verificar el estado de cada obra según la ley chilena.
- **Submódulo de difamación:** identificado como `defamatory-content-review/`. El host le pasa los textos y guarda el resultado (decisión 9); falta documentar el contrato del host. Si el resultado no llega o viene incompleto, se trata como sensible (fail-closed).
- **Umbrales de perfil sin datos reales:** los intervalos de 7, 14 y 30 días y los cortes de 14 y 90 días de inactividad son supuestos. Calibrar con datos de uso.
- **Carril de notificaciones solo propuesto:** Conce todavía no validó las firmas de docs/02. El adaptador concentra el riesgo: si cambia la firma, solo cambia el adaptador.
- **Ley 21.719 y el newsletter:** el boletín no estaba en el registro de tratamientos del repo. docs/06 lo cubre. Rige desde el 1-dic-2026 según las fuentes del repo; falta el texto oficial (pendiente 4).
- **Plazo de `sensitive_event`:** «mientras exista la ficha» es el más largo de los cuatro (decisión 15). Hay que poder justificarlo ante la ley (docs/06, sección 4, pregunta 9).
- **PostgreSQL propio del plugin:** corre en el VPS del host, así que no suma un servidor, pero sí una base que respaldar y cubrir en la hoja de fugas (docs/06, filas 12 y 15).
- **Carga de pruebas:** las pruebas suman entre 35 % y 45 % adicional a la estimación de LOC.

## Supuestos sin validar

Marcados como **[SUPUESTO]** en los documentos:
- Lista de campos sensibles (ampliada, sin validar; la valida Conce).
- Umbrales de perfil: valores iniciales (decisión 5).
- Interés legítimo como base del aviso sensible, con la ponderación por documentar (decisión 12).
- Plazos de conservación decididos (decisión 15), sin cotejar con el texto oficial.
- Umbral de colección del perfil coleccionista: M = 40 como valor inicial (decisión 32).
- Reintentos de correo y de avisos sensibles: máximo 3.
- Freno de 10 minutos contra ráfagas de avisos (decisión 51), valor inicial.
- Envío POS el día 15 a las 09:00 hora de Santiago, sin fecha firme para el primer envío.
- Casos típicos de los diagramas Gantt (docs/gantt/), ilustrativos.
- Identificadores de las categorías de `clasificacion` y valores de `estado_*` (docs/02): propuestas. También lo son la tabla `tokens_enlace` y su plazo (docs/02, docs/01 §10), y `familiares`, `sensitive_event_destinatario`, `familiares_aceptados` y `avisar_familia` (decisiones 37 y 41).

## Estado de madurez

El diseño es coherente en sus decisiones principales. No está probado. Los supuestos anteriores deben validarse antes de darlo por sólido.
