# 🧽 Cambios del pulido

Todo es de la carpeta `interruptores/`.

- ✅ C1 · `src/Usuarios.php` · `usuarios.json` (hashes de las claves) y su `.lock` se guardan con permisos `0600`; antes quedaban en `0644`, legibles por cualquier usuario del servidor. Prueba nueva en `pruebas/ejecutar.php` (160).
- ✅ C2 · `README.md` · se quita «Funciones que podrían sumarse»: `newsletter-plugin/` y `personas-especiales/` ya tienen interruptor (`gen.newsletter`, `pos.newsletter`, `gen.exclusiones`).
- ✅ C3 · `README.md` y `CONTRATO.md` · se documenta `INTERRUPTORES_VAR` (dónde vive `var/`) y `INTERRUPTORES_CADUCIDAD`, y que el servidor web debe apuntar solo a `panel/`.
- ✅ C4 · `README.md` · la «Estructura» nombra `src/RegistroJsonl.php`, `src/Ip.php` y `phpstan.neon.dist`.
- ➖ Sin cambios: D1 a D4 (no se pidieron). Sin verificar: PHP 8.5 (Ubuntu 26.04); la CI prueba 8.1, 8.3 y 8.4.
- 🧪 160 pruebas y 49 del panel OK, `generar.php --comprobar` OK, PHPStan 2.1 nivel 6 sin errores, enlaces `.md` sin rotos.

## 🧽 Segundo pulido
- ✅ C1 · `src/Interruptores.php`, `src/Escenas.php`, `src/Programados.php`, `src/RegistroJsonl.php`, `src/Usuarios.php` · `var/` se crea con `0770` (antes `0775`) y `estado.json`, `ultima-escena.json`, `programados.json`, los registros y los `.lock` quedan `0660` (antes `0644`): «otros» ya no los lee. Se mantiene el grupo con escritura para que un cron de otro usuario del mismo grupo siga funcionando. Prueba nueva (161).
- ✅ D2 · `00-CONTEXTO_IA.md` · stack, arquitectura, decisiones, variables y comandos.
- ✅ D4 · `02-PENDIENTES.md` · lo que queda, con prioridad.
- ✅ `README.md` · «Estructura» nombra los tres documentos y las pruebas pasan a 161.
- ➖ Sin hacer: D1 y D3 (faltan los pasos de Windows y cómo se despliega el panel).
- 🧪 161 pruebas con `umask` 022 y 000, 49 del panel OK, `generar.php --comprobar` OK, PHPStan 2.1 nivel 6 sin errores.

## 🔍 Revisión de errores
- ✅ B1 · `panel/index.php`, `src/Usuarios.php` · entrar al panel revelaba qué usuarios existen: un origen bloqueado veía «Demasiados intentos…» (un nombre inexistente nunca) y respondía en 0,3 ms contra 52 ms. Ahora el bloqueo da el mismo mensaje que una clave mala, hace el mismo `password_verify` y espera lo mismo; solo queda en el registro de accesos. Pruebas del panel: el aviso es idéntico para un usuario bloqueado y para uno inexistente.
- ✅ B2 · `bin/programados.php` · `agendar` con una fecha sin zona usaba la zona horaria del servidor (con America/Bogota, `…T03:00:00` quedaba a las 08:00 UTC). Ahora cuenta como UTC; con zona explícita se respeta. Tres pruebas nuevas (164).
- ➖ Sin cambios, a propósito: un cambio programado muy vencido se ejecuta igual, y un estado ya inconsistente rechaza cualquier escena.
- 🧪 164 pruebas y 50 del panel OK, `generar.php --comprobar` OK, PHPStan 2.1 nivel 6 sin errores.

