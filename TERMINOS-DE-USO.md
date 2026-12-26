# Términos de uso — borrador

> **Esto es un borrador, no un texto listo para publicar, y ningún abogado lo ha
> revisado: el propietario decidió (26 de octubre de 2026) no consultar a uno.**
> Lo escribió el equipo a partir de
> [`PRIVACIDAD-Y-HONRA.md`](PRIVACIDAD-Y-HONRA.md) y de lo que hoy hace el código.
> Lo que hay que confirmar o decidir está marcado con **⚖️**: son decisiones que
> toma el propietario, bajo su responsabilidad, y las preguntas, reunidas y
> ordenadas, están en [`PREGUNTAS-PARA-ABOGADO.md`](PREGUNTAS-PARA-ABOGADO.md).
> Los datos entre corchetes (`[NOMBRE]`, `[CIUDAD]`…) faltan. El sitio **no tiene un correo de contacto**
> (decidido el 30 de noviembre de 2026): se escribe por sus formularios.
>
> Cada compromiso lleva, cuando hace falta, una línea **«Hoy:»** que dice qué
> hace ya el código y qué todavía no, para no prometer lo que el sitio no hace.

---

## 1. Quiénes somos y qué es este sitio

[NOMBRE DE LA PLATAFORMA] es un sitio de genealogía administrado por [NOMBRE
DEL RESPONSABLE], en Chile. Contacto: el sitio no tiene un correo; se escribe por los
formularios que hay al pie de sus páginas: «Pedir el retiro de esta página» (`/r/{id}/`) y, en la página de una
persona, «Pedir ver, corregir o borrar mis datos» (`/s/{id}/`).

Sirve para investigar y compartir la historia de las familias: árboles,
fichas de personas, registros históricos, fotos y notas. Al usarlo aceptas
estos términos.

## 2. Lo que publicas es tuyo, y también es tu responsabilidad

- Cada texto, foto o archivo que subes lo publicas tú. Respondes por lo que
  dice, aunque la plataforma lo muestre.
- Sólo sube lo que tengas derecho a publicar: textos tuyos, fotos propias o con
  permiso, y registros de acceso público.
- Al publicar nos das permiso para mostrarlo en el sitio, guardarlo y hacer
  copias de respaldo mientras siga publicado. **⚖️** Alcance y duración de la licencia.

## 3. Lo que no se puede publicar

Una plataforma de genealogía escribe sobre personas reales, vivas y muertas.
Por eso está prohibido:

1. **Imputar a alguien un delito o un hecho deshonroso** («estafó a su
   familia», «estuvo preso», «es un ladrón»), aunque creas que es cierto.
   Si se trata de un hecho público y comprobable (una sentencia firme, una
   noticia), indica la fuente: lo revisa una persona antes de publicarlo.
2. **Insultar, amenazar o burlarse** de una persona, de una familia o de un
   apellido. Un apellido no es un insulto.
3. **Publicar datos sensibles de otra persona** sin su consentimiento: salud,
   vida sexual u orientación sexual, origen étnico, creencias religiosas,
   opiniones políticas, filiación (adopciones, hijos no reconocidos),
   antecedentes penales o deudas.
4. **Publicar datos personales de una persona viva**: RUT, teléfono, correo,
   dirección o cualquier dato que permita ubicarla, salvo que sean tuyos.
5. **Publicar sobre personas vivas** sin su consentimiento. Sus fichas son
   privadas por defecto: sólo las ve quien administra el árbol.
6. Hacerse pasar por otra persona, publicar contenido sexual o violento, o
   usar el sitio para acosar a alguien.

## 4. Cómo revisamos lo que se publica

- Todo texto libre (notas, biografías, pies de foto, comentarios) pasa por un
  **filtro automático** antes de publicarse.
- El filtro **bloquea** insultos graves y amenazas, y **manda a revisión
  humana** las acusaciones, los datos sensibles y los datos personales. Lo
  que queda en revisión no se muestra hasta que una persona lo apruebe.
- El filtro se equivoca a veces, en los dos sentidos. Si algo tuyo quedó
  bloqueado sin razón, avísanos con el formulario «Pedir el retiro de esta página» (`/r/{id}/`, motivo «Otro
  motivo»). **Hoy** esto aún no puede pasar: solo el propietario puede escribir en el sitio.
