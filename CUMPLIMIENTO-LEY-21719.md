# Cumplimiento de la Ley 21.719: qué hace el sitio y qué falta

> **No es asesoría legal.** Es una comparación entre lo que el sitio hace hoy
> (comprobado en el código y los documentos de este repositorio) y lo que la
> Ley 21.719 exige según las fuentes que hay a mano. La persona a cargo decidió
> **no consultar a un abogado** (26 de octubre de 2026), así que este documento
> existe para que decida con la lista delante y sepa qué comprobar ella misma.
>
> Preparado el **31 de octubre de 2026** y puesto al día el **24 de diciembre de 2026**, cuando se
> leyó el texto de la ley en una copia no oficial (§7). La ley rige desde el **1 de diciembre de 2026**.

## Cómo leerlo

- **Lo que dice el sitio** es verificable: cada fila apunta al archivo donde se ve.
- **Lo que dice la ley** se leyó el 24 de diciembre de 2026 en una
  [copia del texto completo](https://www.informatica-juridica.com/ley/ley-no-21-719-de-14-de-noviembre-de-2024/)
  que publica un tercero (Informática Jurídica), **no en la fuente oficial**: `bcn.cl` rechaza
  las consultas de la sesión (error 401). Los artículos citados son los de la Ley 19.628 tal como la
  deja la 21.719. Es una lectura del equipo, sin abogado: §7 da la respuesta a cada pregunta, con
  su artículo, y dice lo que sigue abierto.
- Estados de la tabla de brechas (§4): ✅ resuelto · ◐ a medias · ❌ falta · ❔ no
  se puede saber sin el texto de la ley.

---

## 1. En una página

**Lo que ya juega a favor** (y está probado, no solo escrito):

- **A un visitante no se le muestra a nadie que pueda estar vivo.** Se oculta a
  quien nació hace menos de 110 años y no tiene defunción, y a quien el
  propietario marca como vivo (`url-routing/src/Support/Privacidad.php`).
  **Tampoco a quien murió hace menos de 50 años, a quien no tiene fechas ni a quien no está en ningún árbol público.**
  De las fechas se ve solo el año, y las actas y descripciones esperan a que el propietario las revise.
- **Hay una salida para quien reclama**: el formulario `/r/{id}/`, una cola con
  historial que solo se agrega, y ocultamiento automático a las 24 horas
  ([`RECLAMOS.md`](RECLAMOS.md), [`url-routing/docs/ACCESO.md`](url-routing/docs/ACCESO.md));
  el ocultamiento automático vale desde que el cron del servidor lleve `--ocultar`.
- **Se guarda poco de quien visita**: sin cuentas de visitante, sin cookie para
  quien solo lee, el pedido de retiro no deja quién lo pidió en el log, la IP del
  limitador se guarda como hash y se borra a la hora.
- **No se toman pagos** y la tienda solo recibe una dirección de envío.
- **Se puede contestar «¿qué tienen de mí?», «corríjanme» y «bórrenme»**
  ([`url-routing/docs/ACCESO.md`](url-routing/docs/ACCESO.md) y
  [`SOLICITUDES.md`](url-routing/docs/SOLICITUDES.md), con el recorrido completo):
  - **Llega** por el formulario `/s/{id}/` (enlazado al pie de la página de cada persona) y
    espera en `php bin/solicitudes.php`, que no dice por cron quién pidió ni qué escribió
    (`--solo-nuevas` avisa en cuanto llega una, si se programa su cron). Recibirla no entrega, cambia ni
    borra nada. Quien administra las ve y las cierra en el panel `/0/4/` (solo el propietario) o por línea
    de comandos.
  - **Acceso:** `php bin/persona.php acceso <id>` imprime todo lo que hay de la persona y `persona.php resumen <id>`
    deja un borrador legible que se **revisa a mano** antes de mandarlo; si necesita ver lo que el sitio oculta, `persona.php entrega <id>` crea un
    enlace y una clave que se mandan por **dos medios** (7 días, 3 aperturas, 5 claves malas).
  - **Rectificación:** `persona.php rectificar` corrige un campo de la ficha, dice si cambia lo que ve un visitante
    y lo anota sin los valores.
  - **Supresión:** `persona.php suprimir` la borra, deja un registro sin su nombre y se puede repetir si algún día
    se restaura una copia de seguridad vieja.
  - **Copias:** `php bin/copias.php` hace la copia diaria y borra las viejas (30 días, aprobado el 22 de noviembre de 2026). Con
    `--cifrar-para` las cifraría con age (solo la clave pública va al servidor: **sin la clave privada no hay
    restauración**), pero **por ahora no se cifran** (decidido el mismo día). **No corre solo** hasta que se
    programe su cron.

**Lo que falta para poder abrir el sitio** (detalle en §5):

1. La política de privacidad es un **borrador con huecos** ([`POLITICA-DE-PRIVACIDAD.md`](POLITICA-DE-PRIVACIDAD.md)) y
   los términos también (nombre del responsable, proveedor del servidor, plazos).
2. Los pedidos de retiro y las solicitudes de datos tienen un plazo de conservación (`--depurar`, 12 meses; ya
   están en las guías de despliegue y falta instalarlos en el cron del servidor); las direcciones de la tienda y los
   logs no; las copias de seguridad sí: 30 días, aprobado el 22 de noviembre de 2026.
3. Para **ver, corregir y borrar** a una persona hay formulario y herramientas
   (`/s/{id}/`, `bin/solicitudes.php`, `bin/persona.php`), pero falta ensayarlas con datos reales
   ([`ENSAYO-SOLICITUDES.md`](url-routing/docs/ENSAYO-SOLICITUDES.md)) y ponerlas en práctica: la comprobación
   de quién pide está decidida (11 de noviembre) y no se ha usado todavía. «Retirar» solo oculta.
4. Hay un **borrador** de qué hacer si hay una fuga de datos ([`SI-HAY-UNA-FUGA.md`](SI-HAY-UNA-FUGA.md)), sin ensayar y
   con lo que la ley pide (art. 14 sexies) ya anotado.
5. Falta poner el nombre del responsable ante la ley y elegir el proveedor del servidor (en Chile, decidido el
   24 de diciembre).

**Lo que se supo al leer la ley** (§7): los herederos de una persona fallecida pueden ejercer sus
derechos; la regla para fines históricos deja guardar los datos, pero pide anonimizar lo que se
publica; y hay 30 días corridos para responder y 2 días hábiles para un bloqueo temporal.

---

## Decisiones de la persona a cargo (24 de diciembre de 2026)

Sin abogado y con el texto de la ley leído en una copia (§7), la persona a cargo aprobó estas seis.
**Decidido no es hecho:** la última columna dice qué falta.

| Qué | Decisión | Qué falta |
|---|---|---|
| **Contacto en la solicitud de exclusión** (`/q/{id}/`) | Se pide un correo para responder, se guarda aparte y se borra 12 meses después de cerrarla. El art. 11 exige que la solicitud traiga dónde responder y que se conserve el respaldo de la respuesta | Hecho (#1626). Instalar en el servidor el cron que lo borra (`solicitudes.php --depurar`) |
| **Prueba de quien pide** | No se guardan documentos: solo se anota qué se vio | Nada en el formulario, que no la recibe; decirlo en las guías |
| **Solicitud pendiente** | La persona sigue visible, pero se oculta si quien pide acredita quién es y pide un bloqueo temporal fundado, hasta que se resuelva (art. 11: 2 días hábiles para responder al bloqueo) | Hecho en el sitio (#1633): se pide con una casilla de `/q/{id}/` y lo aplica quien revisa, en `/x/`. Si se niega, hay que decir por qué y comunicarlo a la Agencia, a mano |
| **Quién pide por una persona fallecida** | Un familiar hasta el segundo grado **o cualquier heredero** (art. 4) | Hecho (#1626) |
| **Muertes recientes** ([`EVALUACION-DE-IMPACTO.md`](EVALUACION-DE-IMPACTO.md), opción B) | No se muestra a quien murió hace menos de **50 años**. La ley no fija un plazo | Hecho en el sitio (#1659) y en las guías telefónicas (#1664) |
| **Publicar menos datos** (opción C) | Solo el año; quien no tiene fechas se oculta; las actas y descripciones no se ven sin revisar | Hecho (#1701 y #1704). Que el propietario revise los textos en `/0/5/` |
| **Fuera de los buscadores** (opción D) | Las páginas que nombran personas no se indexan, y el GEDCOM solo lo baja el propietario | Hecho (#1707). Si el sitio ya estuvo abierto, pedir a los buscadores que retiren lo que tengan |
| **Árboles privados por defecto** (opción E) | Un árbol nuevo es privado, y quien no está en ninguno público no se ve | Hecho (#1717 y #1763) |
| **País del servidor** | **Chile**, para no hacer una transferencia internacional (arts. 27 y 28) | Elegir el proveedor. Comprobar también dónde quedan las copias |

---

## Decisiones de la persona a cargo (22 de noviembre de 2026)

Lo que se decidió ese día, para que quede por escrito y con fecha. Lo que entonces quedó sin decidir
y ya tiene respuesta lo dice en su fila.

| Qué | Decisión | Qué falta |
|---|---|---|
| **Responsable** del tratamiento (fila 1, §5 punto 4) | **Una persona natural**: la persona a cargo | Su nombre; el domicilio no hace falta publicarlo si hay un formulario. **No habrá correo de contacto** (decidido el 30 de noviembre de 2026): se escribe por los formularios `/s/{id}/` y `/r/{id}/`. Basta un formulario (art. 14 ter, letra c; §7, pregunta 11) |
| **País del servidor** (fila 15) | Sin decidir ese día. **Decidido el 24 de diciembre: Chile** | Elegir el proveedor |
| **Política de copias** (fila 11): una al día, 30 días, fuera del servidor, **sin cifrar por ahora** | **Aprobada el 22 de noviembre de 2026** (30 días; cifrar, no por ahora) | Programar `bin/copias.php` (y `--vigilar`) en el cron y ensayar una restauración (`--verificar`): hasta entonces el plazo de 30 días es una intención, no una práctica. Si algún día se cifran, decidir dónde vive la clave privada |
| **Base para tratar la ficha de una persona fallecida** (fila 2) | Sin decidir | Con el texto leído (§7, preguntas 2 y 3), lo que se propone es el **interés legítimo** (art. 13, letra d) y atender toda oposición. Falta que la persona a cargo lo confirme |
| **Texto de la ley** (§7) | Leído el 24 de diciembre en una copia no oficial | Comparar con un navegador los artículos citados en §7 contra el texto de `bcn.cl`, que rechaza las consultas de la sesión |

---

## 2. Lo que se sabe de la ley, y con cuánta confianza

| Tema | Qué se sabe | De dónde sale | Confianza |
|---|---|---|---|
| Vigencia | Rige desde el 1 de diciembre de 2026: el día primero del mes 24 posterior a su publicación (13 de diciembre de 2024). **Modifica** la Ley 19.628, no la deroga | Copia del texto, art. 1° transitorio | Alta |
| Autoridad | Agencia de Protección de Datos Personales | Copia del texto, art. 30 | Alta |
| Multas | Hasta 5.000 UTM (leves, o amonestación), 10.000 (graves) y 20.000 (gravísimas). El primer año, las empresas de menor tamaño pueden recibir solo una amonestación | Copia del texto, art. 35 y art. 6° transitorio | Alta. No se comprobó si una persona natural sin empresa cuenta como «de menor tamaño» |
| Bases para tratar datos | Además del consentimiento: obligación legal, contrato, interés legítimo y defensa de un derecho. Que el dato venga de una **fuente de acceso público no es una base** por sí sola | Copia del texto, arts. 2 (i), 12 y 13 | Alta |
| Obligaciones | Informar (14 ter), seguridad (14 quinquies), avisar de vulneraciones (14 sexies) y evaluación de impacto si el tratamiento es masivo o de alto riesgo (15 ter). El modelo de prevención y el delegado son **voluntarios** (49 y 50) | Copia del texto | Alta |
| Derechos del titular | Acceso, rectificación, supresión, oposición, portabilidad y **bloqueo** | Copia del texto, arts. 4 a 9 | Alta |
| Plazo de respuesta | 30 días corridos, prorrogables una vez por hasta 30 más. Un bloqueo temporal fundado: 2 días hábiles | Copia del texto, art. 11 | Alta |
| Datos sensibles | Origen étnico o racial, creencias, afiliación política o sindical, situación socioeconómica, salud, perfil biológico, biométricos, vida y orientación sexual e identidad de género | Copia del texto, art. 2 (g) | Alta |
| Investigación histórica o científica | Hay interés legítimo si el tratamiento es **exclusivamente** histórico y atiende fines de interés público, y se puede guardar sin plazo; pero lo que se **publica** debe anonimizarse antes | Copia del texto, art. 16 quinquies | Alta en lo que dice; **abierto** cómo se aplica a un sitio de genealogía |
| Personas fallecidas | Sus **herederos** pueden ejercer los derechos de la ley, salvo que la persona lo hubiera prohibido (para acceder, rectificar o suprimir). No dice hasta cuándo | Copia del texto, art. 4 | Alta |
| Cambios pendientes | Un resultado de búsqueda (Garrigues) menciona una moción, Boletín 18.060-07, que busca modificar la ley | Extracto de una búsqueda | Baja: comprobar si prosperó |

El texto oficial está en la Biblioteca del Congreso:
<https://www.bcn.cl/leychile/navegar?idLey=21719>. Si difiere de la copia, manda el oficial.

---

## 3. Qué datos personales guarda el sitio

Es el «registro de lo que se trata», y sirve de base para escribir la política de
privacidad. Cada fila se comprobó en el código.

### Sitio de genealogía (`url-routing/`)

| Dato | Dónde | Para qué | Quién lo ve | Cuánto dura |
|---|---|---|---|---|
| Nombres, apellidos, sexo, padres y apellido de cada persona | `personas` | La ficha genealógica | Visitantes: solo quien está en un árbol público y no se oculta por otra razón (§1). Propietario: todo | Sin plazo |
| Fechas y lugares de nacimiento, matrimonio y defunción | `sucesos` | Lo mismo | Igual, y solo el año; si un participante está oculto, el suceso no se ve | Sin plazo |
| Documentos de respaldo (actas, censos) | `registros` | La fuente de cada dato | Igual, y solo los que el propietario revisó y publicó | Sin plazo |
| Árboles de personas con nombre de autor | `colecciones`, `usuarios` | Publicar un árbol | Los públicos, todos; los privados, solo el propietario | Sin plazo |
| Correo y nombre de quien aportó | `usuarios` | Saber quién aportó | Solo el propietario | Sin plazo |
| **Pedidos de retiro**: motivo, texto libre, **correo de contacto** | `pedidos_retiro`, `pedido_retiro_eventos` | Atender el reclamo y dejar el registro | Solo el propietario | El correo, el texto y las marcas se borran 12 meses después de resolverse **si el cron lleva `--depurar`** (opcional; [`url-routing/docs/ACCESO.md`](url-routing/docs/ACCESO.md)). Se conservan el número, la página, el motivo, el estado y el historial. Pendientes u ocultos no se tocan |
| **Registro de supresiones**: el id que se borró, cuándo, el pedido y cuántas filas se quitaron. **Nunca el nombre** | `supresiones_persona` | Probar que se hizo y repetirlo tras restaurar una copia | Solo el propietario | Sin plazo |
| **Registro de correcciones**: la persona, cuándo y qué campo se corrigió. **Nunca el valor viejo ni el nuevo** | `rectificaciones_persona` | Probar que se hizo | Solo el propietario | Sin plazo |
| **Solicitudes de datos** (ver, corregir, borrar): el derecho pedido, el texto libre y el **correo de contacto** | `solicitudes_persona` | Atender la solicitud | Solo el propietario | El correo y el texto se borran 12 meses después de cerrarla (`bin/solicitudes.php --depurar`), una vez puesto en el cron; el número, la persona, el derecho y las fechas quedan |
| **Entregas con clave**: el hash del enlace y el de la clave, la persona, la vigencia y cuántas veces se abrió. Nunca el enlace ni la clave | `entregas_persona` | Que una persona lea lo que hay de ella | Solo el propietario | 7 días por omisión (hasta 90); los vencidos hace más de 12 meses se borran con `bin/solicitudes.php --depurar` (falta instalarlo en el cron) |
| Cookie de sesión (`PHPSESSID`) con el token CSRF, el carrito o mensajes | Archivo de sesión en el servidor | Que un formulario funcione | Nadie | Caduca a la hora sin actividad, o a las 12 horas |
| IP de quien visita, como hash SHA-256 | Archivo del limitador, en el directorio temporal | Frenar el abuso (100 peticiones por minuto) | Nadie | Se borra a la hora |
| Log de la aplicación: errores, y el número y la página de un pedido de retiro, **nunca quién lo pidió** | `LOG_FILE` | Operar el sitio | Quien administra el servidor | Lo que dure el archivo: no hay rotación definida para este |
| **Log de acceso de nginx**: IP, navegador y dirección pedida | `/var/log/nginx/url-routing/access.log` | Operar el sitio | Quien administra el servidor | 14 días, si el servidor se armó con `vps-setup/` (`07_D-setup-logrotate.sh`); si no, lo que tenga el sistema |
| Copias de seguridad | Donde las guarde quien administra (`bin/copias.php --destino=…`) | Recuperarse de un desastre | Quien las guarde: traen **lo que el sitio oculta** | **30 días** (aprobado el 22 de noviembre de 2026), por la fecha del nombre. El script existe pero **no corre solo** hasta programar su cron; **puede cifrarlas** con age (`--cifrar-para`), pero **por ahora no se cifran** (decidido el mismo día) |

### Tienda (POS, mismo código)

| Dato | Dónde | Notas |
|---|---|---|
| Dirección de envío, escrita por el cliente en un campo de texto | `ordenes.direccion_envio` | Se conserva mientras exista el pedido, sin purga automática (decisión documentada en [`url-routing/docs/DATABASE.md`](url-routing/docs/DATABASE.md)). Puede traer un nombre y un teléfono si el cliente los escribe |
| Libreta de direcciones y lista de deseos | `direcciones`, `deseos` | Existen en el esquema |
| Pagos | — | **No se toman**: el checkout termina antes (`CheckoutController`). No hay cuentas de cliente: los pedidos quedan a nombre de un usuario fijo del sitio |

### Guías telefónicas históricas (`phone-directory/`)

Nombre, dirección y teléfono de personas, de guías de hasta 1975
([`phone-directory/README.md`](phone-directory/README.md)). Un visitante solo ve lo
de hace más de 92 años o lo de quien el propietario marca como fallecido con su
comprobante, si murió hace más de 50 años. Las razones sociales que llevan un nombre de pila («Panadería Juan
Pérez») se ocultan igual que una persona (#233, resuelto); se escapa la empresa con
solo el apellido y se oculta de más la que tiene una palabra que también es nombre.

---

## 4. Derechos y obligaciones frente a lo que hace el sitio

| # | Qué pide la ley (según §2) | Qué hace el sitio hoy | Estado | Qué falta |
|---|---|---|---|---|
| 1 | **Informar** quién trata los datos, para qué y con qué base | Hay un borrador de términos con huecos y un **borrador de política de privacidad** ([`POLITICA-DE-PRIVACIDAD.md`](POLITICA-DE-PRIVACIDAD.md)), escrito a partir de §3, también con huecos | ◐ | Completar `[NOMBRE]`, `[PLAZO]` y lo que la política marca como **POR DECIDIR** y **CONFIRMAR**; elegir la base de cada dato (fila 2) |
| 2 | **Base para tratar** los datos de cada persona | Solo se muestra a quien no puede estar vivo; no hay una base escrita (interés legítimo, fuente pública, investigación) | ◐ | Confirmar la base propuesta: interés legítimo (art. 13, letra d), atendiendo toda oposición. Publicar nombres de personas fallecidas queda como **riesgo abierto** (§7, pregunta 3) |
| 3 | **Acceso**: la persona pide ver qué se tiene de ella | Se pide en `/s/{id}/` y espera en `php bin/solicitudes.php`. `php bin/persona.php acceso <id>` imprime en JSON la ficha, sus sucesos, registros, colecciones y organizaciones. Los parientes salen como cantidades y de los pedidos de retiro no se dice quién los pidió ni qué escribió | ◐ | **Cómo se comprueba que quien pide es la persona** (o su familiar) antes de mandarle el resultado: imprime también lo que un visitante no ve. Las salidas posibles están en [`SOLICITUDES.md`](url-routing/docs/SOLICITUDES.md); **decidido el 11 de noviembre de 2026**: pedir un dato que está en la ficha pero no se muestra y responder solo al mismo correo; falta ponerlo en práctica. A la persona se le manda un resumen legible (`persona.php resumen` da el borrador, se revisa a mano); lo oculto solo por una **entrega con clave** (enlace y clave por dos medios), decisión de quien administra en cada caso. Y ensayarlo con datos reales ([`ENSAYO-SOLICITUDES.md`](url-routing/docs/ENSAYO-SOLICITUDES.md)) |
| 4 | **Rectificación** | Se pide en `/s/{id}/`. `php bin/persona.php rectificar <id> tabla.columna=valor` corrige un campo (nombres, apellidos, sexo, la fecha o la descripción de un suceso que es solo de la persona), dice si el cambio la oculta o la muestra a un visitante y lo anota (`rectificaciones_persona`: persona, fecha, campo y pedido, **nunca los valores**). Lo demás sigue a mano ([`SOLICITUDES.md`](url-routing/docs/SOLICITUDES.md), «Rectificar»). El panel `/0/4/` lista y cierra las solicitudes; corregir sigue siendo por línea de comandos | ◐ | Falta ensayarlo con datos reales |
| 5 | **Supresión** | «Retirar» **oculta**. Borrar de verdad: `php bin/persona.php suprimir <id> [--pedido=N] --confirmar`, en una transacción, con un registro sin el nombre y `reaplicar` si se restaura una copia vieja. Lista los textos libres que nombran a la persona **para leerlos a mano** (no los toca) | ◐ | Ensayarla con datos reales (sobre una copia restaurada, no sobre producción). Leer esos textos. Confirmar tres decisiones que tomé yo: se **borra** (no se anonimiza), los **registros** se conservan, los **sucesos compartidos** se conservan con ella fuera |
| 6 | **Oposición** | El formulario `/r/{id}/` con el motivo «habla de mí» o «de un familiar fallecido» | ✅ | Solo atender dentro del plazo |
| 7 | **Portabilidad** | El propietario exporta a GEDCOM una colección (`/{id}/3/`); un visitante no puede | ◐ | Nada para las fichas: solo aplica a datos que la propia persona entregó y que se tratan con su consentimiento (art. 9) |
| 8 | **Bloqueo temporal** mientras se revisa | El estado «oculto» hace justo eso. A las 24 horas se aplica solo, **cuando el cron del servidor lleve `--ocultar`** (decidido; falta instalarlo) | ✅ | La ley lo llama bloqueo (arts. 8 ter y 11): hay 2 días hábiles para responder si es fundado, y mientras tanto no se usan los datos. Falta instalar el cron, y atender a mano el que llegue por `/s/{id}/`. En `/q/{id}/` se pide con una casilla (#1633) |
| 9 | **Plazo de respuesta** | Los términos prometen [30] días corridos para responder a una solicitud de datos (plazo interno **provisional**, fijado el 30 de noviembre de 2026) y [10] días hábiles para un pedido de retiro | ◐ | Los 30 días coinciden con el art. 11, que además pide **acusar recibo**, responder por escrito, guardar el respaldo y, si se niega, dar la razón y decir que hay 30 días hábiles para reclamar ante la Agencia |
| 10 | **Decisiones automatizadas** sobre personas | Ninguna. El filtro de difamación solo marca para quien revisa; decide una persona | ✅ | — |
| 11 | **Seguridad** | HTTPS obligatorio, un solo secreto que se rota, cabeceras, limitador, sin contraseñas de visitantes, sin pagos. **Sin cifrado de la base en reposo** (depende del servidor); las copias sí pueden cifrarse con age. Las entregas con clave guardan solo hashes y limitan intentos, aperturas y vigencia | ◐ | La política de copias está aprobada (paso 11 de [`DESPLIEGUE.md`](url-routing/docs/DESPLIEGUE.md): 30 días, fuera del servidor, sin cifrar por ahora); falta programar `bin/copias.php` y `--vigilar` en el cron. Si algún día se cifran, decidir dónde vive la clave privada |
| 12 | **Avisar de una vulneración** a la Agencia y a las personas | [`SECURITY.md`](SECURITY.md) dice cómo **reportarle** una falla al mantenedor. Para cuando **ya pasó** hay un borrador, [`SI-HAY-UNA-FUGA.md`](SI-HAY-UNA-FUGA.md): detectar, contener (rotar el token cierra todas las sesiones), evaluar, avisar, anotar | ◐ | Ensayarla y completar los contactos. A quién se avisa y cuándo ya está anotado (art. 14 sexies) |
| 13 | **Registro de lo que se trata** | §3 de este documento | ◐ | Pasarlo a un lugar estable y mantenerlo al día |
| 14 | **Conservación limitada** | Los pedidos de retiro tienen `--depurar` (12 meses; ya está en el cron de [`DESPLIEGUE.md`](url-routing/docs/DESPLIEGUE.md), falta instalarlo en el servidor; igual las solicitudes de datos con `bin/solicitudes.php --depurar`). Caducan las sesiones, el hash de IP y el log de nginx. **No tienen plazo**: la ficha y sus sucesos, las direcciones de la tienda y el log de la aplicación. Las copias tienen 30 días (aprobado el 22 de noviembre de 2026) | ◐ | Decidir un plazo para esos tres y poner `--depurar` en el cron (§5, punto 2) |
| 15 | **Encargados y transferencias** | El servidor es un VPS de un proveedor. **País decidido: Chile** (24 de diciembre de 2026) | ◐ | Elegir el proveedor y tener con él un contrato que diga qué datos trata, para qué y por cuánto tiempo (art. 15 bis) |
| 16 | **Datos de categorías especiales** | Genéticos o de salud no se piden. Un acta puede decir la causa de una muerte, una religión o un origen | ❔ | Mirar si alguna ficha o registro lo dice (§7, pregunta 4) |
| 17 | **Menores** | Los vivos no se muestran, así que no hay fichas de niños visibles. El formulario de retiro pide un correo a quien sea | ✅ | — |
| 18 | **Cookies** | Solo la técnica, solo si usas un formulario o entras como propietario ([`ACCESO.md`](url-routing/docs/ACCESO.md)) | ✅ | Decir lo mismo en la política |
| 19 | **Delegado o modelo de cumplimiento** | Una persona administra todo | ✅ | Nada: son voluntarios (arts. 49 y 50) |
| 20 | **Razones sociales con nombre propio** (guías históricas) | Las que llevan un nombre de pila **o un apellido común** se ocultan como una persona (#233, #493, lista `GivenNames`); el #321 corrigió que una persona se guarde como empresa y se salte el filtro. Un nombre tras «San», «Santa», «Saint» o «St.» se salta (el negocio lleva el nombre de un santo) | ◐ | Es una heurística con tres límites que se aceptan o se ajustan en la lista: se escapa el apellido que no está en ella (los que también son palabras corrientes, como «Flores» o «Torres», se dejaron fuera a propósito); se oculta de más la palabra que también es nombre sin santo delante («Florería Rosa»); y se **muestra** «Ferretería San José» aunque el dueño se llame José |
| 21 | **Personas vivas sin fechas** | Quien no tiene fechas se oculta, salvo que un suceso de hace 110 años o más, suyo o de un descendiente, pruebe que es antiguo (decidido el 24 de diciembre de 2026; antes se mostraba) | ✅ | — |

---

## 5. Lo que bloquea abrir el sitio y lo que puede esperar

**Antes de abrir** (sin esto, el sitio no debería recibir público):

1. **Política de privacidad escrita y términos completos**, con un medio de contacto que
   alguien lea: son los formularios `/s/{id}/` y `/r/{id}/` (el sitio no tiene correo, y basta con un formulario: art. 14 ter).
2. **Plazos de conservación** decididos para las direcciones de la tienda y los logs
   de la aplicación (el de las copias, 30 días, ya está aprobado), y `--depurar` puesto en el cron de los
   pedidos de retiro (ya existe, con 12 meses como valor inicial).
3. **Una forma de ver, corregir y borrar de verdad** cuando alguien lo pida y corresponda, con
   registro. Ya existe (`/s/{id}/`, `bin/solicitudes.php`, `bin/persona.php`). Para borrar, `suprimir`: se borra a la persona, sus sucesos
   propios, sus vínculos y su lugar en colecciones y organizaciones; sus hijos conservan
   su fila; se conservan los registros y los sucesos compartidos; el registro no lleva el
   nombre. Falta **ensayarla con datos reales** ([`ENSAYO-SOLICITUDES.md`](url-routing/docs/ENSAYO-SOLICITUDES.md)) y
   ponerla en práctica: **cómo se comprueba quién pide** está decidido (11 de noviembre) pero no usado todavía.
4. **Servidor y responsable** decididos y puestos. El responsable es una persona natural (22 de noviembre) y el
   servidor estará en Chile (24 de diciembre); faltan el nombre del responsable y el proveedor (ver «Decisiones»).
5. **Una hoja de «si hay una fuga»** de una página: hay un borrador, falta ensayarla.

**Puede esperar a después de abrir:**

- Cifrado de la base en reposo (las copias pueden cifrarse con age, pero por ahora no se cifran), y poner
  `bin/copias.php` en el cron (el script ya existe).
- Un registro de actividades más fino que el de §3.

---

## 6. Plan de 31 días

| Cuándo | Qué | Quién |
|---|---|---|
| **Semana 1** (31 oct – 6 nov) | Abrir el texto oficial y responder las preguntas de §7. Decidir país del servidor, responsable y plazos de conservación | Persona a cargo |
| **Semana 2** (7 – 13 nov) | Redactar la política de privacidad y completar los términos con los datos reales | Claude propone el borrador; la persona a cargo lo ajusta |
| **Semana 3** (14 – 20 nov) | Ensayar `bin/persona.php` con datos reales y escribir el procedimiento de acceso (incluida la comprobación de quién pide), de supresión y de rectificación | Claude propone el procedimiento; la persona a cargo prueba la herramienta |
| **Semana 4** (21 – 27 nov) | La hoja de «si hay una fuga». Probar de punta a punta: pedir un retiro, recibir el aviso por correo de cron, atender una solicitud de borrado | Persona a cargo con Claude |
| **28 nov – 1 dic** | Repasar este documento fila por fila y poner la fecha en cada ❌ que se decida dejar | Persona a cargo |

---

## 7. Lo que dice la ley, pregunta por pregunta

Leído el 24 de diciembre de 2026 en una [copia no oficial](https://www.informatica-juridica.com/ley/ley-no-21-719-de-14-de-noviembre-de-2024/).
Es una lectura del equipo, no asesoría legal. Antes de abrir el sitio conviene comparar estos artículos
con <https://www.bcn.cl/leychile/navegar?idLey=21719>. Cada respuesta cambia una fila de §4.

1. **Vigencia.** Rige desde el 1 de diciembre de 2026, sin otra fecha para las obligaciones de un
   responsable privado (art. 1° transitorio). **Abierto:** si prosperó la moción que la modifica
   (Boletín 18.060-07).
2. **Personas fallecidas.** Los derechos los ejercen sus **herederos** (art. 4). No fija hasta cuándo. No
   pueden acceder, rectificar ni suprimir si la persona lo prohibió expresamente. (Filas 2 y 5.)
3. **Investigación histórica o genealógica.** Reconoce un interés legítimo si el fin es **exclusivamente**
   histórico y de interés público, y deja guardar los datos sin plazo; pero para publicar pide
   **anonimizar** antes (art. 16 quinquies). Un sitio que publica nombres no puede apoyarse solo en esa
   regla. **Abierto, y es el riesgo principal:** se propone usar el interés legítimo general (art. 13, letra d),
   que no puede afectar los derechos de la persona, y atender toda oposición. (Fila 2.)
4. **Datos sensibles.** Sí lo son el origen étnico, la religión y la salud (art. 2, letra g). Sin consentimiento
   solo se tratan en casos contados (art. 16), y el interés legítimo general **no** es uno de ellos: lo prudente
   es no publicarlos. (Fila 16.)
5. **Portabilidad.** Solo para datos que la persona entregó y que se tratan con su consentimiento (art. 9).
   (Fila 7.)
6. **Delegado y modelo de cumplimiento.** Voluntarios (arts. 49 y 50). No se encontró ninguna obligación de
   inscribirse ante la Agencia. (Fila 19.)
7. **Plazos.** 30 días corridos, prorrogables una vez por hasta 30 más. Un bloqueo temporal fundado se
   responde en 2 días hábiles, y mientras no se resuelve no se usan esos datos (art. 11). (Filas 8 y 9.)
8. **Vulneraciones.** A la Agencia, «sin dilaciones indebidas» y sin un número de horas, si hay un riesgo
   razonable para las personas. También a los afectados si son datos sensibles, de menores de 14 años o
   económicos. Hay que llevar un registro (art. 14 sexies). (Fila 12.)
9. **Conservación.** No hay un plazo máximo en números: solo el tiempo necesario para el fin, y después
   suprimir o anonimizar (art. 3, letra c). La política debe decir el período (art. 14 ter, letra i). (Fila 14.)
10. **Encargados y transferencias.** Con el servidor fuera de Chile haría falta un país adecuado o garantías
    por contrato (arts. 27 y 28); con el servidor en Chile, no. En los dos casos, un contrato con el proveedor
    (art. 15 bis). (Fila 15.)
11. **Medio de contacto del responsable.** Basta el domicilio postal, **o** un correo, **o** un formulario
    (art. 14 ter, letra c). Lo que sí hay que publicar es quién es el responsable (letra b). (Fila 1.)
12. **Evaluación de impacto.** Es obligatoria, antes de empezar, si el tratamiento es masivo o a gran escala
    (art. 15 ter), y no hacerla es una infracción gravísima (art. 34 quáter, letra k). **Abierto:** la copia no
    dice desde cuántas personas; la Agencia debe publicar una lista orientativa. Hay un **borrador** con las decisiones por tomar:
    [`EVALUACION-DE-IMPACTO.md`](EVALUACION-DE-IMPACTO.md).

---

## 8. Lo que no pude comprobar

- **El texto oficial de la ley.** `bcn.cl` rechaza las consultas de la sesión (error 401). Lo de §2 y §7
  sale de una copia que publica un tercero, sin comparar con la oficial. Tampoco se buscaron
  reglamentos ni instrucciones de la Agencia.
- **Cómo se comporta el sitio en un servidor real.** Los datos de §3 salen del
  código y de las migraciones; lo que hace nginx o el sistema (log de acceso,
  rotación) sale de los scripts de [`vps-setup/`](vps-setup/README.md) y del
  ejemplo de nginx, no de un servidor encendido.
- **El volumen de datos.** No hay un catálogo real en el repositorio, así que no
  se sabe cuántas fichas, cuántas razones sociales con nombre propio ni cuántos
  datos de categorías especiales hay.

Documentos relacionados: [`PRIVACIDAD-Y-HONRA.md`](PRIVACIDAD-Y-HONRA.md),
[`TERMINOS-DE-USO.md`](TERMINOS-DE-USO.md), [`RECLAMOS.md`](RECLAMOS.md),
[`PREGUNTAS-PARA-ABOGADO.md`](PREGUNTAS-PARA-ABOGADO.md), [`SECURITY.md`](SECURITY.md),
[`POLITICA-DE-PRIVACIDAD.md`](POLITICA-DE-PRIVACIDAD.md) (borrador), [`SI-HAY-UNA-FUGA.md`](SI-HAY-UNA-FUGA.md) (borrador),
[`mortalidad-historica/PRIVACIDAD.md`](mortalidad-historica/PRIVACIDAD.md) (qué hace esa carpeta con causas de muerte y qué decidir antes de ponerla junto a una ficha).
