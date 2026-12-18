# 📌 Pendientes de `interruptores/`

## 🔴 Alta
1. **Instalar el cron** `php bin/programados.php ejecutar` (cada minuto) en el servidor. Sin él, los cambios programados no se ejecutan. Lo hace quien administra el servidor.
2. **Que la aplicación externa de genealogía y POS lea el estado.** Vive en otro repositorio y todavía no consulta los interruptores: apagar uno no cambia nada ahí. El contrato está en [`CONTRATO.md`](CONTRATO.md) y `bin/estado.php` entrega el estado efectivo en JSON.

## 🟡 Media
3. **Decidir dónde va `document-formats`.** Está fuera del interruptor y no se sabe si va en la plataforma A o en la B.
4. **Newsletter.** `gen.newsletter` y `pos.newsletter` están apagadas porque `newsletter-plugin/` es diseño (sin código del plugin). Cuando exista, encenderlas y definir sus opciones.
5. **PHP 8.5.** Ubuntu 26.04 probablemente lo trae; la CI de `interruptores/` prueba 8.1, 8.3 y 8.4. No se ha verificado.

## 🟢 Baja
6. **`mortalidad-historica/` como consumidor.** Solo tendrían método claro la esperanza de vida y las epidemias, y tocaría las tres versiones del código (Python, PHP y JS). Solo si se pide.
7. **`00-LEEME.md` y `despliegue/desplegar-vps.sh`.** Faltan; para el script hay que saber cómo se despliega el panel.
8. **Límites conocidos.** El bloqueo de archivo sirve con un solo servidor (con varios haría falta una base de datos); un proxy hace que sus usuarios compartan la IP del bloqueo (habría que leer la IP real del proxy de confianza); deshacer solo recuerda la última escena.
