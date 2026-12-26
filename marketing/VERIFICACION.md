# Qué respalda el producto, frase por frase

Las notas de [`frases.md`](frases.md) piden verificar contra el producto toda frase que prometa algo. Este documento deja el resultado de esa revisión, para que quien decida qué publicar no tenga que repetirla.

**Fecha y alcance.** 17 de octubre de 2026. Se miró este repositorio: el sitio de genealogía de `url-routing/`, la librería `defamatory-content-review/` y [`PRIVACIDAD-Y-HONRA.md`](../PRIVACIDAD-Y-HONRA.md). **No se pudo mirar ningún producto que viva fuera de este repositorio**: si crear árboles, invitar o guardar existen en otro sistema, las filas «no hay respaldo aquí» pueden estar equivocadas. Quien conozca ese producto debe confirmarlas. El 25 de diciembre de 2026 se volvió a mirar solo lo que ve un visitante y la exportación a GEDCOM, y el 26, quién puede escribir, el filtro y el retiro; el resto sigue como en octubre.

## Lo que hace hoy el sitio de genealogía de este repositorio

- Para quien visita es de **solo lectura**: no puede publicar nada. Los datos entran por semillas e importaciones, y el propietario puede cambiar el nombre, la descripción y las personas de una colección, y publicarla.
- No hay cuentas por persona ni invitaciones: hay un único propietario, identificado con un secreto (`OWNER_TOKEN`).
- Se pueden ver personas, árboles (ascendencia, descendencia, vínculos), sucesos, registros, lugares, apellidos (con su red y su dispersión), organizaciones y colecciones. **Exportar una colección a GEDCOM solo lo puede hacer el propietario**: a un visitante se le niega, aunque la colección sea pública.
- A quien no es el propietario: las **personas que podrían estar vivas** aparecen como «Persona viva» (sin nombre, fechas ni lugar), no salen en las búsquedas y sus sucesos y registros no existen; las **colecciones privadas** responden 404, y quien no está en ninguna colección pública, murió hace menos de 50 años o no tiene fechas se muestra como «Persona privada». De una fecha se ve solo el año, y un registro o una descripción no se ve hasta que el propietario lo publica. Es una deducción por fechas, con los límites que explica [`url-routing/docs/ACCESO.md`](../url-routing/docs/ACCESO.md).
- El filtro de insultos y acusaciones (`defamatory-content-review/`) revisa los pedidos de retiro y el nombre y la descripción que el propietario escribe en una colección. **No revisa lo que se importa.**
- Toda página de genealogía deja pedir su retiro (`/r/{id}/`), sin cuenta, y cada paso del pedido queda registrado ([`RECLAMOS.md`](../RECLAMOS.md)). Los términos de uso existen solo como **borrador** ([`TERMINOS-DE-USO.md`](../TERMINOS-DE-USO.md), 17 de octubre): todavía no están publicados.

## Frase por frase

| Frase (en `frases.md`) | Qué respalda el repositorio | Estado |
|---|---|---|
| «Un espacio seguro donde cada nombre se escribe con dignidad.» | El filtro no revisa lo importado, y los términos de uso son un borrador sin publicar. El retiro ya existe. «Seguro» es una promesa absoluta | **Apartada** (ya no está en `frases.md`). Se puede volver a mirar cuando el filtro revise lo importado y los términos estén publicados |
| «Cuidamos tus datos con respeto; tu legado es de tu familia.» y el pie de correo «Tus datos familiares son tuyos. Los tratamos con respeto y cuidado.» | Hay protección de personas vivas y de colecciones privadas, con límites. No hay borrado ni exportación para cada usuario, ni copias de seguridad probadas. «Son tuyos» sugiere un control que hoy no existe | **Sin decidir.** Siguen marcadas «Verificar contra el producto». Ver «Frases que sí se podrían afirmar» |
| «Tu historia familiar, tratada con respeto y cuidado.» | Es un valor, no una función; no afirma nada que se pueda contradecir | Se puede publicar |
| «Empieza tu árbol genealógico hoy.», «Empezar mi árbol», «Continuar mi árbol», «Descubrir mi historia» | El sitio de este repositorio no permite crear ni continuar un árbol | **No hay respaldo aquí** |
| «Invita a tu familia…», «Invitar a mi familia» | No hay invitaciones ni cuentas | **No hay respaldo aquí** |
| «Nosotros las guardamos», «Nosotros la guardamos», «Reúne a tu familia y recopila sus historias» | No se pueden aportar historias; las copias de seguridad no están probadas | **No hay respaldo aquí** |
| «Esa foto vieja del cajón es un tesoro. Compártela con tu familia.» | No hay subida de fotos. Es una invitación a compartir fuera del producto | Se puede publicar |
| «Encontramos nuevas pistas sobre tus antepasados», «Hay un familiar que aún no conoces», «Ver mis hallazgos» (condicionales) | No hay pistas, hallazgos ni coincidencias. Lo más cercano, `phone-directory/RecordLinker`, enlaza guías telefónicas y `PRIVACIDAD-Y-HONRA.md` lo señala como riesgo para la privacidad | **No hay respaldo aquí.** Solo valen con datos reales de esa persona |
| «Tu árbol puede tener pistas por descubrir», «Quizás hay un familiar que aún no conoces» | Mismo caso, pero estaban en la lista **no** condicional, contra lo que dice «Antes de usar». Van hedged («puede», «quizás»), pero insinúan igual que el producto encuentra algo | **Movidas a los asuntos condicionales** de `frases.md`, y quitadas de las 15 traducciones. Si se prefiere dejarlas como asuntos de uso general, hay que devolverlas a las dos partes |
| «Tu apellido tiene un origen. Descúbrelo hoy.» | La página de cada apellido muestra su origen (un código de país, por ejemplo «es») y, si la tiene, una descripción, además de su red y su dispersión por lugar de nacimiento. Los datos de demostración lo ilustran; los reales dependen de lo que se cargue | Respaldada en parte |
| «Llevas en ti a cientos de antepasados.» | Aritmética: 8 generaciones son 256 personas; es una afirmación general, no sobre su árbol | Se puede publicar |
| Lemas, eslóganes, manifiesto, legado, «llama a un familiar», hashtags | No afirman nada del producto | Se pueden publicar |

## Frases que sí se podrían afirmar

Estas están respaldadas hoy por este repositorio, con los límites de [`ACCESO.md`](../url-routing/docs/ACCESO.md). Están en [`frases.md`](frases.md), en la sección «Privacidad y control», y traducidas a los 15 idiomas como el resto: **borrador sin revisión nativa** (ver [`idiomas/README.md`](idiomas/README.md)). Publicarlas sigue siendo decisión de quien las usa, y si el producto cambia hay que volver a verificarlas.

- «Las personas que podrían estar vivas no se muestran a quien visita tu árbol.» (es una deducción por fechas, no una certeza: falla si las fechas están mal)
- «Tus colecciones privadas solo las ves tú.»
- «Puedes llevarte tu árbol: exporta a GEDCOM.» (**solo vale para el propietario del sitio**: quien visita no puede exportar nada, y no hay cuentas para los demás)

Los límites que no se deben ocultar al usarlas: la primera es una deducción por fechas (falla si las fechas están mal), la segunda no impide que una persona de una colección privada se vea si otra colección pública la incluye, y la tercera no es para quien visita: solo el propietario exporta.

Lo que **no** se puede decir con lo que hay: «tus datos están seguros», «nadie puede ver…» sin matices, «puedes borrar tu información cuando quieras» (no hay borrado) ni que todo lo publicado está moderado: lo importado no pasa por el filtro.
