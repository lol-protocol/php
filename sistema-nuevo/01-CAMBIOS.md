# 🧾 Cambios del pulido

| Ítem | Qué se hizo | Dónde |
|---|---|---|
| C1 | El servicio de Java escucha solo en `127.0.0.1` | `servicio-estadisticas-java/ServicioEstadisticas.java` |
| C2 | `.env.ejemplo` con `<<COMPLETAR_BACKOFFICE_BD_CLAVE>>`; el README avisa que la clave por defecto es solo de desarrollo | `.env.ejemplo`, `README.md` |
| C3 | Sin `$http_response_header` (PHP 8.5): `http_get_last_response_headers()` y, antes de 8.4, un archivo aparte | `pruebas/php/interruptores-extremo-test.php`, `pruebas/php/leer-http-antiguo.php` |
| C4 | Funciona como root o con `sudo`, y valida usuario, base y clave antes de armar el SQL | `preparar-postgres.sh` |
| C5 | La cookie de sesión lleva `secure` cuando el pedido llega por HTTPS | `servidor-php/codigo/Auth/Sesion.php` |
| C6 | Espera a los puertos 8081, 8000 y 8082 antes de decir «Listo» | `ejecutar.sh`, `pruebas/php/ejecutar-sh-test.php` (la prueba salta la espera con `ESPERAR_SERVICIOS=0`) |
| C7 | El README dice las extensiones de PHP y qué versiones prueba la CI | `README.md` |
| D1 | `00-LEEME.md` (los pasos de Windows quedan como FALTANTE) | este PR |
| D2 | `00-CONTEXTO_IA.md` | este PR |
| D3 | `deploy/desplegar-vps.sh`: simula por omisión; `--aplicar` respalda el código y la base, `git pull --ff-only` y recompila Java. Sin rsync ni siembra | este PR |
| D4 | `02-PENDIENTES.md` | este PR |

## Lo que no se hizo
- ⚠️ **No se probó** `desplegar-vps.sh --aplicar` en un VPS real, ni el camino de `sudo` de `preparar-postgres.sh`.
- ⚠️ **No se pudo comprobar** PHP 8.3 ni 8.5 aquí: el camino nuevo de C3 (8.4 o más) lo cubre la CI de 8.4.
- ⚠️ **FALTANTE:** pasos de Windows al VPS y cómo se reinician los servicios.
