# VPS Setup Scripts

Scripts automáticos, uno por paso, para configurar un VPS Ubuntu 24 LTS con:
- Java 21, PHP 8.3, Python 3, PostgreSQL, Nginx + SSL/HTTPS
- **Webmin** (panel de administración web, opcional)
- Extras opcionales: MariaDB, Apache Tomcat, Python + Whisper, servidor DNS propio

## 📚 Mapa de la documentación

| Documento | Para qué sirve |
|-----------|----------------|
| `README.md` (este) | Qué hace cada script, cómo usarlos, tests/CI, seguridad y troubleshooting |
| [ARCHITECTURE.md](docs/ARCHITECTURE.md) | Cómo está armado el servidor: stack, directorios, flujo de peticiones, seguridad, mantenimiento |
| [DEPLOYMENT.md](docs/DEPLOYMENT.md) | Despliegue de punta a punta en orden: VPS nuevo → DNS → `install-all` → endurecer → más dominios → base de datos → mantenimiento |
| [DOMAINS.md](docs/DOMAINS.md) | Cómo queda cada dominio en el servidor, agregar/quitar (`10_A`/`10_B`), DNS (registrador o BIND propio), SSL y mover un dominio |
| [TOOLS-AND-UTILITIES.md](docs/TOOLS-AND-UTILITIES.md) | Referencia de cada herramienta instalada (Nginx, PHP, Python, BD, Certbot, UFW...) |
| [00-LEEME.md](docs/00-LEEME.md) | Guía corta, con emojis, de tu Windows al VPS |
| [00-CONTEXTO_IA.md](docs/00-CONTEXTO_IA.md) | Resumen para que otra IA entienda el proyecto (stack, decisiones, comandos) |
| [02-PENDIENTES.md](docs/02-PENDIENTES.md) | Lo que queda por hacer, con prioridad |
| [01-CAMBIOS.md](docs/01-CAMBIOS.md) | Qué se cambió en la última pasada de pulido |

`_Garbage/` guarda, sin borrarlo, lo que quedó obsoleto (ver su README).

## 🗂️ Estructura de la carpeta

| Carpeta o archivo | Qué es |
|---|---|
| `00-…` a `10_C-…` `.sh`, `install-all.sh`, `remote-run.sh` | Los scripts que se ejecutan (se quedan en la raíz: se llaman por su nombre) |
| `lib.sh` y `lib/` | La biblioteca compartida, un módulo por tema (código) |
| `plantillas/` | El texto de los archivos de configuración que se generan (datos estáticos) |
| `config/` | `vps.env.example`, la plantilla de la configuración de `remote-run.sh`. Tu `vps.env` real va en esta carpeta, junto a los scripts, y está en `.gitignore` (datos propios, nunca en el repo) |
| `despliegue/` | `desplegar-vps.sh`: sube el código al VPS (simulacro por defecto, respalda antes, no borra) |
| `monitoring/` | El script del monitor que se instala en el servidor |
| `docs/` | La documentación larga (arquitectura, despliegue, dominios, herramientas) |
| `tests/` | `unidad/` (con stubs), `real/` (herramientas reales), `e2e/` (instalación completa) y `helpers.bash` |
| `_Garbage/` | Lo obsoleto, conservado |

## 🎛️ ¿Por qué Webmin y no CloudPanel/cPanel/Virtualmin?

- **cPanel**: requiere licencia paga.
- **Virtualmin / CloudPanel**: administran el servidor con su propia base de datos de sitios/usuarios y su propia convención de carpetas y CLI. Si el panel se cae o se desinstala, para cambiar cualquier cosa hay que reconstruir a mano su estructura propietaria — no hay equivalente directo en comandos estándar.
- **Webmin**: es una GUI delgada que **lee y edita los archivos de configuración nativos** (`/etc/nginx/`, `/etc/letsencrypt/`, crontab, `/etc/passwd`, reglas de `ufw`, etc.). Todo lo que haces desde Webmin es exactamente lo mismo que harías por SSH con `nginx`, `certbot`, `systemctl`, `useradd`. Si Webmin se cae o lo desinstalas, **nada deja de funcionar** — sigues administrando todo con los mismos comandos de siempre.

Por eso esta versión de los scripts **no depende de ningún panel**: instala el stack estándar (Nginx, PHP-FPM, Certbot, MariaDB/PostgreSQL) con comandos nativos, y Webmin se agrega **encima**, como capa visual opcional — nunca como requisito.

## 📐 Convención de nombres

Los archivos se numeran `NN` o `NN_LETRA`:

