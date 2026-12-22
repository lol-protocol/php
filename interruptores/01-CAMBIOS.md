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
- 🧪 172 pruebas (2 nuevas), 50 del panel, PHPStan nivel 6, `generar.php --comprobar`; `marketing/` y `sistema-nuevo/` siguen igual.

## 🧩 Módulos de unas 100 líneas
- ✅ `src/` · `Interruptores.php` (587 líneas) se reparte en traits por tema (`InterruptoresCatalogo`, `Refs`, `Estado`, `Dependencias`, `Validacion`, `Cambios`, `Registro`) y dos clases (`CargadorCatalogo`, `NormalizadorFuncion`); `Usuarios`, `Escenas`, `Programados` y `RegistroJsonl` también (`Intentos`, `AccionProgramada`, `CargadorEscenas`, `LectorJsonl`…). La API pública no cambia.
- ✅ `src/Archivos.php` · `carpetaVar()` (la resolución de `INTERRUPTORES_VAR` estaba repetida en cinco scripts) y `ConReloj` (el reloj de `Usuarios` y `Programados`). `src/todo.php` carga todo, y `bin/`, el panel y las pruebas dejan de listar `require_once` a mano.
- ✅ `panel/index.php` (470 líneas) queda en un arranque; el código está en `src/panel/` (contexto, sesión, acciones y una vista por sección). `bin/generar.php` pasa su Markdown a `GeneradorFunciones`.
- ✅ `pruebas/` · `ejecutar.php` y `panel.php` cargan un archivo por tema (`pruebas/casos/`, `pruebas/panel/`). Mismas 172 y 50 pruebas.
- ➖ Sin cambios de comportamiento: `FUNCIONES.md` sale idéntico y los cinco consumidores (sistema-nuevo, citas-pos, marketing, marcalibros app, portadas-svg) pasan con el código nuevo.
- 🧪 172 pruebas y 50 del panel OK, `generar.php --comprobar` OK, PHPStan 2.1 nivel 6 sin errores.

## 🖥️ Ayudas para los scripts de `bin/`
- ✅ `src/Consola.php` (nuevo, 23 líneas) · `Consola::uso()` y `Consola::fallar()` reemplazan los 8 bloques `fwrite(STDERR…)` + `exit` de `bin/estado.php`, `registro.php`, `usuarios.php` y `programados.php`.
- ✅ `bin/registro.php` · seguía resolviendo `INTERRUPTORES_VAR` a mano: ahora usa `Archivos::carpetaVar()` (se había escapado del cambio anterior).
- ✅ `bin/estado.php` · usa `Archivos::json()` en vez de repetir las banderas de `json_encode`; los demás scripts importan `Archivos` en vez de escribir el nombre completo.
- 🧪 172 pruebas y 50 del panel OK, `generar.php --comprobar` OK, PHPStan 2.1 nivel 6 sin errores.
