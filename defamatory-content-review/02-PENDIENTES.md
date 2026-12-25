# 📋 Pendientes de `defamatory-content-review/`

Lo que queda, por prioridad. Todo sale de lo que ya dicen el README, el CHANGELOG y las decisiones del repo.

## 🔴 Alta

1. 🏷️ **Crear la etiqueta `6.0.0`.** La versión está en el CHANGELOG y fusionada, pero la etiqueta no existe. Solo la puede crear la persona.
2. 🗣️ **Revisión de hablante nativo de los diccionarios.** Los 24 `moderate` y los 3 `basic` (`isl`, `swa`, `tgl`) se escribieron sin ella, y no pueden subir de nivel sin eso (ver `CONTRIBUTING.md`).
3. 🧾 **Patrones apagados** (`'enabled' => false`) en `config/chat-topics/nld.php` y `pol.php`: esperan revisión nativa para activarse.

## 🟡 Media

4. 🧩 **Fusión fonética:** no cubre inglés, árabe, hebreo, japonés, tailandés, cantonés ni vietnamita.
5. 🌐 **Sin `intl`:** japonés, cantonés y tailandés solo se reconocen por palabra suelta.

## 🟢 Baja

6. 🔡 **Evasiones no cubiertas:** distancia de edición («Cerrda»), árabe dialectal y variedades regionales del chino.
7. 🧮 **Flexión de idiomas sin reglas:** suajili (decidido: sin reglas) e islandés (adjetivos no añadidos; UniMorph no permite llegar al 50 %).
8. 🖥️ **Dominio propio para `public/moderar.php`:** `despliegue/desplegar-vps.sh` copia la librería al VPS, pero nginx y el dominio se configuran a mano. Falta también probarlo en un VPS real.

9. ⏱️ **Carga inicial en español:** crear el revisor y revisar la primera línea tarda unos 15 ms por petición. Unos 3,7 ms se van en compilar las frases con forma aunque el mensaje no se parezca a ninguna; falta probar si se pueden descartar antes.

## ✔️ Decidido, no es pendiente

- Los códigos de idioma son siempre ISO 639-3.
- Las traducciones de `config/messages/` no pasan por revisión nativa ni se anuncian como pendientes de ella.
- El cantonés es solo `yue`, sin lista de frecuencia.

## ✅ Ya resuelto

- PHPStan en `phone-directory/`: está en nivel 9, igual que esta carpeta, como dice el `CLAUDE.md` raíz.