- **El número (`01`, `02`, `03`...) es secuencial** — indica el orden en que deben ejecutarse los grupos de pasos.
- **La letra (`_A`, `_B`, `_C`...) NO es secuencial** — agrupa pasos que comparten el mismo número porque son **independientes entre sí**, salvo que el script diga explícitamente "requiere X" (ahí sí hay una dependencia real de software, no de orden arbitrario).

Ejemplo: `02_A-install-java.sh` y `02_B-install-php.sh` pueden ejecutarse en cualquier orden entre sí, pero ambos deben completarse antes de `03-configure-nginx-site.sh`.

## 🧰 `lib.sh`

Todos los scripts sourcean `lib.sh`, que centraliza
patrones repetidos: `print_header`, `service_start_enable`, `ufw_allow`
(agrega una regla solo si UFW está realmente activo), `check_dependency`,
`deploy_files` (copia + permisos correctos),
`get_public_ip` (cacheada por sesión) y `verify_dns_resolution` (un solo
`dig` para dominio + www). `lib.sh` solo carga los módulos de `lib/` (un tema por
archivo: `nginx.sh`, `php.sh`, `validacion.sh`…). Si corres un script suelto, `lib.sh`,
`lib/` y `plantillas/` deben estar en la misma carpeta.

## 📄 `plantillas/`

El texto de cada archivo de configuración que generan los scripts (vhosts de Nginx, unidad
systemd, pool de PHP-FPM, `sshd`, `fail2ban`, logrotate, cron, zona de BIND…) vive en
`plantillas/<servicio>/`, no dentro del código. `render_template <ruta> NOMBRE=valor …`
cambia solo los marcadores `@@NOMBRE@@` que se le pasan, así que los `$uri` y `$host` de
Nginx quedan intactos, y falla sin escribir nada si queda un marcador sin valor. Los scripts
escriben con `render_to [-a] <destino> <plantilla> …`, que renderiza primero y solo toca el
destino si salió bien (nunca deja un archivo vacío). Para cambiar un timeout, un header o una
directiva basta editar el archivo de la plantilla.

## 🚀 Uso Rápido

### Opción 1: Instalación Automática (Recomendado)

```bash
chmod +x *.sh
./install-all.sh initech.fun admin@initech.fun
```

Instala el stack base (Java, PHP, Python, PostgreSQL, Nginx, Certbot; **Webmin solo con `--with-webmin`**), configura el sitio, pide SSL (salvo `--skip-ssl`), despliega la landing page, activa fail2ban + parches automáticos, headers de seguridad y rotación de logs, y termina con el healthcheck.

### Opción 2: Paso a Paso (para ver dónde falla algo)

```bash
chmod +x *.sh

# --- 01: prerequisito único ---
./01-system-update.sh

# --- 02: instalaciones independientes entre sí (cualquier orden) ---
./02_A-install-java.sh
./02_B-install-php.sh
./02_C-install-python.sh
./02_D-install-postgresql.sh
./02_E-install-nginx.sh
./02_F-install-certbot.sh
./02_J-install-webmin.sh          # Panel de administración (opcional pero recomendado)

# --- 03: configuración del sitio (necesita que 02 haya terminado) ---
./03-configure-nginx-site.sh initech.fun
curl http://initech.fun                     # Prueba SIN SSL primero

# --- 04: SSL (necesita DNS ya propagado) ---
./04-setup-ssl.sh initech.fun admin@initech.fun

# --- 05: (re)despliegue de la landing page ---
./05-deploy-landing-page.sh initech.fun
./05_B-deploy-paginas-astros.sh initech.fun   # opcional: /astros-3d/, /efemerides/ y /web-animations/

# --- 07: endurecimiento y operación (independientes entre sí) ---
./07_A-install-fail2ban-autoupdates.sh
./07_B-nginx-security-headers.sh
./07_D-setup-logrotate.sh
./07_E-nginx-performance.sh

# --- 08: verificación (solo lectura) ---
./08-healthcheck.sh initech.fun

# --- extras opcionales del grupo 02 (corre solo los que necesites) ---
./02_G-install-mariadb.sh          # MariaDB
./02_H-install-tomcat.sh           # Apache Tomcat (requiere 02_A ya hecho)
./02_I-install-python-whisper.sh   # Whisper + libs Python (requiere 02_C ya hecho)
```

## ⚠️ Importante: DNS primero

**Antes del paso 04 (SSL)**, tu dominio debe apuntar a la IP del VPS:

1. En el panel DNS de tu registrador, agrega registros **A**:
   ```
   @   → IP del VPS
   www → IP del VPS
   ```
2. Espera a que propague (15-60 min, hasta 24-48h según el registrador)
3. Verifica: `nslookup tudominio.com`

## 🖥️ Webmin — acceso y uso

