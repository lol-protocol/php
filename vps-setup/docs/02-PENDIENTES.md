# Pendientes de vps-setup

Ordenados por prioridad. 🧑 = solo la persona puede hacerlo; 🤖 = puede hacerlo Claude.

## 🔴 Alta
1. 🧑 **Rotar la contraseña** que quedó en el historial de GitHub (`refs/pull/3/head`). Usar llave SSH.
2. 🧑 **Crear el VPS** (Ubuntu 24.04 LTS, anotar RAM y disco) y subir tu llave pública.

## 🟠 Media
3. 🧑 Elegir los **dominios reales** y apuntar `@` y `www` a la IP del VPS.
4. 🧑 Dar la **URL del webhook** de alertas: `./remote-run.sh 09_A-setup-monitoring.sh '<url>'`.
5. 🧑🤖 **Primera instalación real**: `00-preflight.sh`, `install-all.sh --dry-run` y después instalar. Sin esto
   quedan sin probar en un VPS real: el `git clone` por SSH de `10_C`, el `server.xml` de Tomcat por defecto
   y el repositorio de Webmin.
6. 🤖 Si el e2e vuelve a fallar de forma intermitente (pasó una vez en el PR #1007): ahora imprime los headers
   recibidos; con esa salida, buscar la causa.
7. 🧑 Decidir si se soporta **Ubuntu 26.04** (trae PHP 8.5: no existen los paquetes `php8.3-*`). Hoy los
   scripts se niegan a correr ahí, a propósito.

## 🟡 Baja
8. 🤖 Regenerar `manifiesto.tsv` (PR aparte, archivo compartido): tiene filas con las rutas anteriores de
   los docs, de `vps.env.example` y de `lib.sh`.
9. 🤖 `06_C`: validar la zona (`named-checkzone`) antes de registrarla en `named.conf.local`.
10. 🧑 Webmin: el script de repositorio no se fija a una versión (riesgo aceptado y documentado).
11. 🤖 Si hace falta, un `README.md` en `despliegue/` (hoy se explica en `00-LEEME.md`).

## ✅ Hecho
Aislamiento por app, workers por RAM, healthcheck, purga de apps, Whisper, preflight, `10_C`, auditoría de
seguridad (completa: ver `01-CAMBIOS.md`), y el orden de la carpeta (`lib/`, `plantillas/`, `tests/unidad/`,
`docs/`, `config/`).
