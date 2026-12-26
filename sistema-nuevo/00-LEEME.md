# 🧭 sistema-nuevo · guía corta

Panel de backoffice para revisar la actividad de un usuario, acción por acción. 🐘 PostgreSQL + 🐘 PHP + ☕ Java + 🖥️ panel JS.

## ▶️ Probarlo en tu máquina
1. 📦 Necesitas PHP (con `pdo_pgsql` y `mbstring`), JDK y PostgreSQL.
2. 🔑 Copia `.env.ejemplo` a `.env`, completa `BACKOFFICE_BD_CLAVE` y cárgalo: `set -a; . ./.env; set +a`.
3. 🚀 `./ejecutar.sh` (la primera vez siembra la base; después conserva tus notas y filtros). Si una actualización pide recrear la base y ya tienes datos, se detiene y te avisa.
4. 🌐 Abre http://localhost:8082 · usuario demo `admin` / `admin123`.

## 🪟➡️🐧 De Windows al VPS
Todavía no hay servidor. Cuando lo haya, este es el camino recomendado: **los cambios viajan por GitHub, no se copian archivos a mano**.

1. 🔀 El cambio se fusiona en `master`, en GitHub.
2. 🔑 Abre PowerShell y entra al servidor: `ssh tu_usuario@IP_DEL_VPS`.
3. 📥 La primera vez, trae el código a `/var/www/php`: `git clone https://github.com/lol-protocol/php.git /var/www/php`. Entra en `/var/www/php/sistema-nuevo`.
4. 🧪 Simula primero: `deploy/desplegar-vps.sh` (no cambia nada).
5. ✅ Si se ve bien: `deploy/desplegar-vps.sh --aplicar` (respalda el código y la base, `git pull --ff-only`, recompila Java).
6. 🔁 Reinicia los servicios. **FALTANTE:** el repositorio no trae unidades de systemd; usa `COMANDO_REINICIO`.

Antes del paso 4, carga tu clave para que el respaldo la use: `set -a; . ./.env; set +a`.

## 🌐 Verlo desde fuera del servidor
Los tres servicios escuchan solo en `localhost`. Un proxy web (nginx, con TLS) publica el panel y la API en la misma dirección:

```nginx
location /api/ {
    proxy_pass http://127.0.0.1:8000;
    proxy_set_header Host $host;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
}
location / {
    proxy_pass http://127.0.0.1:8082;
}
```

## ⚠️ Ojo
- 🗑️ `./ejecutar.sh --regenerar` BORRA notas, filtros y configuración de alertas.
- 🔐 La clave por defecto de la base es solo de desarrollo. Si la cambias después del primer arranque, cámbiala también en PostgreSQL (`preparar-postgres.sh` te dice cómo).
- 📚 Todo el detalle está en `README.md`.