Webmin escucha **solo en localhost del VPS**: no hay puerto 10000 abierto a internet (el login es el de root/sudo del sistema, un blanco de fuerza bruta). Se entra por un túnel SSH, que funciona con cualquier IP (fija o dinámica). Desde TU equipo:

```bash
ssh -L 10000:localhost:10000 usuario@IP_DEL_VPS     # deja esa terminal abierta
```

y en el navegador: `https://localhost:10000` (el certificado es autofirmado: acepta el aviso). Inicia sesión con el mismo usuario/contraseña que usas por SSH (root o tu usuario con sudo).

Alternativas: con una IP **fija**, `WEBMIN_ALLOW_FROM=<tu IP> ./02_J-install-webmin.sh` lo deja accesible directo (`https://IP_DEL_VPS:10000`) solo desde esa IP; `WEBMIN_PUBLIC=1` lo abre a todo internet (no recomendado).

**Módulos más útiles ya incluidos:**
- **Nginx Webserver** — edita server blocks, SSL, proxy, gzip directamente sobre `/etc/nginx/`
- **Users and Groups** — administra cuentas del sistema
- **Scheduled Cron Jobs** — cron visual
- **Firewall (UFW)** — reglas de puertos
- **Software Package Updates** — `apt update/upgrade` desde la web
- **File Manager** — navega y edita archivos del servidor

Todo lo que hagas ahí se refleja en los mismos archivos que tocan estos scripts — no hay dos fuentes de verdad.

## 📦 Todos los Scripts

