# Solicitudes de acceso, rectificación y supresión de una persona

Qué hace quien administra el sitio cuando alguien pide **ver qué se tiene de él o de ella**, que se **corrija**
un dato o que se **borre**. Es el recorrido de esos tres derechos; el de **retirar una página** (el formulario
`/r/{id}/`) está en [`RECLAMOS.md`](../../RECLAMOS.md), y las herramientas, en
[`ACCESO.md`](ACCESO.md) («Acceso y supresión de una persona»).

Lo que está marcado con **⚖️** no está decidido (ver
[`CUMPLIMIENTO-LEY-21719.md`](../../CUMPLIMIENTO-LEY-21719.md)): este documento no inventa un plazo ni un
requisito que la ley pueda tener. Los comandos de abajo se probaron el 11 de noviembre de 2026 contra la base
de demostración.

## El recorrido

| # | Qué pasa | Dónde |
|---|---|---|
| 1 | **Llega la solicitud.** Por el formulario de `/s/{id}/` (enlazado al pie de la página de cada persona). [`TERMINOS-DE-USO.md`](../../TERMINOS-DE-USO.md) ya no ofrece un correo: el sitio **no tiene correo de contacto** (decidido el 30 de noviembre de 2026), así que el formulario es la única vía. El formulario no entrega, cambia ni borra nada: la solicitud espera. Léela en el panel (`/0/4/`, entrando como propietario: el mismo menú que los pedidos de retiro) o con `php bin/solicitudes.php` (lo que espera) y `--ver=N` (quién y qué). (`/r/{id}/` sirve para pedir el retiro o la oposición; si pide además borrar, se atiende aquí.) **Anota la fecha y la hora en que llegó**: de ahí corre el plazo ⚖️ (pregunta 7 de la sección 7 de `CUMPLIMIENTO-LEY-21719.md`). | `/s/{id}/` |
| 2 | **Comprobar que quien pide es la persona** (o, si ya falleció, un familiar) antes de mandar o cambiar nada. **⚖️ Sin decidir**: ver la sección siguiente. | — |
| 3 | **Encontrar el id.** Busca por nombre en `/b/10/{texto}/` **entrando como propietario** ([`ACCESO.md`](ACCESO.md), «Entrar como propietario»): un visitante no ve a una persona que puede estar viva, y es justo quien suele pedir. Con homónimos, confirma por fechas y lugares, no solo por el nombre. | `/b/10/…` |
| 4 | **Acceso.** `php bin/persona.php acceso <id>` (JSON). Mira abajo qué contiene y qué no. | servidor |
| 5 | **Rectificación.** En el panel (`/0/4/`), «Simular una corrección» dice qué haría `php bin/persona.php rectificar` (y si cambia lo que ve un visitante) sin cambiar nada; hacerla es el comando con `--confirmar`. A mano, en una transacción y con un respaldo antes, y después `php bin/persona.php rectificacion <id> <tabla.columna> [--pedido=N]`: sección «Rectificar». | base de datos |
| 6 | **Supresión.** `php bin/persona.php suprimir <id> [--pedido=N]` (simulación) y luego `--confirmar`. Retirar **no** es borrar. | servidor |
| 7 | **Responder** a quien pidió, por una persona y no por el sitio (que no escribe solo): sección «Qué responder». | correo |
| 8 | **Anotar**: cuándo llegó, cuándo se respondió y qué se hizo, **sin copiar los datos de la persona** a la nota. Si llegó por el formulario, ciérrala: con los botones del panel (`/0/4/`) o con `php bin/solicitudes.php --atender=N --nota='…'` (o `--rechazar=N` si no se pudo comprobar quién pedía). Cerrarla solo la marca: no entrega, corrige ni borra nada. | `/0/4/`, `bin/solicitudes.php`, fuera del repositorio |

### Qué trae `acceso`

Una persona con el id dado, en JSON: `persona` (la ficha, con `viva` y las fechas de alta y de cambio),
`familiares` (**solo cantidades**: si tiene padre y madre registrados, cuántos hijos y otros vínculos; los
nombres de los parientes son datos de ellos), `sucesos` (con descripción y su papel en cada uno), `registros`
que los documentan, `colecciones` y `organizaciones` en las que está, `ids_que_redirigen_a_ella`,
`pedidos_de_retiro` (número, motivo y estado: **no** quién los pidió ni qué escribió), `correcciones` (qué campo se
corrigió y cuándo: **no** los valores) y `generado_en`.

