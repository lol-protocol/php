# Las reglas del alta de un cliente

Las reglas de `src/Dominio/ReglasDeCliente.php`, con el porqué de cada una. Están acá y no en los comentarios del código para que el archivo quede
corto; cada miembro del código dice en una línea qué hace y apunta a este documento.

## Qué es la clase

Las reglas del alta de un cliente, separadas de `ClientesController`: funciones puras (reciben el país ya leído y devuelven el mensaje del primer
error), así que se prueban sin HTTP ni base, como `ReglasDePago` y `ReglasDeBoleta`.

## `CAMPO_SIN_RESTRICCIONES`

El campo de la casilla del formulario de alta (ver `MENSAJE_SIN_RESTRICCIONES`).

## `MENSAJE_SIN_RESTRICCIONES`

La empresa no atiende a personas privadas de libertad ni interdictas, pero la app no tiene ese dato y no puede verificarlo. Lo que sí puede es
exigir que quien carga al cliente lo confirme, y dejarlo asentado: sin la casilla marcada no se da el alta, y la entrada de auditoría del cliente
dice que se confirmó.

## `DECLARACION_AUDITADA`

Lo que queda escrito en la auditoría del alta.

## `MENSAJE_ANONIMIZADO`

Lo que dice el alta de una boleta o de un pago para un cliente anonimizado (la base lo rechaza igual, migración 022).

## `nacimientoNoEsFuturo()`

Nadie nació después de hoy. Las dos fechas son `Y-m-d` y ya validadas, así que alcanza con compararlas como texto. Que además sea mayor de edad,
según el país, se revisa aparte (`MayoriaDeEdad::cumplida()`). La fecha solo sirve para eso: no se guarda, queda el rango de edad.

## `normalizarIdioma()`

El idioma es un conjunto abierto (cualquier texto vale), pero el dashboard agrupa por el texto exacto: «ingles», «INGLES» y « Ingles » eran tres
filas distintas. Se guarda sin espacios sobrantes y con cada palabra en mayúscula inicial («Ingles»), como lo carga el seed. Vacío sigue vacío.

## `generoEsValido()` y `segmentoEsValido()`

El género y el segmento tienen que ser uno de los que ofrece el formulario: lo valida la app y lo restringe la base (migración 004).

## `errorDelAlta()`

El primer error del alta, o `null` si todo está bien. `$pais` es la mayoría de edad del país elegido (`PaisRepository::mayoriaDeEdad()`), o `null`
si no existe: cuántos años se piden depende de él, así que ese chequeo va antes que el de la edad. Los mensajes salen tal cual en el formulario.

Antes un país que no existe llegaba hasta la base y volvía como «No se pudo crear el cliente.»
