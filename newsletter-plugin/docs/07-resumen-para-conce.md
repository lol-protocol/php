# Avisos de cambios sensibles en Conce: propuesta para validar

**Fecha:** 23-dic-2026. **Qué necesitamos:** que Conce confirme o corrija este contrato y responda las 10 preguntas del final. Hasta entonces no empezamos a programar estos avisos.

## Qué es

Un plugin que hace dos cosas para Conce:

- **Boletín:** un correo cada 7, 14 o 30 días con las novedades del árbol.
- **Avisos en tiempo real:** cuando cambia un dato sensible de una persona del árbol, avisa a quienes corresponde. **Este documento trata de esta parte.**

El aviso dice que hubo un cambio y enlaza a la ficha. Nunca lleva el valor del dato.

## Quién hace qué

| Conce | Plugin |
|---|---|
| Detecta el cambio y revisa el texto con `defamatory-content-review` | Recibe el evento, sin el valor del dato |
| Manda el evento con las categorías sensibles encontradas | Decide si se avisa y a quién |
| Entrega el aviso por su canal de notificaciones | Reintenta si la entrega falla y guarda el registro |

## El contrato

El evento que manda Conce:

| Campo | Contenido |
|---|---|
| `id` | Identificador único del evento |
| `arbol_id`, `ref_registro` | El árbol y la ficha que cambió |
| `campo` | Qué cambió, nunca su valor: `nombre_legal`, `fecha_nacimiento`, `fecha_defuncion`, `filiacion`, `adopcion`, `notas_biograficas` o `marcado_sensible` (cualquier otro campo que Conce marque) |
| `tipo_cambio` | El tipo de cambio |
| `clasificacion` | Las categorías que encontró el revisor: `salud`, `origen_etnico`, `creencias`, `vida_sexual`, `opinion_politica`. Lista vacía si no encontró ninguna. Un suicidio se informa como `salud` |
| `titulares` | Los `user_id` de los titulares del árbol: puede haber varios |
| `afectada_id` | El `user_id` de la persona afectada, o `null` si no tiene cuenta |
| `familiares` | Pares `{user_id, titular_id}`: los familiares con cuenta de cada titular que activó «avisar a mi familia», menos los que ese titular excluyó |
| `detectado_at` | Cuándo se detectó el cambio |

Las dos funciones que Conce implementa para entregar el aviso:

```
emit(evento) -> [{ user_id, ack | error }]
estado(evento_id, user_id) -> pendiente | entregado | error
```

El plugin llama a `emit` con el mismo evento, dejando solo a las personas que deben recibir el aviso. La respuesta es por persona: si falla una de tres, el reintento lleva solo a esa y las otras dos no reciben el aviso repetido.

## Reglas

1. **Qué dice el aviso.** No nombra el campo que cambió si hay alguna categoría en `clasificacion`, si la clasificación falta o viene incompleta, o si el campo es `filiacion`, `adopcion` o `marcado_sensible`. «Cambió la adopción de esta persona» ya revela el dato.
2. **Sin repetidos.** La misma pareja de evento y persona nunca genera dos avisos.
3. **Titulares y persona afectada.** Reciben el aviso, y cada uno puede apagarlo.
4. **Familiares.** Solo lo reciben si aceptaron antes una invitación del titular. Pueden apagarlo o retirarse cuando quieran.
5. **Un aviso por persona.** Quien tiene más de un rol en el evento recibe uno solo.
6. **Ráfagas.** Si el mismo campo de la misma ficha cambia varias veces, cada persona recibe como máximo un aviso cada 10 minutos.
7. **Fallos.** Hasta 3 intentos por persona, uno en cada ciclo horario. Al tercer fallo, el plugin alerta a quien administra la plataforma.
8. **Independiente del boletín.** Darse de baja del boletín no apaga estos avisos.

## Preguntas para Conce

Para responder basta con el número y un «sí», o con lo que haya que cambiar.

**Sobre los avisos**

1. ¿Están de acuerdo con el evento, las dos funciones y los nombres de `campo` y `clasificacion`?
2. ¿Está completa la lista de datos sensibles? Es: nombre legal, fechas de nacimiento y defunción, filiación, adopción, notas biográficas, salud, origen étnico o racial, creencias o religión, vida sexual u orientación, opiniones políticas y cualquier campo que Conce marque como sensible.
3. ¿Quién llama hoy al revisor de textos, qué datos recibe, y puede entregar las categorías con esos nombres?
4. ¿Por qué canal se entregan los avisos? ¿Hay ya un registro de avisos que podamos reutilizar?
5. ¿Pueden entregar la lista `familiares`, y puede salir por el mismo canal la invitación que cada familiar debe aceptar?
6. ¿Dónde se guardan las preferencias, es decir, apagar los avisos y activar «avisar a mi familia»? Proponemos que en el plugin.

**Sobre los servidores y el correo**

7. ¿En qué país está el servidor de Conce, y tiene PHP 8.3? ¿Qué respaldo se hace, cada cuánto y va cifrado? Ahí correrá el plugin, con su propia base PostgreSQL.
8. ¿Qué proveedor envía el correo de Conce y en qué país están sus servidores?
9. ¿Tienen ya un mecanismo de enlaces de baja con token? El nuestro es aleatorio, caduca a los 30 días y solo guarda su hash.

**Sobre el boletín**

10. ¿Pueden entregar al plugin el último inicio de sesión de cada persona, sus novedades y si cada novedad sigue vigente?

## Lo que todavía se está revisando

La base legal: interés legítimo para los titulares y la persona afectada, y consentimiento para los familiares. Falta cotejarla con el texto oficial de la Ley 21.719, así que podría cambiar.

---

Este resumen sale de la [propuesta completa](https://github.com/lol-protocol/php/blob/master/newsletter-plugin/docs/02-diseno-funcional.md) (sección 2). Si difieren, vale la propuesta completa.
