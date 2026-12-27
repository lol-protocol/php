# 🤖 Contexto para otra IA: `interruptores/`

Interruptores de función (feature flags) con opciones y dependencias, para dos plataformas: A) genealogía y B) librería y etiquetado POS. Un panel web interno los enciende y apaga. Documentación en español.

## Stack
- PHP 8.1 o más, sin Composer, sin base de datos, extensiones `json` y `mbstring` (en Ubuntu, `php-mbstring` es un paquete aparte).
- Todo el estado vive en archivos JSON dentro de `var/` (fuera de git).
- PHPStan 2.1 nivel 8 sobre `src`, `bin` y `panel` (`phpstan.neon.dist`).

## Arquitectura
- `catalogo.json`: la fuente de verdad (65 funciones, 315 opciones, 380 interruptores). `FUNCIONES.md` sale de él con `bin/generar.php`; no se edita a mano.
- Una referencia es `funcion` o `funcion:opcion`. Una opción solo está activa si su función también lo está.
- `src/Interruptores.php`: lee el estado, valida dependencias (`depende_de`, `min_opciones`), `cambiar()` (uno) y `aplicar()` (varios, valida el estado final). Guarda solo las diferencias con `por_defecto`.
- `src/Escenas.php` + `escenas.json`: conjuntos de cambios con nombre; deshacer solo recuerda la última y respeta lo que cambió después.
- `src/Programados.php`: cambios a una hora (UTC); los ejecuta `bin/programados.php ejecutar`, desde un cron.
- `src/Usuarios.php`: usuarios del panel (`password_hash`, roles lector y editor, bloqueo tras 5 fallos en 15 minutos).
- `src/RegistroJsonl.php` y `src/Ip.php`: registros de cambios y de accesos (rotan a los 5 MB) y enmascarado de la IP.
- `src/Archivos.php` (y `src/ArchivosJson.php`, su trait con leer y escribir JSON): carpeta, escritura atómica y bloqueo de los archivos de `var/`; las demás clases lo usan en vez de repetirlo.
- `src/` es plano y cada archivo ronda las 100 líneas: las clases grandes se reparten en traits y clases chicas por tema (`Interruptores*`, `Usuarios*`, `Programados*`, `Escenas*`). `Interruptores.php` los carga; los consumidores solo cargan ese archivo y sus pruebas copian `src/*.php`. `src/cargar-todo.php` carga todo; el panel vive en `src/panel/`.
- Las pruebas se reparten por tema en `pruebas/casos/` y `pruebas/panel/`.
- `panel/index.php` (solo arranca `src/panel/`): el panel (CSP sin scripts, CSRF, sesión que caduca).
- `bin/estado.php` vuelca el estado efectivo en JSON para aplicaciones que no son PHP (ver `CONTRATO.md`).

## Decisiones (no las cambies sin preguntar)
- Al apagar una función, `al_apagar` es `ocultar` o `no_disponible` (Stripe y retiros usan la segunda); las opciones heredan la de su función.
- Los consumidores del repositorio son opcionales: sin bandera o variable, no cambia nada.
- `gen.exclusiones` depende de `gen.privacidad` y la escena `emergencia` la mantiene encendida. `pos.chat-libros` arranca encendida.
- `supuesto` y el origen `pr_abierto` se conservan aunque hoy no los usa ninguna función (el repo no borra código sin uso).
- Los archivos de `var/` no los lee «otros»: carpeta `0770`, archivos `0660`, y `usuarios.json` `0600`.

## Variables de entorno
- `INTERRUPTORES_VAR`: ruta de `var/`. `INTERRUPTORES_CADUCIDAD`: segundos de inactividad de la sesión (1800).

## Comandos (desde `interruptores/`)
- `php pruebas/ejecutar.php` y `php pruebas/panel.php`: las pruebas (el panel corre con `php -S`).
- `php bin/generar.php [--comprobar]`: regenera o comprueba `FUNCIONES.md`.
- `php bin/usuarios.php crear <nombre> <rol>`, `php bin/registro.php`, `php bin/programados.php ejecutar`.
- `php -S 127.0.0.1:8080 -t panel`: el panel en local.
- PHPStan: `phpstan analyse` (la CI usa la 2.1.x más reciente).

## Reglas del repositorio
Un PR por carpeta, en borrador; cada sesión fusiona los suyos cuando estén en verde (ver el `CLAUDE.md` de la raíz). Si cambias el catálogo, corre `php bin/generar.php` y actualiza los conteos de `pruebas/ejecutar.php` y del README.