## 🧹 DRY: archivos de `var/`
- ✅ D1 · `src/Archivos.php` (nuevo, 65 líneas) · una sola copia de crear la carpeta (`mkdir 0770`), escribir de forma atómica (temporal, `chmod`, `rename`), serializar el JSON y trabajar con el archivo bloqueado (`conBloqueo`). Lo usan `Interruptores`, `Escenas`, `Programados`, `Usuarios`, `RegistroJsonl` y `bin/estado.php`; cada uno llevaba su propia copia (14 puntos con `flock`/`rename`/`LOCK_EX`).
- ✅ Los permisos no cambian (`0660`; `0600` en usuarios; `0644` en la salida de `bin/estado.php`). Los mensajes de error, tampoco.
- ➕ `Interruptores::cambiar()` y `aplicar()` dejan de abrir y soltar el bloqueo a mano: corren dentro de `conBloqueo`, que lo suelta siempre.
- ➕ `escribirAtomico` ya no imprime un aviso de PHP cuando no puede escribir: lanza la excepción.
- 🧪 170 pruebas (6 nuevas para `Archivos`) con `umask` 022, 000 y 077; 50 del panel; PHPStan nivel 6 limpio; los consumidores (`marketing/`, `citas-pos/`, `sistema-nuevo/`) siguen igual.

## 🧹 DRY: lectura de JSON y textos del registro
- ✅ E1 · `src/Archivos.php` · `leerJson()` (si no hay archivo, `[]`; si está roto, lanza con su nombre) y `texto()` (sin caracteres de control y con largo máximo). `Interruptores`, `Programados` y `Usuarios` leían el JSON cada uno a su manera, y el mismo `preg_replace('/[[:cntrl:]]/')` estaba en tres sitios.
- ➕ El mensaje de un estado roto pasa de «El estado está dañado» a «El archivo de estado está dañado», como los otros dos.
- 🧪 190 pruebas (2 nuevas), 50 del panel, PHPStan nivel 6, `generar.php --comprobar`; `marketing/` y `sistema-nuevo/` siguen igual.

## 🧩 Módulos de unas 100 líneas
- ✅ `src/` · `Interruptores.php` (587 líneas) se reparte en traits por tema (`InterruptoresCatalogo`, `Refs`, `Estado`, `Dependencias`, `Validacion`, `Cambios`, `Registro`) y dos clases (`CargadorCatalogo`, `NormalizadorFuncion`); `Usuarios`, `Escenas`, `Programados` y `RegistroJsonl` también (`Intentos`, `AccionProgramada`, `CargadorEscenas`, `LectorJsonl`…). La API pública no cambia.
- ✅ `src/Archivos.php` · `carpetaVar()` (la resolución de `INTERRUPTORES_VAR` estaba repetida en cinco scripts) y `ConReloj` (el reloj de `Usuarios` y `Programados`). `src/cargar-todo.php` carga todo, y `bin/`, el panel y las pruebas dejan de listar `require_once` a mano.
- ✅ `panel/index.php` (470 líneas) queda en un arranque; el código está en `src/panel/` (contexto, sesión, acciones y una vista por sección). `bin/generar.php` pasa su Markdown a `GeneradorFunciones`.
- ✅ `pruebas/` · `ejecutar.php` y `panel.php` cargan un archivo por tema (`pruebas/casos/`, `pruebas/panel/`). Mismas 172 y 52 pruebas.
- ➖ Sin cambios de comportamiento: `FUNCIONES.md` sale idéntico y los cinco consumidores (sistema-nuevo, citas-pos, marketing, marcalibros app, portadas-svg) pasan con el código nuevo.
- 🧪 190 pruebas y 50 del panel OK, `generar.php --comprobar` OK, PHPStan 2.1 nivel 6 sin errores.

## 🖥️ Ayudas para los scripts de `bin/`
- ✅ `src/Consola.php` (nuevo, 23 líneas) · `Consola::uso()` y `Consola::fallar()` reemplazan los 8 bloques `fwrite(STDERR…)` + `exit` de `bin/estado.php`, `registro.php`, `usuarios.php` y `programados.php`.
- ✅ `bin/registro.php` · seguía resolviendo `INTERRUPTORES_VAR` a mano: ahora usa `Archivos::carpetaVar()` (se había escapado del cambio anterior).
- ✅ `bin/estado.php` · usa `Archivos::aJson()` en vez de repetir las banderas de `json_encode`; los demás scripts importan `Archivos` en vez de escribir el nombre completo.
- 🧪 190 pruebas y 50 del panel OK, `generar.php --comprobar` OK, PHPStan 2.1 nivel 6 sin errores.

