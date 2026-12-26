# Privacidad, honra y honor: por qué importan en este proyecto

Este repositorio existe para construir una plataforma de genealogía, y una
plataforma de genealogía es, antes que nada, **un lugar donde se escribe sobre
personas**: sobre los vivos y sobre los muertos, sobre sus nombres, sus
familias, sus enfermedades, sus pleitos y sus secretos. Este documento explica
por qué la privacidad y la honra no son un requisito más, sino la condición
para que el proyecto pueda existir.

## La lección que ya nos costó un proyecto

Hace años, el autor de este repositorio tuvo que cerrar una plataforma de
genealogía anterior. Algunos usuarios la usaron para publicar mensajes contra
una persona de Concepción. Esa persona reclamó ante la Universidad de
Concepción y el decano citó al autor a conversar. En ese momento la persona no
tenía cargos: ante la ley era inocente, y la plataforma estaba siendo usada para
difamarla. Que años después haya resultado condenada no cambia nada: la
plataforma no tenía cómo saber si lo que se decía era cierto, ni cómo evitar que
se publicara sin que nadie lo revisara. El detalle está en
[`defamatory-content-review/docs/ORIGEN.md`](defamatory-content-review/docs/ORIGEN.md).

De ahí salen tres certezas que guían todo lo demás:

1. **El daño lo hace un texto, no una palabrota.** «Fulano estafó a mi
   familia» destruye una reputación sin una sola grosería.
2. **La plataforma responde por lo que publica, aunque lo escriba otro.** El
   reclamo no fue contra los autores de los mensajes, sino contra quien
   mantenía el sitio.
3. **Lo que hoy parece cierto no da derecho a publicarlo.** Un sitio de
   genealogía no es un tribunal ni un diario.

## Qué protegemos

| Concepto | Qué es | Ejemplo en genealogía |
|---|---|---|
| **Honra** | La reputación de una persona: cómo la ven los demás. | «Era un ladrón», escrito en la ficha de un abuelo. |
| **Honor** | El aprecio que una persona tiene de sí misma y su dignidad, que un insulto hiere aunque nadie más lo crea. | Un apellido real tratado como insulto: «Cerda», «Bastardo». |
| **Vida privada** | Lo que no es de interés público, aunque sea verdad. | Una infidelidad, un hijo fuera del matrimonio, una adopción, un suicidio. |
| **Datos personales** | Todo dato de una persona identificable. | Nombre, dirección y teléfono de una guía telefónica de 1975. |
| **Datos sensibles** | Los que exponen lo más íntimo: salud, vida sexual, origen étnico, creencias. | «Murió de sida», «era esquizofrénica», «la familia era judía». |
| **Honra de la familia y de los muertos** | Difamar a un difunto daña a sus descendientes vivos. | «Su bisabuelo fue un asesino», leído por sus bisnietos. |

## Por qué en genealogía pesa más

- **Vivos y muertos van en el mismo árbol.** Una ficha de 1890 enlaza con la de
  un nieto que vive hoy. Lo que se dice del abuelo alcanza al nieto.
- **Se hereda lo más íntimo.** Enfermedades, filiación, adopciones, hijos no
  reconocidos y causas de muerte son datos sensibles de varias generaciones a la vez.
- **Los registros históricos traen acusaciones.** Expedientes judiciales,
  crónicas policiales y actas tienen condenas y delitos. Pueden ser ciertos y aun
  así dañar a una familia viva, o pueden ser de **otra persona con el mismo nombre**.
- **Los apellidos son linajes.** Un apellido que coincide con un insulto no es un
  insulto: tratarlo como tal humilla a una familia entera.
- **Es colaborativo y permanente.** Cualquiera escribe sobre el antepasado de
  otro, y lo publicado queda indexado por años.

## Cómo se traduce en el proyecto

