# Contexto para otra IA: vps-setup

Estado: sin VPS real todavía. Todo se probó en CI (Ubuntu 24.04 desechable con systemd), no en OVH.

## Qué es
Scripts bash que dejan un VPS Ubuntu 24.04 LTS listo: Nginx, PHP 8.3-FPM, Python (gunicorn), PostgreSQL,
Certbot, UFW, fail2ban, monitoreo y, opcionales, BIND, MariaDB, Tomcat 10, Whisper y Webmin.

## Estructura (cada cosa en su carpeta)
- Scripts numerados en la raíz (`00-…` a `10_C-…`, `install-all.sh`, `remote-run.sh`): se llaman por su nombre.
- `lib.sh` carga `lib/*.sh` (un módulo por tema, lista explícita y ordenada; `config` va primero).
- `plantillas/<servicio>/`: texto de cada archivo generado. `render_template RUTA NOMBRE=valor …` cambia solo
  los `@@NOMBRE@@` (los `$uri` de Nginx quedan intactos); falla si queda un marcador sin valor.
  Para ESCRIBIR el archivo usa `render_to [-a] <destino> RUTA NOMBRE=valor …` (renderiza primero y solo escribe
  si salió bien; con `-a` agrega). **No** uses `render_template … | sudo tee`: sin `pipefail` un marcador sin
  valor deja el destino vacío y el script sigue.
- Helpers de `lib/salida.sh`: `print_header`, `print_box` (recuadros), `require_arg`, `usage_error` (error de
  uso a stderr, código 2) y `need_value` (exige el valor de una opción). Las rutas por defecto (`WWW_DIR`,
  `NGINX_DIR`, `SYSTEMD_DIR`, `NGINX_LOG_DIR`, `CRON_DIR`…) se fijan solo en `lib/config.sh`.
- `config/vps.env.example` (el `vps.env` real va junto a los scripts y está en `.gitignore`).
- `monitoring/`, `despliegue/` (subida con respaldo), `docs/`, `_Garbage/` (obsoleto, se conserva).
- `tests/unidad/<tema>/` (bats con stubs), `tests/real/` (nginx, sshd, BIND… reales), `tests/e2e/run.sh`.

## Decisiones que no se cambian sin preguntar
- Sin Docker y sin backups automáticos. Nada se borra: se archiva o se mueve a `_Garbage/`.
- Aislamiento por app: usuario `app-<nombre>`, carpeta 750, pool PHP-FPM propio, rol y base `app_<nombre>`.
- Un vhost por dominio, con la marca `# vps-setup: <tipo> <app>` en la primera línea; los scripts no tocan
  vhosts sin marca.
- Webmin: solo por localhost/túnel SSH. El script de repositorio de Webmin no se fija (descarga otro script).
- Una contraseña del dueño quedó en el historial de `refs/pull/3/head` y se considera comprometida: hay que
  rotarla. Nunca pegar contraseñas ni llaves privadas en chat, commits ni `vps.env`.

## Reglas del monorepo (`CLAUDE.md` de la raíz)
Responder en español; un PR por carpeta; PR en borrador, que cada sesión fusiona cuando esté en verde (solo los suyos); archivos
compartidos (README raíz, `CLAUDE.md`, `.gitignore`, `manifiesto.tsv`) en PR chico y aparte.

## Comandos (desde la raíz del repo)
- `shellcheck -S warning vps-setup/*.sh vps-setup/lib/*.sh vps-setup/despliegue/*.sh vps-setup/monitoring/*.sh`
- `bats -r vps-setup/tests/unidad` (304 pruebas); reales: `sudo -E REAL_TESTS=1 bats vps-setup/tests/real`.
- PR en la nube: `gh api` REST (no hay `gh pr`); crear con `-F draft=true`.

## Dependencias
Solo apt de Ubuntu (más el repositorio de Webmin si se pide). Sin librerías externas en el código.
Para probar: `bats` y `shellcheck`.