- **Las personas que podrían estar vivas se muestran como «Persona viva»**, sin
  nombre, fechas ni lugar. Quien murió hace menos de 50 años, quien no tiene fechas y quien no está
  en ninguna colección pública se muestran como «Persona privada», también sin datos. Se presume viva a quien nació hace menos de 110 años y no
  tiene defunción, o a quien la persona a cargo marca así. Es una deducción por
  fechas, no una certeza: si ves a una persona viva con su nombre, avísanos.
- **Hoy:** en el sitio de genealogía solo escribe el propietario: el nombre y la
  descripción de una colección, que pasan por el filtro. Este revisa además los pedidos de
  retiro y las **notas internas del panel de
  administración**. De esas notas, no se guarda una con insultos o amenazas, y una con una
  acusación o un dato sensible o personal se guarda marcada para releerla. El día
  que los usuarios puedan escribir, todo texto libre pasará por él antes de
  publicarse. **⚖️** ¿Conviene prometerlo así? (pregunta 14 de
  [`PREGUNTAS-PARA-ABOGADO.md`](PREGUNTAS-PARA-ABOGADO.md)).
- Podemos rechazar, editar u ocultar cualquier contenido que infrinja estos
  términos, aunque el filtro lo haya dejado pasar.

## 5. Pedir que se retire un contenido

- **Cualquier persona puede pedirlo, tenga cuenta o no**, si un contenido
  habla de ella o de un familiar fallecido, o si cree que infringe estos
  términos. Cada página de una persona, un suceso, un registro, una colección,
  un apellido o una organización lleva al pie **«Pedir el retiro de esta
  página»**. El formulario pide un motivo
  (habla de mí, de un familiar fallecido, infringe los términos u otro), qué hay
  que retirar y por qué, y un correo para responderte.
- **Recibir un pedido no oculta nada por sí solo**: lo revisa una persona. Si no
  fuera así, cualquiera podría bajar cualquier página. Quien revisa puede
  **ocultar la página mientras la revisa**, **retirarla** o **rechazar el
  pedido** (y entonces se vuelve a mostrar), y deja una nota de por qué.
- **Ocultamos el contenido en un plazo de [24] horas** mientras lo revisamos.
  **⚖️** Plazo comprometido. **Hoy:** el código avisa de los pedidos que esperan
  y marca los que pasan de 24 horas; ocultarlos solos cuando vencen se decidió activar
  (26 de octubre de 2026; vale desde que el cron del servidor lleve `--ocultar`,
  ver `url-routing/docs/DESPLIEGUE.md`). **⚖️** ¿Se promete ocultar sin haber
  revisado? (pregunta 15).
- **Qué ve el visitante de una página oculta o retirada:** «Página retirada»
  (no la página), y deja de salir en la búsqueda y en el mapa del sitio.
- **Si lo que se retira es una persona**, deja de nombrarse en todo el sitio: en
  las demás páginas aparece como «Persona privada» (la familia de sus parientes,
  los árboles, los listados y la exportación), y los sucesos en los que
  participa, con los registros que los documentan, dejan de verse.
- **Retirar no es borrar.** Los datos siguen guardados para quien administra el
  sitio. Corregirlos o borrarlos es otra decisión, y la tomamos al responder.
  Un apellido, una organización o una colección retirados salen de la búsqueda,
  pero pueden seguir nombrados donde los enlaza una persona.
- Te respondemos al correo que dejaste en un plazo de [10] días hábiles con la
  decisión: se retira, se corrige o se vuelve a publicar, con las razones.
  **⚖️** Plazo y procedimiento. **Hoy:** el sitio no escribe solo a quien pidió:
  quien administra responde por correo.
- La familia de una persona fallecida puede pedir el retiro de lo que afecte
  su honra, sin acreditar parentesco. Ver, corregir o borrar sus datos (punto 7) lo
  piden sus herederos, que son quienes tienen ese derecho según la ley (pregunta 16).

## 6. Qué registramos

Para poder responder a un reclamo guardamos, y no es público:

- **De cada pedido de retiro:** la página, el motivo, lo que escribiste, tu
  correo y todo lo que pasó con él, en orden y con fecha y nota (recibido,
  oculto, retirado, rechazado). Sólo se agregan datos, nunca se cambian los
  anteriores. El registro técnico del sitio anota el número del pedido y la
  página, pero no quién lo pidió ni qué escribió. Tu correo se usa sólo para
  responder a ese pedido.
- **De cada nota interna que se guarda:** a qué acción se refiere, quién la
  escribió, cuándo, qué decidió el filtro (aprobada, para revisar, rechazada o
  borrada) y por qué. No copiamos el texto: guardamos su largo y una huella con la
  que se puede comprobar si un texto dado es el que se escribió.
