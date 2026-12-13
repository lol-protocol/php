# Pendientes de `url-routing/`

Solo lo que consta en el repositorio o en lo trabajado. Prioridad: **Media** = hay que hacerlo antes de depender del sitio; **Baja** = mejora o comprobación extra.

## Media
1. **Tener un servidor y activar el cron y el correo.** Hoy no hay servidor. Sin él no corren el recordatorio diario, el aviso inmediato ni la depuración (`docs/DESPLIEGUE.md`, pasos 8 y 11), ni llega el correo de cron.
2. **Decidir en qué país vive el servidor.** Lo piden los términos de uso y afecta a los datos personales (`docs/DESPLIEGUE.md`, «Antes de contratar nada»).
3. **Revisión de un hablante nativo del inglés** de `resources/lang/eng.php` (unos 55 textos, escritos por una IA).
4. **Probar la guía en Ubuntu 26.04.** La CI ya corre PHP 8.5 (sin bloquear): revisa qué avisa y, si está limpio, quita el `continue-on-error`. Está probada en 24.04 con PHP 8.3; el nombre del servicio y del socket de PHP-FPM cambia con la versión de PHP.
5. **Lo que sigue sin probarse** (`docs/DESPLIEGUE.md`, «Lo que sigue sin probarse»): Apache y su `.htaccess`, un certificado de verdad (certbot), las unidades de systemd, un proxy inverso con `TRUSTED_PROXIES`, y las copias con un cron, un `rsync` y un servidor de correo reales.

## Baja
6. **Probar `deploy/desplegar-vps.sh --aplicar` en un VPS real.** Se probó en un clon local, con `composer` y `systemctl` falsos; la simulación y el respaldo funcionan, pero el `sudo systemctl reload` real no se ejecutó.
7. **Traducir más páginas al inglés.** Hoy solo están el encabezado, el pie, los errores, el formulario de pedir el retiro y la página retirada; personas, lugares, colecciones, productos y solicitudes siguen en español.
8. **Auditoría de accesibilidad del carrito del POS.** Su control de cantidad ya tiene etiqueta, pero la prueba de navegador no abre el carrito (pide una sesión con productos).
9. **PHPStan en nivel 8 o superior.** Hoy está en 7; los avisos de niveles más altos son sobre todo valores que pueden ser `null` (por ejemplo, lo que devuelve `preg_replace`).

## Ya resuelto (para no repetirlo)
- Un tope de `0` en `RETIRO_MAX_POR_HORA`, `SOLICITUD_MAX_POR_HORA` o `ENTREGA_MAX_POR_HORA` cierra el formulario con 429, y los de pendientes también.
- Los enlaces dentro de texto van subrayados y los controles de cantidad del POS tienen etiqueta.
- `hreflang` y `<html lang>` solo declaran lo que está traducido.