| Paso | Script | Qué hace |
|------|--------|----------|
| 00 | `00-preflight.sh [dominio]` | Comprobación **previa** a `install-all` (solo lee): Ubuntu 24.04, RAM, disco, puertos 80/443 libres, SSH en el puerto 22 (si no, `01` te dejaría fuera con UFW), repositorios de Ubuntu y Let's Encrypt alcanzables y, con dominio, el DNS. Sale con 1 si algo falla |
| 01 | `01-system-update.sh` | Actualiza APT, instala utilidades base (git, curl, build-essential) y **activa UFW** (con SSH permitido —con `limit`: frena a una IP que abre más de 6 conexiones en 30 s— antes de encenderlo). Ajusta apt para que no se cuelgue: espera el lock hasta 5 min, conserva tus configs y `needrestart` reinicia servicios solo |
| 02_A | `02_A-install-java.sh` | Instala Java 21 (OpenJDK) |
| 02_B | `02_B-install-php.sh` | Instala PHP 8.3 + FPM + extensiones comunes. Deja el pool `www` por defecto en `ondemand` con pocos procesos (`PHP_WWW_MAX_CHILDREN`): las apps usan su propio pool |
| 02_C | `02_C-install-python.sh` | Instala Python 3 + pip + venv |
| 02_D | `02_D-install-postgresql.sh` | Instala y arranca PostgreSQL |
| 02_E | `02_E-install-nginx.sh` | Instala y arranca Nginx |
| 02_F | `02_F-install-certbot.sh` | Instala Certbot (Let's Encrypt) |
| 02_G | `02_G-install-mariadb.sh` | *(Opcional)* Instala MariaDB |
| 02_H | `02_H-install-tomcat.sh` | *(Opcional)* Instala Apache Tomcat — requiere que `02_A` (Java) ya haya corrido |
| 02_I | `02_I-install-python-whisper.sh` | *(Opcional)* Instala Whisper (OpenAI, transcripción de audio) + ffmpeg + librerías Python básicas en un venv en `/opt/venvs/whisper` — requiere que `02_C` (Python) ya haya corrido. Instala una versión **fija** de Whisper (`WHISPER_VERSION`, por defecto `20250625`), se detiene antes de instalar si quedan menos de `WHISPER_MIN_GB` (8) GB libres (`WHISPER_FORCE=1` lo salta) y avisa qué modelos caben según la RAM |
| 02_J | `02_J-install-webmin.sh` | Instala Webmin (panel de administración web, opcional: `install-all.sh` solo lo instala con `--with-webmin`). Por defecto escucha **solo en localhost** (`bind=127.0.0.1`, sin regla de UFW) y se entra por túnel SSH; `WEBMIN_ALLOW_FROM=<IP fija>` lo abre solo a esa IP y `WEBMIN_PUBLIC=1` a todo internet. Re-correrlo cierra una regla abierta de una instalación anterior |
| 03 | `03-configure-nginx-site.sh <dominio>` | Crea el virtual host de Nginx (estático, sin PHP) y copia la landing page |
| 04 | `04-setup-ssl.sh <dominio> [email] [--force] [--staging]` | Obtiene certificado SSL. Verifica antes que el DNS apunte al VPS; sin terminal y con el DNS mal, **aborta** para no gastar un intento de Let's Encrypt (`--force` lo salta). `--staging` pide un certificado de prueba sin límite semanal |
| 05 | `05-deploy-landing-page.sh` | (Re)copia los archivos de la landing page |
| 05_B | `05_B-deploy-paginas-astros.sh <dominio>` | *(Opcional)* Publica `astros-3d/`, `efemerides/` y `web-animations/` en `/astros-3d/`, `/efemerides/` y `/web-animations/` del dominio de la landing. Copia solo lo que las páginas cargan. Requiere `03`; para actualizarlas, se corre otra vez |
| 07_A | `07_A-install-fail2ban-autoupdates.sh` | Instala fail2ban y actualizaciones automáticas de seguridad (sin reinicio automático). Jails: SSH, Nginx (bots que barren rutas como `wp-login.php`, fuerza bruta a `auth_basic` y peticiones malformadas, en los logs de **todos** los dominios) y `recidive` (una semana fuera a quien reincide) |
| 07_B | `07_B-nginx-security-headers.sh` | Agrega HSTS, X-Frame-Options, X-Content-Type-Options y Referrer-Policy a todos los dominios, oculta la versión de Nginx (`server_tokens off`) y define un vhost por defecto que corta el tráfico por IP o con un Host ajeno (archivos en `conf.d/`) |
| 07_C | `07_C-harden-ssh.sh` | *(Opcional, requiere tu llave pública)* Autoriza tu llave y desactiva login por contraseña y de root. Exige confirmar que ya probaste la llave; `--revert` lo deshace |
| 07_D | `07_D-setup-logrotate.sh` | Rota los logs de Nginx por dominio (`/var/log/nginx/<dominio>/*.log`), que el logrotate del paquete no cubre. También limita el journal de systemd (los logs de gunicorn, PHP-FPM, fail2ban…) a `JOURNAL_MAX_USE` (200M por defecto) con un drop-in propio en `/etc/systemd/journald.conf.d/` |
| 07_E | `07_E-nginx-performance.sh` | Amplía gzip (CSS/JS/JSON/XML/SVG, también respuestas de apps tras proxy) y activa `open_file_cache` para todos los dominios. Si `nginx -t` rechaza la config, quita su archivo |
| 08 | `08-healthcheck.sh` | Solo lectura: revisa servicios, UFW, puertos, DNS, HTTPS, certificado y headers. Sale con código 1 si algo falla. Uso: `./08-healthcheck.sh tudominio.com` |
| 09_A | `09_A-setup-monitoring.sh` | *(Opcional)* Monitoreo cada 15 min (disco, RAM, carga, certificados, servicios) con alertas a webhook (Slack/Discord/Mattermost) y/o correo. Solo avisa cuando cambia el estado |
| 06_A | `06_A-setup-php-app.sh <app> <dominio> [--docroot public]` | *(Opcional)* Configura una app PHP adicional. Si la carpeta ya tiene tu código, re-correrlo (p. ej. para cambiar el límite de subida) **no lo reemplaza**: solo crea la página de prueba en una carpeta vacía. Permite subidas de hasta `MAX_UPLOAD` (20M por defecto) en Nginx y en PHP. Cada app corre con su usuario `app-<app>` y su pool de PHP-FPM (`PHP_MAX_CHILDREN`, 5 por defecto), y trae su base PostgreSQL en `.env` (`APP_DB=0` la omite). Nginx no sirve archivos ocultos (`.git`, `.env.example`…; sí `/.well-known/` para certbot), `vendor/` ni `composer.json`; con `--docroot public` (Laravel, Symfony…) solo sirve esa subcarpeta, y re-correr sin la opción la conserva |
| 06_B | `06_B-setup-python-app.sh <app> <dominio> [puerto]` | *(Opcional)* Configura una app Python (Flask + Gunicorn). Cada app necesita su propio puerto local (por defecto 8000): el script rechaza uno que ya use otra app. Como en `06_A`, re-correrlo no pisa tu `app.py`: solo actualiza el servicio y el proxy. `MAX_UPLOAD` (20M) y `PROXY_TIMEOUT` (120s, igual en Nginx y gunicorn) son configurables Cada app Python corre con **su propio usuario de sistema** (`app-<nombre>`), en una carpeta 750 solo suya, y con **su propia base de datos y rol** PostgreSQL (`app_<nombre>`, sin acceso a las demás): su `DATABASE_URL` queda en un `.env` modo 600 que el servicio carga. `APP_DB=0` omite la base |
| 06_C | `06_C-setup-dns-server.sh <dominio> [ip] [secundario-ovh]` | *(Opcional)* Instala BIND9 como servidor DNS propio, solo autoritativo (`recursion no`), con registro CAA (solo Let's Encrypt) y AAAA si das `VPS_IP6=`. Sin IP usa la pública detectada — solo si tu registrador **no** tiene gestión de registros DNS (A/CNAME/TXT) |
| 06_D | `06_D-setup-tomcat-app.sh <dominio> [context]` | *(Opcional)* Configura Nginx como reverse proxy hacia Tomcat para un dominio (con la app en la raíz, `/manager` y `/host-manager` devuelven 404) — requiere `02_H` ya hecho. Admite `MAX_UPLOAD` y `PROXY_TIMEOUT` como 06_B |
| 06_E | `06_E-setup-marcalibros-app.sh <dominio> [--png] [--repo DIR]` | *(Opcional)* Instala la app Marcalibros (`marcalibros-plataforma-pos-brand-identity/app`) copiando el código del monorepo a `/var/www/marcalibros/` (de root, con dos renombres seguidos, sin copiar sobre el sitio en uso), sus datos en `/var/lib/marcalibros` (del usuario `app-marcalibros`, 750), su pool de PHP-FPM propio, un vhost que manda todo a `public/index.php` y la limpieza diaria en `/etc/cron.d/marcalibros` (corre como `app-marcalibros`). Re-correrlo actualiza el código y conserva datos y PNG; si los datos son de una instalación anterior (de `www-data`), se detiene antes de tocar nada y te dice el `chown -R`. `--png` genera los PNG del catálogo (necesita Pillow y numpy). `MAX_UPLOAD` es 6M; `MARCALIBROS_RETENTION_DAYS` fija los días de conservación (por defecto 0: no se borran nunca). Solo admite un dominio |
| 10_A | `10_A-add-domain.sh` | Agrega un dominio nuevo (landing/php/python/tomcat/marcalibros, `--ssl` y `--port` opcionales) encadenando los scripts anteriores |
| 10_B | `10_B-remove-domain.sh` | Quita un dominio **archivando** (no borrando) su vhost, sitio y logs |
| 10_C | `10_C-deploy-app.sh <app> [--repo URL] [--branch RAMA] [--key ARCHIVO]` | Despliega el código de una app PHP o Python **desde git, como el usuario de la app**: la primera vez, con `--repo`; después basta `./10_C-deploy-app.sh <app>` (como un `git pull`). Repo privado: una *deploy key* de solo lectura con `--key` (se copia a una carpeta solo de la app, modo 600; el archivo original no se toca ni se imprime); no admite tokens en la URL. Aparta (no borra) la página de ejemplo, se niega si el repo trae un `.env` o si hay cambios locales sin guardar, instala `requirements.txt` o corre `composer install` (en la raíz de la app o, si el docroot está en una subcarpeta como `<proyecto>/public`, en `<proyecto>/`, que es donde se busca el `composer.json`), y en Python reinicia el servicio y comprueba que queda activo |
| — | `remote-run.sh` | Desde TU equipo: sube `vps-setup/` por SSH (solo llave) y ejecuta un script en el VPS. Config en `vps.env` (ver `config/vps.env.example`) |
| — | `install-all.sh` | Ejecuta 01 → 02_A..F (+02_J con `--with-webmin`) → 03 → 04 (salvo `--skip-ssl`) → 05 → 07_A → 07_B → 07_D → 07_E en orden y termina corriendo 08. Admite `--dry-run`, `--resume`, `--yes`, `--with-webmin` y `--skip-ssl`. Guarda un log de cada corrida en `~/.local/state/vps-setup/install-all-<fecha>.log` y no deja correr dos a la vez (candado con `flock`) |

Los pasos `02_G`/`02_H`/`02_I` y todos los `06_*` son opcionales e independientes entre sí — instala solo los que necesites. Las notas "requiere X ya hecho" son las únicas excepciones a "cualquier orden": son dependencias reales de software, no de orden de ejecución arbitrario.

## 🔁 `install-all.sh`: dry-run y reanudación

```bash
./install-all.sh initech.fun admin@initech.fun --dry-run   # muestra el plan, no ejecuta nada
./install-all.sh initech.fun admin@initech.fun --yes       # sin confirmación
./install-all.sh initech.fun admin@initech.fun --resume    # tras un fallo: salta lo ya hecho
./install-all.sh initech.fun admin@initech.fun --with-webmin   # incluye el panel Webmin (solo por túnel SSH)
./install-all.sh initech.fun admin@initech.fun --skip-ssl  # instala todo antes de que el DNS apunte; SSL luego con 04
```

El avance se guarda por dominio en `~/.local/state/vps-setup/install-all.state`. Si un paso falla, el script
imprime el comando exacto para retomar. Sin `--resume`, una corrida nueva empieza de cero.

## 🔑 Cuando el VPS exista (checklist)

0. Al crear el VPS elige la imagen **Ubuntu 24.04 LTS**. `01` se niega a correr en otra versión (Ubuntu 26.04 trae PHP 8.5 y los paquetes `php8.3-*` no existen); `ALLOW_UNSUPPORTED_OS=1` lo salta bajo tu riesgo.
1. Genera una llave en TU equipo: `ssh-keygen -t ed25519` (la privada nunca sale de tu equipo ni va al repo).
2. Entra una vez con la contraseña inicial que da el proveedor y autoriza la llave (`ssh-copy-id`), o pásala a `07_C`.
3. Copia `config/vps.env.example` a `vps.env` y completa `VPS_HOST`/`VPS_USER`/`VPS_KEY` (`vps.env` está en `.gitignore`).
4. `./remote-run.sh install-all.sh tudominio.com tu@email.com --dry-run`, y luego sin `--dry-run`.
5. `./remote-run.sh 07_C-harden-ssh.sh "$(cat ~/.ssh/id_ed25519.pub)"` **después** de comprobar el login con llave desde otra terminal.
6. `./remote-run.sh 09_A-setup-monitoring.sh <webhook-url>` y `./remote-run.sh 08-healthcheck.sh tudominio.com`.

Nunca pegues contraseñas ni llaves privadas en el chat, en commits ni en `vps.env`: usa llave SSH. Si se comparte
una contraseña por error, hay que rotarla.

## 🧪 Tests y CI

```bash
bats -r vps-setup/tests/unidad                        # la suite completa (usa stubs: no tocan el sistema real)
sudo -E REAL_TESTS=1 bats vps-setup/tests/real        # con nginx/logrotate/sshd REALES (escribe en /etc: solo CI o maquina desechable)
sudo REAL_E2E=1 vps-setup/tests/e2e/run.sh            # install-all DE VERDAD + apps (Ubuntu 24.04 con systemd, desechable)
shellcheck -S warning vps-setup/*.sh vps-setup/monitoring/*.sh
```

Los tests se agrupan por tema, no por fecha: `tests/unidad/<tema>/<script o módulo>.bats` (`lib/` un archivo por módulo de
`lib/`, `ssh/`, `nginx/`, `php/`, `python/`, `aislamiento/`, `dominios/`, `despliegue/`, `instalacion/`, `monitoreo/`,
`seguridad/`, `ssl/`), `tests/real/` y `tests/e2e/`; las utilidades comunes están en `tests/helpers.bash`. Cubren `lib.sh`, el orquestador (`--dry-run`/`--resume`/fallos/IP heredada), el healthcheck, el monitor y
los scripts 07_*/09_A, con `sudo`, `systemctl`, `curl`, etc. simulados. El workflow `.github/workflows/vps-setup.yml`
corre `bash -n`, ShellCheck y bats en cada PR que toque `vps-setup/`. Lo que **no** cubren: comportamiento real de
apt, systemd, certbot, fail2ban ni ufw — eso solo se valida en un VPS. Las pruebas de `tests/real/` sí ejecutan el Nginx, logrotate y sshd reales (vhosts con `nginx -t` y sirviendo tráfico, rotación forzada de logs, `sshd -t`/`sshd -T`), sin Docker, en el runner de CI.

**Prueba de punta a punta (`tests/e2e/run.sh`, workflow `vps-setup-e2e.yml`):** en un runner Ubuntu 24.04 con systemd
corre `install-all.sh --with-webmin --skip-ssl` con `apt` y servicios reales, y después instala una app PHP, una Python
(servicio systemd), Tomcat, BIND, alta/baja de dominios y el monitoreo, comprobando cada resultado desde fuera
(HTTP, headers, gzip, `/manager` 404, BIND sin recursión, etc.). Corre en los PR que cambian scripts, cada lunes y a
mano. Lo único que no puede probar es emitir el certificado (necesita DNS público).

## 🌐 Agregar / quitar dominios

```bash
./10_A-add-domain.sh nuevo.com --ssl --email yo@nuevo.com            # landing + HTTPS + healthcheck
./10_A-add-domain.sh app.nuevo.com --type php --name tienda          # tambien: python, tomcat (--context RUTA)
./10_A-add-domain.sh nuevo.com --dry-run                             # muestra los pasos sin ejecutar
./10_B-remove-domain.sh nuevo.com [--app tienda] [--purge-app] [--yes] [--dry-run]
```

`10_A` encadena los scripts 03/06_A/06_B/06_D/06_E, opcionalmente 04 (`--ssl`, el DNS ya debe apuntar al VPS) y 08.
`10_B` **no borra nada** (salvo que pidas `--purge-app`, que además de archivar borra la base, el rol y el usuario de la
app, con un `pg_dump` previo en la carpeta archivada): mueve el vhost, el sitio, los logs (y con `--app` la app y su unidad systemd) a
`/var/backups/vps-setup/removed/<dominio>-<fecha>/`, comprueba `nginx -t` antes de archivar (si falla, restaura el
sitio) y al final indica cómo quitar el certificado y la zona DNS, que no toca. En apps php/python también
archiva la carpeta de la app y su servicio systemd (no llevan el nombre del dominio): la app se toma de la marca
del vhost, o de `--app` si se indica.

**Un dominio, un sitio.** Todos los scripts nombran el vhost por el dominio (`sites-available/<dominio>`) y le ponen
una marca `# vps-setup: <tipo> <app>` en la primera línea. Re-correr el mismo script para el mismo dominio vale;
crear otro tipo de sitio (o otra app) en un dominio que ya tiene uno falla con un mensaje que indica cómo quitar el
anterior, igual que si otro sitio activo ya declara ese `server_name`. Ningún script usa un dominio por defecto:
sin argumentos muestran el uso y salen con código 2.

## ⚙️ Ajustes por variable de entorno

| Variable | Por defecto | Para qué |
|----------|-------------|----------|
| `MAX_UPLOAD` | `20M` | Tamaño máximo de una petición/subida en las apps (`06_A`, `06_B`, `06_D`, y `10_A` que los llama; `06_E` usa 6M). En PHP el límite es global y solo sube |
| `PROXY_TIMEOUT` | `120s` | Cuánto espera Nginx a una app Python/Tomcat (y el `--timeout` de gunicorn) |
| `JOURNAL_MAX_USE` | `200M` | Tope del journal de systemd (`07_D`): evita que los logs llenen un disco chico. Se ve con `journalctl --disk-usage` |
| `WHISPER_VERSION` / `WHISPER_MIN_GB` | `20250625` / `8` | Versión fija de `openai-whisper` y GB libres mínimos para instalar (`02_I`); `WHISPER_FORCE=1` salta la comprobación de disco |
| `GUNICORN_WORKERS` | según CPU y RAM | Workers de gunicorn por app Python (`06_B`). Por defecto 2×CPU+1, acotado a RAM÷512 MB (mínimo 2): 1 GB → 2, 2 GB → 3 |
| `RATE_LIMIT` | `10r/s` | Peticiones por segundo (`r/s`) o por minuto (`r/m`) que acepta cada IP en una app Python (`06_B`, con `limit_req` de Nginx); lo que pasa recibe un 429. `0` quita el limite |
| `RATE_BURST` | `20` | Cuantas peticiones de mas acepta Nginx de golpe antes de aplicar `RATE_LIMIT` (`06_B`) |
| `APP_MEMORY_MAX` | 75 % de la RAM | Tope de memoria (`MemoryMax` de systemd) de cada app Python (`06_B`): si lo pasa, el kernel mata un worker de esa app y no el resto del VPS. `infinity` lo quita |
| `PYTHON_APP_PACKAGES` | `flask==3.1.3 gunicorn==27.0.1` | Lo que `06_B` instala en el entorno virtual, con versiones fijas |
| `PHP_WWW_MAX_CHILDREN` | `2` | Procesos máximos del pool `www` por defecto de PHP-FPM, que `02_B` deja en `ondemand` (las apps llevan su propio pool) |
| `PHP_MAX_CHILDREN` | `5` | Procesos máximos del pool PHP-FPM de cada app PHP (`06_A`) y de Marcalibros (`06_E`); `ondemand` |
| `PHP_DOCROOT` | vacío | Igual que `06_A --docroot`: subcarpeta de la app que Nginx sirve como raíz web |
| `APP_DB` | `1` | Con `0`, `06_A` y `06_B` no crean la base PostgreSQL de la app ni su `.env` |
| `PHP_VERSION` | `8.3` | Versión de PHP del stack, fijada en un solo lugar (`lib.sh`) |

Ejemplo: `MAX_UPLOAD=100M ./10_A-add-domain.sh fotos.com --type php --name fotos`.

## 🔒 Seguridad

Lo que los scripts endurecen: UFW activo con SSH permitido antes de encenderlo (01), fail2ban en SSH, Nginx y
reincidentes, y parches automáticos (07_A), headers de seguridad, `server_tokens off` y vhost por defecto (07_B), SSH solo con llave y sin
root (07_C, opcional), logs rotados (07_D), Tomcat solo en loopback y sin `/manager` público (02_H, 06_D), BIND solo
autoritativo (06_C), unidades systemd de apps Python con sandbox básico (06_B), descargas a directorios temporales
privados (02_J), entradas validadas con listas blancas y `remote-run.sh` solo por llave.

Límites conocidos (decisiones de diseño, no bugs):
- Las apps **PHP** (`06_A`), **Python** (`06_B`) y **Marcalibros** (`06_E`) están aisladas: usuario `app-<nombre>` y
  carpeta (o datos) 750; las PHP y Marcalibros, además, con su pool de PHP-FPM y su socket; las PHP y Python, con su base
  propia. Lo que sigue compartido: Nginx (`www-data`) y el servidor PostgreSQL (un rol por app).
- `remote-run.sh` usa `StrictHostKeyChecking=accept-new`: confía en la huella del VPS en la primera conexión. Verifícala
  con la consola del proveedor si te preocupa un MITM en esa primera vez.
- Webmin (02_J) escucha solo en localhost. Para agregar su repositorio se ejecuta como root `webmin-setup-repo.sh`, el
  instalador oficial de Webmin, bajado de un **commit fijo** y comparado con su SHA-256 antes de correrlo (si no coincide,
  no se ejecuta). Para subir de version, revisa el script del commit nuevo y cambia `WEBMIN_SETUP_COMMIT` y
  `WEBMIN_SETUP_SHA256` en `02_J` (o pasalos por el entorno). El paquete `webmin` que se instala despues lo verifica `apt`
  con la firma del repositorio. `06_B` instala Flask y gunicorn en versiones fijas (`PYTHON_APP_PACKAGES`); las librerias
  de `02_I` se instalan con `pip` sin fijar versiones.
- Las apps ven los procesos de las demás (`/proc` sin `hidepid`): por eso ningún script pasa secretos por la línea de comandos
  (contraseñas de bases por stdin, la URL del webhook del monitor por stdin de curl). Un `hidepid=2` en `/proc` lo cerraría del todo,
  pero no está probado en Ubuntu 24.04 y puede afectar a systemd, así que no se activa por defecto.
- Los certificados y la zona DNS no se eliminan al quitar un dominio con `10_B` (se indican los comandos).

## 🛡️ Validación de entradas

Los scripts que reciben dominio, email, nombre de app, IP, context path o URL de webhook los validan con listas
blancas (`validate_*` / `require_valid` en `lib.sh`) **antes de tocar el sistema**: un valor con espacios, `;`,
`$(...)` o saltos de línea terminaría dentro de archivos de Nginx/systemd/cron o de comandos con `sudo`. Un valor
inválido sale con código 2 y un mensaje que explica el formato esperado. `remote-run.sh` valida host, usuario,
puerto y directorio remoto (un host que empiece con `-` se leería como opción de ssh).

## ✅ Verificación Post-Instalación

Lo más rápido: `./08-healthcheck.sh tudominio.com` hace todo lo de abajo (y más) de una vez.
`install-all.sh` ya lo corre al final. A mano:

```bash
# Servicios
sudo systemctl status nginx php8.3-fpm postgresql webmin

# Logs
sudo tail -f /var/log/nginx/tudominio.com/error.log

# SSL
sudo certbot certificates

# Landing page (una carpeta por dominio)
ls -la /var/www/landing-page/tudominio.com/
```

## 🆘 Troubleshooting

**`curl http://tudominio.com` no responde:** revisa `03-configure-nginx-site.sh` (¿corrió sin errores? `sudo nginx -t`)

**El paso 04 (SSL) falla:** el DNS aún no propaga. Espera y vuelve a intentar: `./04-setup-ssl.sh tudominio.com tu@email.com`

**Landing page no se ve:** verifica permisos con `sudo chown -R www-data:www-data /var/www/landing-page/tudominio.com`

**No puedo entrar a Webmin:** no hay puerto abierto a propósito: abre antes el túnel (`ssh -L 10000:localhost:10000 usuario@IP_DEL_VPS`) y entra a `https://localhost:10000`. Si no responde, mira el servicio (`sudo systemctl status webmin`) y que escuche en `127.0.0.1:10000` (`sudo ss -ltn | grep 10000`)

## 🎯 Próximos Pasos (opcionales)

```bash
./06_A-setup-php-app.sh mi-app dominio.com      # App PHP
./06_B-setup-python-app.sh mi-app dominio.com   # App Python
./06_D-setup-tomcat-app.sh dominio.com mi-app   # App Java (Tomcat) detrás de Nginx
./06_E-setup-marcalibros-app.sh dominio.com     # Marcalibros (necesita el monorepo completo)
```

Más documentación: ver el [mapa de la documentación](#-mapa-de-la-documentación) al inicio.