- **De quien visita:** una cookie de sesión, sólo si usas un formulario (como el
  pedido de retiro o la compra) o entras como propietario; quien sólo lee páginas
  no recibe ninguna. Y, para frenar el abuso, un archivo por visitante guardado
  con una huella de la IP, no la IP.

Lo guardamos durante [PLAZO] y sólo lo entregamos a quien lo pida con una orden
judicial o a la autoridad competente. **⚖️** Plazo de conservación y base legal
(pregunta 17).

## 7. Tus datos personales

- Tratamos tus datos según la **Ley 19.628**, modificada desde el 1 de diciembre de 2026 por la
  **Ley 21.719**, que crea la Agencia de Protección de Datos Personales.
- Puedes pedir acceso, rectificación, supresión u oposición respecto de tus
  datos con el formulario «Pedir ver, corregir o borrar mis datos» (`/s/{id}/`), que enlaza el pie de la página
  de cada persona. Te respondemos en 30 días corridos, que se pueden prorrogar una vez por hasta otros 30
  (art. 11 de la ley).
- **Hoy**, el formulario solo **recibe** la solicitud: una persona la atiende a mano, después de comprobar quién
  pide. Recibirla no entrega, cambia ni borra nada por sí sola.
- **Tienda.** La dirección de envío de un pedido se copia al pedido y se
  conserva mientras exista el pedido, sin borrarse sola: la boleta, una garantía
  o una devolución tienen que mostrar adónde se mandó. La libreta de direcciones
  del cliente dura lo que él quiera. **⚖️** Si la tienda tiene sus propios
  términos, esto va allí; y confirmar con la Ley 21.719 que conservarla así es
  lícito y qué debe decir la política de privacidad.
- Los detalles van en la [Política de privacidad](POLITICA-DE-PRIVACIDAD.md) (borrador).

## 8. Qué pasa si no se respetan estos términos

Según la gravedad: retiramos el contenido, te avisamos, suspendemos la cuenta o
la cerramos. Si un contenido puede ser un delito (por ejemplo una calumnia o una
amenaza), podemos entregar el registro del punto 6 a la autoridad.
**⚖️** Graduación de sanciones y aviso previo.

## 9. Responsabilidad de la plataforma

La plataforma no verifica de antemano todo lo que publican sus usuarios.
Responde por retirar con diligencia lo que se le avise y por revisar lo que el
filtro marca. **⚖️** Alcance de la responsabilidad del sitio por el contenido de
terceros en Chile: es justamente el riesgo que motivó este proyecto (ver
`defamatory-content-review/docs/ORIGEN.md`).

## 10. Cambios y ley aplicable

Si cambiamos estos términos, lo avisamos en el sitio con [30] días de
anticipación. Se rigen por la ley chilena, y cualquier conflicto se resuelve en
los tribunales de [CIUDAD]. **⚖️**

---

## Qué falta para que esto se pueda publicar

| Falta | Dónde se resuelve |
|---|---|
| Nombre del responsable y ciudad de los tribunales | Decisión de la persona a cargo |
| Plazos (retiro, conservación del registro, aviso de cambios) | Decisión de la persona a cargo |
| Política de privacidad | Hay un borrador: [`POLITICA-DE-PRIVACIDAD.md`](POLITICA-DE-PRIVACIDAD.md) |
| El botón «Pedir retiro», su cola y el registro | Hecho en `url-routing/` (`/r/{id}/` y `/0/3/`, ver su `docs/ACCESO.md`). Para cumplir el plazo de la sección 5, `bin/pedidos-retiro.php` (cron) avisa de los pedidos que esperan y, con `--ocultar`, oculta los vencidos; el propietario decidió activarlo (26 de octubre de 2026); falta instalarlo en el servidor (⚖️ queda por decidir si se promete: pregunta 15 de [`PREGUNTAS-PARA-ABOGADO.md`](PREGUNTAS-PARA-ABOGADO.md)) |
| Que el propietario reciba un aviso de cada pedido nuevo | Poner `bin/pedidos-retiro.php` en cron con `MAILTO` (ver `url-routing/docs/DESPLIEGUE.md`) |
| Que todo texto libre pase por el filtro | Hecho para las notas del panel (`sistema-nuevo/`, con su registro). En el sitio de genealogía, hecho para los pedidos de retiro y para el nombre y la descripción de una colección (#1801). Falta lo que se importe: cabo suelto 1 de `PRIVACIDAD-Y-HONRA.md` |