| Principio | Dónde está hoy |
|---|---|
| **Un apellido nunca es un insulto por sí solo.** | `defamatory-content-review`: `nameCollision` manda a revisión, nunca rechaza un linaje real. |
| **Nadie es acusado sin fuente.** Imputar delitos, enfermedades o vida privada va siempre a revisión humana. | `defamatory-content-review`: patrones de acusación (`AccusationPatternsTest`). |
| **Lo íntimo de un tercero no se publica sin revisión**: orientación sexual, filiación, salud, suicidio, religión, origen étnico, opinión política. | `defamatory-content-review`: patrones de datos sensibles (`SensitiveDataPatternsTest`). |
| **Nadie publica el RUT, el teléfono, el correo ni la dirección de otro.** | `defamatory-content-review`: `PersonalData` (tipo `privado`), en cualquier idioma. |
| **Nada que publique la plataforma escapa al filtro.** | `marcalibros-plataforma-pos-brand-identity/app`: el texto de cada marcalibro (se comparte por enlace) pasa por `LabelPolicy`. |
| **Un insulto disfrazado sigue siendo un insulto.** | `EvasionCleaner`, `MaskedTerms`, letras sueltas y repetidas, signos. |
| **Las personas vivas son privadas por defecto.** | `url-routing`: `AccessPolicy` y `Privacidad`. Sin defunción y nacida hace menos de 110 años, se muestra como «Persona viva»; quien no tiene fechas o no está en ninguna colección pública, como «Persona privada» (ver `url-routing/docs/ACCESO.md`). |
| **Quien murió hace poco tampoco se muestra.** | Menos de 50 años desde la muerte: `Privacidad::ANIOS_DEFUNCION` en `url-routing` y `Privacy::YEARS_SINCE_DEATH` en `phone-directory`. |
| **Nada se publica sin que alguien lo decida.** | `url-routing`: un árbol nuevo es privado, y un acta o una descripción no se ve hasta que el propietario la publica en `/0/5/`. |
| **Una ficha no se encuentra por casualidad.** | `url-routing`: las páginas que nombran personas llevan `noindex`, y el GEDCOM solo lo baja el propietario. |
| **Un registro que delata a un vivo tampoco se muestra.** | `url-routing`: sucesos y registros con un participante vivo dan 404. |
| **Un teléfono de una guía reciente no se publica.** | `phone-directory`: `Privacy`. La base y el enlazador solo devuelven entradas de guías de hace más de 92 años (en 2026, hasta 1933); una guía sin año conocido se oculta, salvo la entrada de quien el propietario marca como fallecido, con su comprobante, si murió hace más de 50 años (ver `phone-directory/README.md`). |
| **El filtro propone, una persona decide.** | Las decisiones `review` necesitan una cola y alguien que la atienda. |
| **Lo que promete el marketing se compara con lo que hace el producto.** | [`marketing/VERIFICACION.md`](marketing/VERIFICACION.md): frase por frase, qué respalda este repositorio y qué no. |

## Cabos sueltos

Están identificados y hay que resolverlos antes de abrir la plataforma al público:

