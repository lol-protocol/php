# 🧽 Cambios del pulido

Todo es de la carpeta `interruptores/`.

- ✅ C1 · `src/Usuarios.php` · `usuarios.json` (hashes de las claves) y su `.lock` se guardan con permisos `0600`; antes quedaban en `0644`, legibles por cualquier usuario del servidor. Prueba nueva en `pruebas/ejecutar.php` (160).
- ✅ C2 · `README.md` · se quita «Funciones que podrían sumarse»: `newsletter-plugin/` y `personas-especiales/` ya tienen interruptor (`gen.newsletter`, `pos.newsletter`, `gen.exclusiones`).
- ✅ C3 · `README.md` y `CONTRATO.md` · se documenta `INTERRUPTORES_VAR` (dónde vive `var/`) y `INTERRUPTORES_CADUCIDAD`, y que el servidor web debe apuntar solo a `panel/`.
- ✅ C4 · `README.md` · la «Estructura» nombra `src/RegistroJsonl.php`, `src/Ip.php` y `phpstan.neon.dist`.
- ➖ Sin cambios: D1 a D4 (no se pidieron). Sin verificar: PHP 8.5 (Ubuntu 26.04); la CI prueba 8.1, 8.3 y 8.4.
- 🧪 160 pruebas y 49 del panel OK, `generar.php --comprobar` OK, PHPStan 2.1 nivel 6 sin errores, enlaces `.md` sin rotos.
