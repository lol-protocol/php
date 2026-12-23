# Plugin de newsletter (Conce y Plataforma POS)

Plugin reutilizable. Se integra a una plataforma a la vez, de forma independiente.
Core común, con estrategias de programación distintas por plataforma.

## Estado
Documentación v0.1 (borrador). Del plugin solo están permitidos los cálculos puros (docs/05, decisión 55), en `plugin/`: qué hay, en la tabla de README.md. En `src/` está el código que comprueba los documentos. Antes de empujar, `php bin/comprobar-docs.php` y `php pruebas/ejecutar.php` desde esta carpeta.
Hay decisiones pendientes (ver docs/05-riesgos-y-pendientes.md, sección "Decisiones pendientes").
Resumen de lo que falta, por prioridad: 02-PENDIENTES.md. Contexto corto para otra IA: 00-CONTEXTO_IA.md.

## Fuentes de verdad
- docs/01-politicas.md: si el código contradice este documento, gana el documento.
- docs/02-diseno-funcional.md
- docs/03-arquitectura.md
- docs/00-inconsistencias.md: las contradicciones encontradas, con un enlace a la decisión que resolvió cada una.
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
No implementar hasta que Conce valide el contrato y la lista sensible, y se cotejen docs/06 con el texto oficial (decidido el 9-dic-2026); lo demás no bloquea el inicio. Excepción (23-dic-2026): cálculos puros, sin base de datos, sin correo y sin datos de personas (docs/05, decisión 55).

La lista de pendientes y la de decisiones, con su fecha, están en docs/05: no las copies aquí. El único resumen es 02-PENDIENTES.md. Una decisión nueva se anota en docs/05 (numerada) y en el documento cuya regla cambia (docs/01, docs/02 o docs/06); si resuelve una contradicción, docs/00 suma una fila con el problema y el enlace, sin repetir la decisión.

## Stack
Lenguaje: PHP 8.3 (decidido el 9-dic-2026), igual que el resto del repo, plano y con PDO, sin framework. Base de datos: un PostgreSQL propio del plugin, una base por integración, en el VPS del host (decidido el 26-nov-2026). Falta confirmar que los VPS tengan PHP 8.3.