## 🔎 Revisión de errores, nombres y repetición
- ✅ Error · `Usuarios::NOMBRE_VALIDO`, `CargadorEscenas` y la fecha de `agendar` · `$` en una expresión regular también acepta un salto de línea al final: «ana\n» valía como nombre de usuario. Ahora usan `\z`. Prueba nueva.
- ✅ Inconsistencia · `cambiar()` escribía el estado y anotaba un «encendido → encendido» cuando el valor no cambiaba; `aplicar()` ya lo saltaba. Ahora los dos se comportan igual (se sigue validando antes). Pruebas nuevas.
- ✅ DRY · `Tiempo` (nuevo): `iso()` y `corto()` reemplazan 8 `gmdate('Y-m-d\TH:i:s\Z')` y 2 `gmdate('Y-m-d H:i')`.
- ✅ DRY · `Archivos`: constantes `MODO_*` y `LARGO_*` en vez de `0660`, `0600`, `0770`, `0644`, `64` y `80` sueltos; `leerJsonExigido()` en vez de la lectura repetida del catálogo y de las escenas; `Usuarios::NOMBRE_VALIDO` en vez de dos copias de la misma expresión.
- ✅ Nombres · `src/todo.php` → `src/cargar-todo.php`; `Archivos::carpeta/json/texto` → `crearCarpeta/aJson/limpiarTexto`; en el panel `$c` → `$contexto` y `$cat` → `$interruptores`; en `bin/`, `$u`, `$int` y `$prog` → `$usuarios`, `$interruptores` y `$programados`.
- ➖ Sin cambiar, a propósito: `UnknownInterruptor` (en inglés) por ser parte de la API que pueden capturar otros; un `programados.json` o `estado.json` roto sigue dando error en el panel (falla fuerte, no se ignora).
- 🧪 177 pruebas y 50 del panel OK, `generar.php --comprobar` OK, PHPStan 2.1 nivel 6 sin errores; los 5 consumidores pasan.

## 📈 PHPStan nivel 8 y la última escena dañada
- ✅ Error · `EscenasUltima::ultima()` · leía `var/ultima-escena.json` y devolvía el arreglo tal cual si traía `escena` y `antes`, sin mirar el tipo: con `antes` de otra forma (un archivo dañado o editado a mano) `deshacer()` recorría algo que no era un mapa. Ahora arma el resultado con tipos comprobados (`soloBooleanos()`) y devuelve `null` si no es un mapa de refs a booleanos. Un archivo de una versión anterior (sin `quien`, `ts` ni `despues`) se sigue leyendo.
- ✅ Análisis · `phpstan.neon.dist` sube del nivel 6 al 8 (el único aviso era el de arriba); README, `00-CONTEXTO_IA.md`, el workflow y su viñeta del `README.md` raíz dicen nivel 8.
- 🧪 5 pruebas nuevas en `pruebas/casos/escenas.php` (4 archivos dañados y uno antiguo): 182 pruebas OK, PHPStan 2.1 nivel 8 sin errores.

## 🔤 Textos cortados en el límite de un carácter
- **Error corregido:** `Archivos::limpiarTexto()` cortaba con `substr` en bytes. Un motivo con tildes de 80 bytes o más podía quedar partido a mitad de un carácter, y `json_encode` lo rechazaba: el cambio fallaba al escribir el registro. Ahora limpia bytes inválidos (`mb_scrub`) y corta en el límite de un carácter (`mb_strcut`). Lo usa también el mensaje de error de un cambio programado (antes `substr` a 300 bytes), que rompía `programados.json` por lo mismo.
- `bin/generar.php` lee el catálogo con `Archivos::leerJsonExigido()`, escribe `FUNCIONES.md` con `escribirAtomico()` y respeta `INTERRUPTORES_VAR`.
- Requisito: la extensión `mbstring` (viene con PHP). Pruebas: 184 + 50.