**No trae los textos libres** que la nombran sin estar ligados a ella (la descripción de otro suceso, el título
de un registro, la nota de una colección). Para verlos, corre la simulación `php bin/persona.php suprimir <id>`
**sin** `--confirmar`: imprime esa lista (tabla, columna e ids) y termina con «Nada cambió». Esos textos hay que
leerlos a mano, y la búsqueda que los encuentra es una red con agujeros (un apodo, una falta de ortografía).

## Comprobar quién pide ⚖️

`acceso` imprime también lo que un visitante **no** ve. Una solicitud falsa podría usarse para sacar esos datos,
sobre todo los de una persona viva, que es justo lo que el sitio oculta. **Decidido el 11 de noviembre de 2026:** pedir un dato que solo la persona sabría y que **no esté en lo que se
muestra** (un dato de la ficha que el sitio no publica), y responder **solo al correo desde el que se escribió**,
sin recoger documentos nuevos. Falta ponerlo en práctica y ensayarlo con datos reales. Las demás salidas, con lo que
cuestan, para tenerlas delante:

| Salida | Protege de | Cuesta |
|---|---|---|
| Responder solo al correo desde el que se escribió | Nada de la identidad: demuestra que quien escribe controla ese buzón, no que sea la persona | Nada |
| Pedir un dato que solo la persona sabría **y que no esté en lo que se muestra** | Quien solo copió lo público | Hay que tener ese dato en la ficha; y pedirlo puede revelar el dato |
| Pedir copia de un documento de identidad | Casi todo, si se revisa | Se recogen datos **nuevos** (lo contrario de guardar lo mínimo) y hay que decidir dónde se guardan y cuándo se borran |
| Responder con lo que cualquier visitante ya ve, y confirmar si hay algo más | Filtrar lo oculto | La persona no recibe todo lo que pidió |
| Si ya falleció: pedir el parentesco | Un tercero que se hace pasar por familiar | Qué prueba basta ⚖️ |

Pedir el dato puede revelarlo: no lo nombres en la pregunta («dime una fecha o un lugar de la ficha que no sea
pública», no «¿naciste en X?»). Si no responde bien, o la ficha no tiene un dato así, **la salida de `acceso` no se
manda**: sirve para que quien administra mire qué hay, y se responde con lo que cualquier visitante ya ve.

## Rectificar

Un dato cambiado de la ficha puede cambiar **quién la ve** (una fecha de nacimiento nueva puede dejar a la persona
como «Persona viva»). Hay un comando para los datos que más se piden, y todo lo demás se hace a mano.

**Con el comando** (`bin/persona.php rectificar`). Primero **respaldo** ([`DESPLIEGUE.md`](DESPLIEGUE.md)). Sin
`--confirmar` solo cuenta lo que haría, y lo cuenta de verdad: hace el cambio dentro de una transacción y la deshace.

```
php bin/persona.php rectificar <id> personas.apellidos='Quintana Soto' [--pedido=N]                # simulación
php bin/persona.php rectificar <id> personas.apellidos='Quintana Soto' [--pedido=N] --confirmar    # lo hace
php bin/persona.php rectificar <id> sucesos.fecha=1950-05-05 --suceso=<N> --confirmar              # un suceso suyo
```

- **Campos:** `personas.nombres`, `personas.apellidos`, `personas.sexo` (F, M o X), `sucesos.fecha` (AAAA-MM-DD, entre
  el año 1000 y hoy) y `sucesos.descripcion`. Con otro campo se niega y dice cuáles hay.
- **Los de `sucesos`** piden `--suceso=N` (los ids salen de `acceso`) y solo se aceptan si la persona es **el sujeto
  del suceso y el único**: un matrimonio tiene dos, y también son datos de la otra persona; ese se corrige a mano.
- **Un cambio, una fila:** cambia exactamente una fila, pone `actualizado_en = CURRENT_TIMESTAMP`, se niega si el valor
  ya es ese y anota la corrección en `rectificaciones_persona` (el campo, nunca los valores). El valor **no** se
  repite en la salida.
