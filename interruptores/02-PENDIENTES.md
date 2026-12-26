# 📌 Pendientes de `interruptores/`

## 🔴 Alta
1. **Instalar el cron** `php bin/programados.php ejecutar` (cada minuto) en el servidor. Sin él, los cambios programados no se ejecutan. Lo hace quien administra el servidor.
2. **Que la aplicación externa de genealogía y POS lea el estado.** Vive en otro repositorio y todavía no consulta los interruptores: apagar uno no cambia nada ahí. El contrato está en [`CONTRATO.md`](CONTRATO.md) y `bin/estado.php` entrega el estado efectivo en JSON.

## 🟡 Media
3. **Decidir dónde va `document-formats`.** Está fuera del interruptor y no se sabe si va en la plataforma A o en la B.
4. **Newsletter.** `gen.newsletter` y `pos.newsletter` están apagadas porque `newsletter-plugin/` es diseño: de su plugin solo existen los cálculos puros. Cuando exista el plugin, encenderlas y definir sus opciones.

## 🟢 Baja
5. **`mortalidad-historica/` como consumidor.** Solo tendrían método claro la esperanza de vida y las epidemias, y tocaría las tres versiones del código (Python, PHP y JS). Solo si se pide.
6. **Acceso al panel en el VPS.** `despliegue/desplegar-vps.sh` copia la carpeta, pero falta decidir cómo se llega al panel (red interna, VPN u otra autenticación) y completar `despliegue/.env`.
7. **Límites conocidos.** El bloqueo de archivo sirve con un solo servidor (con varios haría falta una base de datos); un proxy hace que sus usuarios compartan la IP del bloqueo (habría que leer la IP real del proxy de confianza); deshacer solo recuerda la última escena.