## 🪞 Panel, fechas y motivos

- **Panel:** escribía dos veces `<main>` y repetía cada aviso.
- **Fechas:** programar para el 31 de febrero quedaba en marzo sin avisar; ahora se rechaza (`Tiempo::leer`).
- **Botones:** al llegar al mínimo de opciones parecían disponibles y fallaban al pulsarlos; ahora salen bloqueados con su motivo (`motivoParaNoCambiar`, las mismas reglas que `cambiar()`).
- **Menos repetición:** los formularios del panel salen de `panel/formularios.php`, y la descripción de un cambio programado, de `AccionProgramada::describir()`.

## 🧪 PHP 8.5

- La CI prueba también PHP 8.5, el que probablemente traiga Ubuntu 26.04. Era el pendiente 5.

## ♻️ Pruebas sin repetición (25-dic-2026)

- `pruebas/ayudas.php`: `comprobar()` y la carpeta temporal, que cada suite tenía copiados.
- `pruebas/panel/ayudas.php`: `entrar()`, `verPanel()`, `actuar()` (enviar y ver el panel después) y `guardado()` (el valor en `estado.json`).
- `seNiega()` en `pruebas/ejecutar.php`: un cambio que se rechaza por una dependencia.
- Son las mismas 244 comprobaciones, en el mismo orden.

## 📚 Guía rápida
- ✅ D1 · `00-LEEME.md` · guía corta para la persona. El despliegue del panel queda como FALTANTE.

## 🔎 Revisión del 26-dic-2026
- ✅ C1 · `src/cargar-todo.php` · sin `mbstring` no se arranca: antes un cambio se guardaba y fallaba al anotarlo en el registro. Prueba nueva (`pruebas/casos/requisitos.php`, 193).
- ✅ C3 · `00-CONTEXTO_IA.md` · la regla de fusionar coincide con el `CLAUDE.md` de la raíz, y se nombran `json` y `mbstring`.
- ✅ C4 · `02-PENDIENTES.md` · `newsletter-plugin/` ya tiene cálculos puros.
- ✅ D3 · `despliegue/desplegar-vps.sh` y `.env.ejemplo` · simula sin argumentos, respalda, copia sin borrar ni tocar `var/`. Probado con un `ssh` de mentira, no en un VPS real. Falta decidir cómo se llega al panel.

## 🧽 Pulido pedido: extensiones en la CI
- ✅ C2 · `.github/workflows/pruebas-interruptores.yml` · `setup-php` pide `json` y `mbstring` de forma explícita, en vez de depender de los valores por omisión.
- ✅ C1 · `00-CONTEXTO_IA.md` · ya mencionaba `mbstring`: sin cambios.
- ➖ D1 y D3 sin hacer: faltan datos del despliegue (servidor web, ruta de destino, usuario).

## ✂️ `Archivos` baja de 100 líneas
- ✅ `src/Archivos.php` (126 → 89 líneas) · `leerJson()`, `leerJsonExigido()` y `aJson()` pasan al trait `src/ArchivosJson.php` (53 líneas), que `Archivos` usa: la API no cambia (`Archivos::leerJson(...)` sigue igual) y los consumidores siguen cargando solo `Interruptores.php`, que trae `Archivos.php` y este trae el trait. Es el único archivo de `src/` que pasaba de unas 100 líneas por mucho (los demás miden entre 88 y 104).
- 🧪 Mismas pruebas antes y después: 193 de `pruebas/ejecutar.php`, 52 del panel, `bin/generar.php --comprobar` y PHPStan nivel 8. También pasan las de `marketing/` y `citas-pos/`, que cargan este código.
- 🔍 Búsqueda de errores y de bloques repetidos de 4 líneas en todo el proyecto: nada que arreglar.