- **Dice quién la ve:** «CAMBIA lo que ve un visitante: la ve visible y ahora oculta» si, por ejemplo, la fecha nueva la
  hace pasar por una persona viva; mira eso antes de confirmar.
- **Apellidos:** no cambia `personas.grupo_id` (el grupo de ese apellido). Si el grupo ya no está en los apellidos
  nuevos, lo avisa para que lo revises (`bin/fusionar.php grupo` o `personas.grupo_id` a mano).
- Si lo que se corrige es «está viva» o «ya falleció», no es esto: es la marca de vida (`/{id}/5/`).
- Miras la página como visitante y como propietario.

**A mano**, para cualquier otro dato (los vínculos, los padres, el lugar de un suceso, un suceso compartido). Con
cuidado y en este orden:

1. **Respaldo** antes ([`DESPLIEGUE.md`](DESPLIEGUE.md)).
2. **Comprueba la fila** con el id (`SELECT … WHERE id = …`) antes de cambiarla.
3. **Una transacción**, un `UPDATE` por fila, y mira que diga **1 fila** antes de confirmar:

   ```sql
   BEGIN;
   UPDATE personas SET nombres = 'Rosa Elena', apellidos = 'Quintana Soto', actualizado_en = CURRENT_TIMESTAMP
    WHERE id = 6128473105;
   -- debe decir 1 fila; si no, ROLLBACK;
   COMMIT;
   ```

   El mismo patrón sirve para una fecha (`UPDATE sucesos SET fecha = '1950-05-05', actualizado_en = … WHERE id = …`)
   o una descripción. **Pon `actualizado_en = CURRENT_TIMESTAMP`** en la fila que cambió el contenido: es la fecha
   del mapa del sitio y no se mueve sola (migración `010_actualizado_en.sql`). Si cambia el apellido, mira también
   `personas.grupo_id`, el grupo de ese apellido.
4. **Si lo que se corrige es «está viva» o «ya falleció»**, no es un `UPDATE`: es la marca de vida, que tiene su
   página para el propietario (`/{id}/5/`, ver [`ACCESO.md`](ACCESO.md), «Personas que podrían estar vivas»).
5. **Mira la página** como visitante y como propietario.
6. **Anota en la base** qué campo se corrigió: `php bin/persona.php rectificacion <id> <tabla.columna> [--pedido=N]`
   (por ejemplo `personas.apellidos`). Queda en `rectificaciones_persona` con la persona, la fecha, el campo y el
   pedido, y **nunca el valor viejo ni el nuevo**: la nota no debe guardar el dato que se quiso corregir. La fila
   se conserva aunque la persona se suprima después, igual que `supresiones_persona`, y `acceso` la muestra
   (`correcciones`). La referencia de la solicitud y la fecha de respuesta siguen anotándose fuera del repositorio.

## Qué responder

Desde un correo tuyo, por una persona (el sitio no escribe solo ni tiene un correo propio). **Sin cifrar no se manda el JSON**:
el correo viaja en claro, y es la misma razón por la que el aviso de `bin/pedidos-retiro.php` no dice quién pidió
ni qué escribió. **Decidido el 12 de noviembre de 2026:** se manda un **resumen legible**, escrito a mano a partir de
`acceso`, sin JSON: lo que un visitante ya ve de esa persona, más las **cantidades** de lo demás (sucesos, registros,
colecciones, parientes) y qué campos se corrigieron. `php bin/persona.php resumen <id>` imprime un **borrador**: solo
cuentas, tipos y estados, **nunca una fecha, un lugar, una descripción, un título ni un nombre** (ni el de un pariente), así
que no puede dar por descuido algo que el sitio oculta. Léelo, ponle el saludo y mándalo; si ves que dice más de lo
que debe, no lo mandes. **Lo que el sitio oculta no se manda por correo.** Si la persona
necesita verlo, hay una **entrega con clave** (sección siguiente), que es una decisión tuya en cada caso, no el camino
por omisión.
Estos textos son un punto de partida; **el plazo de respuesta es provisional ⚖️**: 30 días corridos, un plazo interno que fijó la persona a cargo el 30 de noviembre de 2026 (no es el legal: compruébalo con el texto de la ley antes de firmarlo). Puedes prometerlo como «hasta [30] días corridos»:

