# Evaluación de impacto en protección de datos: borrador

> **Es un borrador, sin aprobar y sin asesoría legal.** Lo preparó el equipo para que la persona a cargo
> decida. Usa una [copia no oficial de la ley](https://www.informatica-juridica.com/ley/ley-no-21-719-de-14-de-noviembre-de-2024/);
> los artículos son los de la Ley 19.628 tal como la deja la 21.719. Si difiere del texto oficial, manda el oficial.
> Lo marcado **POR CONFIRMAR** o **POR DECIDIR** solo lo sabe o lo decide la persona a cargo.
>
> Preparado el **24 de diciembre de 2026**. Alcance: el sitio de genealogía (`url-routing/`) y las guías
> telefónicas (`phone-directory/`). La tienda queda fuera: solo guarda una dirección de envío.

## 1. En una página

- **Conviene hacerla antes de abrir el sitio.** Es obligatoria si el tratamiento es «masivo o a gran escala» o si
  es probable un alto riesgo (art. 15 ter). La ley no dice cuántas personas son «gran escala», y no hacerla cuando
  corresponde es una infracción gravísima, con multa de hasta 20.000 UTM (arts. 34 quáter, letra k, y 35).
- **El riesgo principal es publicar nombres de personas fallecidas.** La regla para fines históricos deja guardar los
  datos sin plazo, pero pide **anonimizar lo que se publica** (art. 16 quinquies). Una genealogía anónima no sirve
  como genealogía, así que el sitio tiene que apoyarse en otra regla, y ninguna es segura.
- **Lo que se recomienda** (§6): no publicar a quien murió hace pocos años, publicar menos datos de los demás, sacar las
  fichas de los buscadores, que nada se publique sin decidirlo y consultar a la Agencia antes de abrir. Todo menos la
  consulta ya está programado.
- **Con eso el riesgo baja, pero no desaparece.** Solo se elimina no publicando nombres.

## 2. Qué se hace con los datos y para qué

| | Qué es |
|---|---|
| **Finalidad** | Conservar y compartir la historia de las familias |
| **Responsable** | Una persona natural: [NOMBRE POR CONFIRMAR] |
| **De quién** | Personas de los árboles, en su mayoría fallecidas; personas y negocios de guías telefónicas de hasta 1975; quien pide algo al sitio |
| **Qué datos** | Nombres, apellidos, sexo, padres, fechas y lugares, documentos de respaldo; dirección y teléfono en las guías; correo de quien pide algo. El detalle, en [`CUMPLIMIENTO-LEY-21719.md`](CUMPLIMIENTO-LEY-21719.md), §3 |
| **De dónde salen** | Árboles aportados, actas, censos y guías. [POR CONFIRMAR: de qué archivos, y con qué permiso] |
| **Cuántas personas** | [POR CONFIRMAR: el repositorio no trae un catálogo real] |
| **Quién los ve** | Cualquiera ve a quien está en un árbol público y no se presume vivo, no murió hace menos de 50 años, tiene fechas (suyas o de un descendiente antiguo) y no fue retirado ni excluido. El resto, solo el propietario |
| **Dónde** | Un servidor en Chile. [PROVEEDOR POR CONFIRMAR] |
| **Cuánto tiempo** | Las fichas, sin plazo. Los correos de quien pide algo, 12 meses después de cerrar el pedido |
| **Decisiones automáticas** | Ninguna sobre personas: el filtro de textos solo marca, y decide una persona |

### ¿Es obligatoria aquí?

| Caso del art. 15 ter | ¿Se da? |
|---|---|
| Perfiles o decisiones automatizadas | No |
| Tratamiento masivo o a gran escala | **Probable**, según cuántas fichas haya. La Agencia debe publicar una lista orientativa; [POR CONFIRMAR si ya existe] |
| Vigilancia de lugares públicos | No |
| Datos sensibles sin consentimiento | **Posible**: un acta puede decir una religión, un origen o una causa de muerte |

## 3. ¿Es necesario y proporcionado?

La ley pide tratar solo lo necesario para el fin (art. 3, letra c) y que, por defecto, así funcione el sitio (art. 14
quáter).

| Dato publicado | ¿Hace falta para una genealogía? | Opinión |
|---|---|---|
| Nombre, apellidos, padres | Sí: es lo que la define | Mantener, con el límite de años de §6 |
| Año de nacimiento y defunción | Sí: distingue a personas del mismo nombre | Mantener |
| Día y mes | Poco | No se muestran: un visitante ve solo el año (opción C) |
| Lugar | Sí, a nivel de comuna o parroquia | Mantener sin dirección exacta |
| Descripción libre de un suceso, imagen o enlace a un acta | A veces | No se muestra hasta que el propietario lo revise, uno por uno (opción C): aquí aparecen los datos sensibles |
| Dirección y teléfono de una guía | No para el árbol | Mantener oculto lo de menos de 92 años, como hoy |

## 4. El riesgo principal: publicar nombres de personas fallecidas

### ¿La ley protege a una persona fallecida?

**No está claro, y conviene suponer que sí.**

- *A favor de que sí:* sus herederos pueden ejercer los derechos (art. 4). No tendría sentido si sus datos quedaran fuera.
- *A favor de que no:* la ley define el dato personal como el de una «persona natural» (art. 2, letra f), y no dice
  expresamente que incluya a quien murió.

Aunque no la protegiera, la ficha de un muerto **habla también de sus parientes vivos**: quiénes son sus padres, su
apellido, a veces su origen o su religión.

### En qué puede apoyarse el sitio

| Camino | Qué dice la ley | Problema |
|---|---|---|
| **Fines históricos** (art. 16 quinquies) | Hay interés legítimo si el uso es *exclusivamente* histórico y de interés público | Exige anonimizar lo publicado. Sirve para **guardar**, no para publicar nombres |
| **Interés legítimo general** (art. 13, letra d) | Vale si no afecta los derechos de la persona | Es el camino propuesto. Hay que poder demostrarlo, y deja de valer ante una oposición, salvo «motivos legítimos imperiosos» (art. 8, letra a) |
| **Libertad de informar** (art. 1) | La ley no se aplica a ese uso | Lo pensado es opinar o informar; no se sabe si alcanza a un catálogo de personas. No apoyarse solo en esto |
| **Actividades personales** (art. 1) | La ley no se aplica a lo que una persona hace en su vida personal | Difícil de sostener para un sitio abierto a cualquiera. Podría valer para un árbol privado, solo de la familia |
| **Consentimiento de los herederos** (arts. 4 y 12) | Los herederos pueden ejercer los derechos | La ley no dice que puedan consentir por el fallecido. Imposible de reunir para personas muertas hace un siglo |

**Una fuente pública no basta:** que un dato esté en un registro abierto no autoriza a publicarlo de nuevo (art. 2, letra i).

### A quién puede dañar y cómo

- **Muertes recientes.** Su familia podría encontrarse la ficha en pleno duelo. Por eso no se muestra a quien consta que
  murió hace menos de 50 años (§6, opción B).
- **Niños que murieron.** Pasados esos años, se muestran igual que un adulto.
- **Hijos y nietos vivos.** No se ve su nombre, pero el árbol muestra que existen («Persona viva»). Con los apellidos de
  los padres se puede deducir quiénes son o responder una pregunta de seguridad como «el apellido de tu madre».
- **Origen o religión.** Un apellido, un lugar o una parroquia pueden dejar deducirlos, y son datos sensibles.
- **Hechos dolorosos.** Una causa de muerte o un hijo no reconocido afectan a la familia que vive.

## 5. Todos los riesgos y lo que ya los reduce

La probabilidad y el daño son una **estimación del equipo**, no una medición.

| # | Riesgo | Probabilidad | Daño | Lo que ya existe | Lo que queda |
|---|---|---|---|---|---|
| 1 | La Agencia considera que publicar nombres de fallecidos exige anonimizar | Media | Alto | `/r/`, `/s/` y `/q/` para retirar, corregir, borrar o excluir | **Alto** |
| 2 | Se publica a alguien muerto hace poco, o a un niño | Media | Alto | No se muestra a quien consta que murió hace menos de 50 años (opción B); la familia puede pedir que se oculte a los demás, **después** de publicado | Medio: los niños que murieron antes se muestran |
| 3 | Se deduce quién es un pariente vivo | Media | Alto | A quien se presume vivo se lo oculta en todas las páginas y en el GEDCOM | Medio |
| 4 | Se muestra a alguien vivo por falta de fechas | Baja | Alto | Quien no tiene fechas se oculta, salvo que un suceso suyo o de un descendiente, de hace 110 años o más, pruebe que es antiguo (opción C) | Bajo: depende de que esas fechas sean correctas |
| 5 | Un texto o un acta revela salud, religión u origen | Media | Alto | Un visitante no ve un acta ni una descripción hasta que el propietario la publica en `/0/5/`; si cambia, vuelve a esperar (opción C) | Medio: depende de quien revisa. Los nombres de colecciones, organizaciones y lugares se ven sin revisión |
| 6 | Un dato falso o de otra persona | Media | Medio | Rectificación, con registro | Medio |
| 7 | Alguien copia el sitio entero, y retirar una ficha ya no sirve | Alta | Medio | Límite de peticiones por visitante; las fichas piden a los buscadores que no las muestren, y el GEDCOM solo lo baja el propietario (opción D) | Medio: un programa que copie páginas puede no respetar el pedido |
| 8 | Un árbol privado se publica por error | Baja | Medio | Un árbol nuevo es privado hasta que el propietario lo publica, y quien no está en ningún árbol público no se ve (opción E) | Bajo |
| 9 | Fuga de la base o de una copia, que traen lo oculto | Baja | Alto | HTTPS, secreto que se rota, copias fuera del servidor | Medio: ni la base ni las copias se cifran por ahora |
| 10 | Un pedido no se responde a tiempo | Media | Medio | Avisos por correo, plazos a la vista | Medio hasta instalar los avisos en el servidor |

## 6. Opciones para reducir el riesgo principal

| Opción | Qué cambia | Cuánto protege | Qué se pierde | ¿Está hecho? |
|---|---|---|---|---|
| **A. Dejarlo como está** | Se publica a todo fallecido; se oculta a quien lo pida | Poco | Nada | Sí |
| **B. Esperar unos años desde la muerte** | No se muestra a quien murió hace menos de 50 años | Bastante: cubre el duelo y a muchos de los hijos | Las generaciones más cercanas | **Sí** (#1659 en el sitio, #1664 en las guías telefónicas). No cubre a quien nació hace más de 110 años y no tiene defunción registrada |
| **C. Publicar menos datos** | Solo el año, sin descripciones ni actas sin revisar; quien no tiene fechas queda oculto | Bastante, sobre todo en datos sensibles y personas vivas | Detalle, y muchos antepasados sin fechas | **Sí** (#1701 y #1704). Falta que el propietario revise los textos |
| **D. Sacar las fichas de los buscadores** | Las fichas no salen en Google, y no se ofrece el GEDCOM a visitantes | Medio: evita encontrarlas y copiarlas por casualidad | Visitas desde buscadores | **Sí** (#1707). Se siguen encontrando la portada y las páginas de lugares. Lo que un buscador ya tenga sale cuando vuelva a pasar |
| **E. Árboles privados por defecto** | Nada se publica sin que alguien lo decida | Bastante | Un paso más al publicar | **Sí** (#1717 y #1763). Los árboles que ya eran públicos siguen públicos |
| **F. Solo para la familia** | Se entra con clave; no hay fichas públicas | Mucho | El sitio deja de ser público | No: hoy no hay cuentas |
| **G. Publicar sin nombres** | Solo estadísticas de apellidos y lugares | **Casi total:** es lo que pide el art. 16 quinquies | Deja de ser una genealogía | No |

**Recomendación: B, C, D y E juntas, y consultar a la Agencia antes de abrir.** Las cuatro están programadas; falta instalarlas en el servidor y consultar. Mantienen un sitio público y útil, y
muestran que se eligió publicar lo mínimo. Los responsables **pueden** consultar a la Agencia cuando la evaluación da
un riesgo alto (art. 15 ter), y este es el caso.

- **Los 50 años de la opción B los decidió la persona a cargo; no son un plazo legal.** La ley no fija ninguno. Con 30 se ve más y se
  protege menos; con 70, al revés.
- **Si no se acepta el riesgo que queda, la salida es F o G.** Ninguna de las otras cumple al pie de la letra el art. 16
  quinquies.

### Riesgo que queda con la recomendación

| Riesgo | Antes de aplicarla | Con B, C, D y E |
|---|---|---|
| 1. Que se exija anonimizar | Alto | Medio: sigue siendo una duda de interpretación |
| 2. Muertes recientes y niños | Alto | Bajo; un niño que murió hace 50 años o más se muestra |
| 3. Deducir parientes vivos | Medio | Bajo |
| 4. Vivos sin fechas | Alto | Bajo |
| 5. Datos sensibles en textos y actas | Alto | Medio: depende de que alguien los revise |
| 7. Copias del sitio | Alto | Medio |
| 8. Publicar por error | Medio | Bajo |

## 7. Qué decidir

| # | Decisión | Propuesta |
|---|---|---|
| 1 | ¿Qué opciones de §6 se aplican? | **Decidido el 24 de diciembre de 2026: B, C, D y E.** Las cuatro están programadas |
| 2 | ¿Cuántos años desde la muerte? | **Decidido el 24 de diciembre de 2026: 50** |
| 3 | ¿Quien no tiene fechas se oculta? **Cambia una decisión anterior de la persona a cargo** (`url-routing/docs/ACCESO.md`) | **Decidido el 24 de diciembre de 2026: sí**, salvo que un suceso de hace 110 años o más, suyo o de un descendiente, pruebe que es antiguo. Marcarlo como fallecido no basta: no dice cuándo murió |
| 4 | ¿Se consulta a la Agencia antes de abrir? | Sí |
| 5 | ¿Se confirma el interés legítimo (art. 13, letra d) como base? | Sí, atendiendo toda oposición |
| 6 | ¿Se cifran las copias? | Sí: traen todo lo que el sitio oculta, y el script ya puede hacerlo |

## 8. Cuándo volver a mirarla

Antes de abrir el sitio, y otra vez si: se agregan cuentas o se deja subir contenido, se suma una fuente nueva de datos,
cambia el país o el proveedor del servidor, hay una fuga o un reclamo ante la Agencia, o esta publica su lista u
orientaciones. Si no pasa nada de eso, una vez al año.

| Aprobación | |
|---|---|
| Quién la aprueba | [NOMBRE] |
| Fecha | [FECHA] |
| Opciones elegidas | B, C, D y E |

## 9. Lo que no se pudo comprobar

- El texto oficial de la ley, ni reglamentos, orientaciones o decisiones de la Agencia.
- Cuántas personas hay, de dónde salen los datos y si algún documento trae datos sensibles.
- El sitio en un servidor real: lo que se dice de él sale del código y de sus documentos.

Documentos relacionados: [`CUMPLIMIENTO-LEY-21719.md`](CUMPLIMIENTO-LEY-21719.md),
[`POLITICA-DE-PRIVACIDAD.md`](POLITICA-DE-PRIVACIDAD.md), [`PRIVACIDAD-Y-HONRA.md`](PRIVACIDAD-Y-HONRA.md),
[`SI-HAY-UNA-FUGA.md`](SI-HAY-UNA-FUGA.md) y [`url-routing/docs/ACCESO.md`](url-routing/docs/ACCESO.md).
