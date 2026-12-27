# 📞 phone-directory · léeme rápido

Lee guías telefónicas históricas (6 idiomas) y las guarda en una base de datos para buscar personas y empresas.
El detalle completo está en `README.md`; esto es solo lo que necesitas para **llevarlo de Windows a tu VPS**.

## 🔒 Antes de nada
Guarda nombres, direcciones y teléfonos de personas. Lee `../PRIVACIDAD-Y-HONRA.md` y no publiques nada sin pasar
por la vista de visitante (en el CLI, `--publico`). **Nunca subas** un `.sqlite` ni un `.env` a git.

## 🪟 En Windows
1. 📁 Ten el repositorio con las **dos carpetas juntas**: `phone-directory/` y `defamatory-content-review/`.
Solo una no sirve: `composer install` falla.
2. 💻 Abre una terminal con `ssh` y `rsync` (por ejemplo WSL con Ubuntu). Si copias de otra forma: `<<COMPLETAR_METODO_DE_COPIA>>`.
3. 🧾 Pon los datos de tu VPS:
```bash
export VPS_HOST="<<COMPLETAR_VPS_HOST>>"
export VPS_USUARIO="<<COMPLETAR_VPS_USUARIO>>"
export VPS_RUTA="<<COMPLETAR_VPS_RUTA>>"
```
4. 👀 Simula (no se conecta ni toca nada): `./despliegue/desplegar-vps.sh`
5. 🚀 Aplica: `./despliegue/desplegar-vps.sh --aplicar`
(respalda lo que ya haya en el VPS y **nunca borra** nada de allá).

## 🖥️ En el VPS (Ubuntu 24.04), una sola vez
```bash
sudo apt install php8.3-cli php8.3-mbstring php8.3-sqlite3 unzip
```
- 🎼 Instala Composer con su instalador oficial (no pude verificar aquí su paquete de apt).
- 🗄️ ¿MySQL o PostgreSQL en vez de SQLite? Cambia `php8.3-sqlite3` por `php8.3-mysql` o `php8.3-pgsql`.
- 🔢 El `8.3` es la versión de PHP de Ubuntu 24.04 (`php -v` te la dice). En Ubuntu 26.04 se espera PHP 8.5, o sea `php8.5-…` (sin verificar: aún no se ha probado allí).
- 🔑 Claves: `cp .env.ejemplo .env`, complétalo y cárgalo con `set -a; . ./.env; set +a`.

## ✅ Probar que quedó bien
```bash
cd <<COMPLETAR_VPS_RUTA>>/phone-directory
php bin/phonedir stats --dsn=sqlite::memory:      # debe decir: Total: 0
php bin/phonedir import directorio.txt --catalog=es_1930_madrid --dsn=sqlite:madrid.sqlite
php bin/phonedir search --name=garcia --dsn=sqlite:madrid.sqlite
```

## ⚠️ Ojo
- 🐧 Ubuntu 26.04: **no está verificado**. Probado: Ubuntu 24.04 (la CI prueba PHP 8.1 a 8.5 ahí).
- 🪟 Si copias a mano desde Windows, no conviertas los saltos de línea a CRLF (`.gitattributes` lo evita en git).
- 📋 Lo que falta por hacer está en `02-PENDIENTES.md`; lo que cambió, en `01-CAMBIOS.md`.