- **Acceso.** «Recibimos tu solicitud el [FECHA]. Comprobamos [lo decidido en la sección anterior]. Esto es lo que
  tenemos de [NOMBRE]: [resumen]. Si algo no es correcto, dínoslo y lo corregimos.»
- **Rectificación.** «Recibimos tu solicitud el [FECHA]. Corregimos [qué dato] el [FECHA]. Puedes verlo en [enlace].»
- **Supresión.** «Recibimos tu solicitud el [FECHA]. Borramos la ficha de [NOMBRE]. Los sucesos que comparte con
  otras personas **se conservan** sin ella, porque también son datos de las otras. Una copia de seguridad puede
  guardarla hasta [PLAZO: 30 días, aprobado el 22 de noviembre de 2026 en `DESPLIEGUE.md`, sección 11 ⚖️].»
- **Si no se puede atender** (no se comprobó quién pide, o no hay nada de esa persona): dilo, con la razón.

Los textos tipo en 16 idiomas de [`respuestas-tipo/`](respuestas-tipo/README.md) son solo para **retiros**; para
estas solicitudes todavía no hay.

### Entrega con clave

Para que una persona vea **todo** lo que el sitio guarda de ella, incluido lo que se oculta a un visitante, sin mandarlo por
correo en claro. **Solo después de comprobar quién pide** (sección «Comprobar quién pide»): la página muestra los datos de
una persona que puede estar viva a quien tenga el enlace y la clave.

```
php bin/persona.php entrega <id> [--dias=7]      # imprime el enlace y la clave, una sola vez (o, en /0/4/, «Crear una entrega con clave»)
php bin/persona.php entrega <id> --revocar       # termina las que siguen vigentes (se mandaron al medio equivocado)
```

- **El enlace** (`/e/{token}/`) y **la clave** (`XXXX-XXXX-XXXX`) se mandan **por dos medios distintos**: el enlace por el
  correo de la solicitud y la clave, por ejemplo, por teléfono. Quien lea uno solo no ve nada.
- Del enlace solo se guarda un hash y la clave se guarda con `password_hash`: nada se puede recuperar después.
- **Vigencia corta:** 7 días por omisión (hasta 90), **3 aperturas** con la clave buena y **5 claves malas** por enlace; pasado
  cualquiera de los tres, el enlace deja de existir y responde 404, igual que uno inventado. Además, 10 intentos por hora por
  visitante entre todos los enlaces (`ENTREGA_MAX_POR_HORA`).
- **Qué muestra:** lo mismo que `acceso`, en una página: la ficha, sucesos, registros, colecciones, organizaciones, correcciones
  y pedidos de retiro. Los parientes son **cantidades**, nunca nombres; no se muestra quién aportó la ficha ni su grupo.
- **Qué no queda:** el servidor no registra qué se mostró, solo que se abrió. **Sí quedan** el enlace en los logs de acceso de
  nginx (por eso la clave va aparte) y el correo donde lo mandaste.
- Si la persona se suprime después, **sus entregas se borran con ella**. Las que vencieron hace más de 12 meses se borran solas con
  `php bin/solicitudes.php --depurar` (solo guardan hashes y fechas: se conservan un tiempo como prueba de que se entregó).

## Lo que falta

- **Poner en práctica la comprobación de quién pide** (sección anterior) y ensayarla.
- **Comprobar ⚖️ si basta un formulario como medio de contacto**: el sitio no tiene correo (decidido el 30 de noviembre de 2026) y
  la pregunta 11 de la sección 7 de `CUMPLIMIENTO-LEY-21719.md` dice qué falta cotejar con el texto de la ley.
- **Los plazos.** El de respuesta es provisional (30 días corridos, ⚖️ por confirmar); falta el de conservación de la nota de cada solicitud. El de las copias de seguridad ya está decidido:
  30 días, aprobados el 22 de noviembre de 2026 en [`DESPLIEGUE.md`](DESPLIEGUE.md) (sección 11), sin puesta en práctica todavía.
- Ensayar todo con **datos reales**, no con la base de demostración: la guía está en
  [`ENSAYO-SOLICITUDES.md`](ENSAYO-SOLICITUDES.md).
