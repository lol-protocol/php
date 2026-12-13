# Cambios del pulido de `url-routing/`

Una línea por ítem. Diagnóstico hecho sobre el repositorio, solo de lectura, antes de aplicar.

## Correcciones
- ✅ **C1** · `deploy/nginx.conf.example` · aviso de que el socket `php8.3-fpm.sock` lleva la versión de PHP (la de Ubuntu 24.04) y de dónde ver el que corresponde (`ls /run/php/`). El valor no cambia.
- ✅ **C2** · `docs/DESPLIEGUE.md` · los dos lugares con `php8.3-fpm` dicen que el nombre cambia con la versión de PHP y cómo encontrarlo.
- ✅ **C3** · `docs/DESPLIEGUE.md` · aclara que Ubuntu 26.04 no se ha probado (la guía y la CI son de 24.04 con PHP 8.3).
- ✅ **C4** (hallado al aplicar) · `deploy/nginx.conf.example` · el ejemplo trae `root /var/www/url-routing/public`, pero la guía clona en `/var/www/php`; un comentario lo dice. El valor no cambia (la guía ya pedía ajustar la raíz).

## Opcionales
- ✅ **D1** · `00-LEEME.md` · resumen corto con emojis y los pasos en el VPS. **Los pasos de Windows quedaron como FALTANTE**: no consta cómo se copian los cambios desde Windows.
- ✅ **D2** · `00-CONTEXTO_IA.md` · stack, arquitectura de una petición, decisiones que no se cambian, dependencia hermana y comandos, con las rutas actuales (`src/`, `resources/`).
- ✅ **D3** · `deploy/desplegar-vps.sh` · simula por omisión; `--aplicar` respalda (permisos 600, sin `vendor/`), hace `git pull --ff-only`, instala, migra y recarga el servicio `php*-fpm` que encuentre. No copia archivos ni usa `rsync`.
- ✅ **D4** · `02-PENDIENTES.md` · lo que queda, con prioridad.
- ✅ `README.md` y `docs/DESPLIEGUE.md` (paso 9) · mencionan los archivos y el script nuevos.

## Lo que no se hizo
- ⚠️ **Secretos reales:** no había ninguno. `.env` no está versionado y `.env.example` trae las claves vacías, así que no hizo falta un `.env.ejemplo` nuevo.
- ⚠️ **No se renombró nada** ni se tocó código de la aplicación: solo ejemplo de nginx, documentación y un script nuevo.
- 🧪 **No se pudo probar** `desplegar-vps.sh --aplicar` en un VPS real ni en Ubuntu 26.04; se probó en un clon local con `composer` y `systemctl` falsos.

# Segundo pulido de `url-routing/`

Diagnóstico solo de lectura (código compilado, servidor y scripts probados de verdad), y después se aplicó lo aprobado.

## Correcciones
- ✅ **C1** · `.github/workflows/pruebas-url-routing.yml` · la matriz suma PHP 8.5 (el de Ubuntu 26.04). Corre, pero **no bloquea** (`continue-on-error`) hasta ver qué avisa; antes la CI llegaba solo hasta 8.4.
- ✅ **C2** · `deploy/nginx.conf.example`, `deploy/smoke-test.sh`, `README.md` · el `root` de ejemplo pasa a `/var/www/php/url-routing/public`, que es donde la guía instala el código. **Esto cambia lo decidido en C4 del primer pulido** (allí el valor se dejó igual y se avisó con un comentario): el smoke test reemplaza ahora la ruta nueva.
- ✅ **C3** · `.github/workflows/pruebas-url-routing.yml` · los dos comentarios citan `src/Support/Dominio/FiltroPedidos.php`, donde vive ahora.
- ✅ **C4** · `database/genealogy/migrations/005_...sql` y `006_...sql` · dos comentarios citan `Support/Dominio/Retiros.php` y `Support/Dominio/FiltroPedidos.php`. El `Migrator` no calcula huella de las migraciones, así que cambiar un comentario no afecta a las ya aplicadas.

## Lo que no se hizo
- 🧪 **No se pudo probar** PHP 8.5 aquí (solo hay PHP 8.3): C1 existe para averiguarlo. Tampoco se corrió el smoke test completo (pide nginx y PHP-FPM, que corre la CI) ni `shellcheck` (no está instalado).
- ⚠️ No se tocó código de la aplicación ni se renombró nada.