1. **En `url-routing` solo pasa por el filtro lo que se escribe en el sitio.** Son los
   pedidos de retiro y el nombre y la descripción de una colección, que solo cambia el
   propietario: un nombre marcado no se guarda hasta que confirma que lo leyó, y una
   descripción no se muestra hasta que la publica (#1801). **Falta lo importado**: entra
   por semillas e importaciones sin pasar por el filtro. Un visitante no ve sus actas ni sus
   descripciones hasta que el propietario las lee, pero los nombres de colecciones,
   organizaciones y lugares se ven sin revisión. Si algún día escribe alguien más
   (notas, biografías, pies de foto), **todo** texto libre tiene que pasar por
   `ChatLineReviewer`, y lo que quede en `review` no se muestra hasta que alguien lo apruebe.
2. **`phone-directory` guarda nombre, dirección y teléfono de guías de hasta
   1975.** Muchas de esas personas viven. Resuelto en la librería: la base y el
   enlazador solo devuelven entradas de guías de hace más de 92 años (quien
   figura en una guía era adulto entonces, y se presume viva a una persona 110
   años desde su nacimiento), y enlazar ediciones tampoco arma el perfil de
   quien podría vivir (`Privacy`). Quien lee la base como propietario, como lo
   hace la línea de comandos, lo ve todo, así que **nada de ahí se publica sin
   pasar por la vista de visitante**. Se puede marcar a una persona fallecida
   entrada por entrada para mostrar una guía reciente (`markDeceased`): pide el
   comprobante y un año verosímil, solo la hace quien tiene la base, y el
   comprobante no sale con la entrada. Esa entrada no se muestra si murió hace menos de 50 años, ni mientras
   otra que pueda estar viva (un pariente) tenga el mismo teléfono o la misma
   dirección exacta; se muestra cuando esa otra también está marcada o es de una
   guía lo bastante antigua. No mira el apellido, y oculta de más antes que de
   menos. Las razones sociales
   que llevan un nombre de pila («Panadería Juan Pérez») se ocultan igual que
   una persona (#233): se reconocen por una lista de los nombres más comunes
   entre 1930 y 1975 en los seis idiomas y por una lista corta de los apellidos
   más comunes de cada uno (`GivenNames`), así que también se oculta la empresa
   con solo el apellido («Panadería Pérez»). Dejé fuera los apellidos que son
   también palabras corrientes («Flores», «Torres», «Costa»), para no ocultar
   «Hotel Torres del Paine»; y un nombre que va justo después de «San», «Santa»,
   «Saint» o «St.» se salta, porque ese negocio lleva el nombre de un santo
   («Farmacia San José»). Es una heurística: se sigue escapando el apellido que
   no está en la lista, y se sigue ocultando de más la palabra que también es
   un nombre sin santo delante («Florería Rosa»). Lo contrario también pasa:
   «Ferretería San José», cuyo dueño se llama José, se muestra.
   Cuando el filtro oculta una empresa por error («Farmacia Rosa»: la flor), quien
   tiene la base puede marcarla como publicable (`markPublishable`, o
   `bin/phonedir publishable`): pide el comprobante, solo la hace el propietario
   y el comprobante no sale con la empresa; una marca equivocada publica el
   nombre, la dirección y el teléfono de alguien vivo.
3. **Textos largos.** Resuelto: el endpoint de moderación acepta hasta 10.000
   caracteres y revisa por párrafos lo que pasa de 2.000 (`LongText`). Un texto
   más largo que eso hay que mandarlo en varias partes.
4. **Denuncia, retiro y registro** (el recorrido paso a paso está en
   [`RECLAMOS.md`](RECLAMOS.md)). En `url-routing/`, cada página pública de
   genealogía lleva «Pedir el retiro de esta página» (`/r/{id}/`, sin cuenta).
   El propietario decide en `/0/3/` si la oculta mientras revisa, la retira o
   rechaza el pedido, y cada paso queda registrado con fecha y nota (ver
   [`url-routing/docs/ACCESO.md`](url-routing/docs/ACCESO.md)). En
   `sistema-nuevo/`, las notas del panel pasan por el filtro y cada guardado
   queda en un registro (quién, cuándo y qué decidió el filtro). Para no dejar un
   pedido esperando, `bin/pedidos-retiro.php` está hecho para cron: lista los
   pedidos pendientes (sin quién los pidió ni qué escribió), marca el que pasó
   del plazo (24 horas por omisión) y, solo si se activa con `--ocultar`, oculta
   los vencidos mientras se revisan y lo anota en el registro. Ocultar no es
   automático por defecto porque quien pide un retiro podría bajar una página si
   el propietario no contesta a tiempo: es una decisión suya, y el 26 de octubre
   de 2026 la tomó: activarlo. Falta escribirle a
   quien lo pidió (el propietario responde por correo, por su cuenta). Una persona retirada ya no se nombra
   en las demás páginas; un apellido, una organización o una colección retirados
   sí siguen nombrados donde los enlaza una persona.

   **Pedir ver, corregir o borrar los datos de una persona** es otro recorrido
   (el paso a paso está en
   [`url-routing/docs/SOLICITUDES.md`](url-routing/docs/SOLICITUDES.md)). Cada
   página de una persona enlaza a `/s/{id}/`, un formulario sin cuenta cuyo envío
   **no entrega, cambia ni borra nada**: la solicitud espera en
   `bin/solicitudes.php` (que, hecho para cron, no dice quién pidió ni qué
   escribió, y puede avisar en cuanto llega una con `--solo-nuevas`) hasta que
   quien administra comprueba quién pide. Se contesta con un resumen legible
   (`persona.php resumen` da el borrador, que se revisa a mano); lo que el sitio oculta a un visitante solo se entrega con
   una **entrega con clave** (`bin/persona.php entrega`): un enlace y una clave
   que se mandan por dos medios, con 7 días de vida, 3 aperturas y 5 claves
   malas, y de las que solo se guardan los hashes. Corregir un dato lo hace
   `bin/persona.php rectificar`, que avisa si el cambio oculta o muestra a la
   persona, y lo anota sin guardar los valores. Borrarla, `suprimir`. El correo
   y el texto de quien pidió se borran 12 meses después de cerrada la solicitud
   (`--depurar`). Las copias de seguridad traen lo que el sitio oculta: se
   hacen con `bin/copias.php`, que puede cifrarlas con age para que el propio
   servidor no pueda descifrarlas.
5. **Términos de uso** que prohíban imputar hechos a terceros y publicar sus datos
   sensibles, y que digan qué pasa con quien lo haga. Hay un borrador en
   [`TERMINOS-DE-USO.md`](TERMINOS-DE-USO.md), con lo que falta decidir marcado.
6. **Acusaciones en otros idiomas.** Español e inglés tienen los patrones
   completos; portugués, francés, italiano y alemán, los básicos (delito,
   condena, salud, vida privada, orientación sexual), sin revisión de un
   hablante nativo. Los otros 27 idiomas sólo detectan insultos.

El mapa completo de lo que cubre el filtro y lo que no está en
[`defamatory-content-review/docs/RIESGOS.md`](defamatory-content-review/docs/RIESGOS.md).

## Marco legal chileno (orientativo)

No es asesoría legal: el propietario decidió no consultar a un abogado (26 de octubre de 2026, confirmado el 24 de diciembre).
Las preguntas, con las que ya tienen respuesta, están en
[`PREGUNTAS-PARA-ABOGADO.md`](PREGUNTAS-PARA-ABOGADO.md).

- **Constitución, art. 19 N° 4**: asegura el respeto y la protección de la vida
  privada y de la honra de la persona y de su familia, y la protección de sus
  datos personales.
- **Código Penal, arts. 412 a 431**:
  - La **calumnia** es imputar un delito determinado y falso. Las cometidas por
    escrito y con publicidad, como las de un sitio web, tienen penas mayores.
  - La **injuria** es toda expresión que deshonre, desacredite o menosprecie.
  - La calumnia o injuria contra un difunto puede perseguirla su familia.
  - Sigue sin confirmar el alcance exacto de estos artículos y de la prueba de la
    verdad.
- **Ley 19.628**, sobre protección de la vida privada: regula los datos personales
  y define como **sensibles** los de salud, vida sexual, origen racial, creencias
  y opiniones políticas, entre otros.
- **Ley 21.719**: modifica la 19.628 desde el 1 de diciembre de 2026, con más
  obligaciones y una agencia fiscalizadora. Los herederos de una persona fallecida
  pueden ejercer sus derechos. Lo que exige, artículo por artículo, está en §7 de
  [`CUMPLIMIENTO-LEY-21719.md`](CUMPLIMIENTO-LEY-21719.md).

## En una frase

Cada ficha de este proyecto es la historia de una familia real. Publicamos lo que
honra esa historia y le sirve a quien la investiga, y nada que pueda herir a
alguien que no está ahí para defenderse.
