# 📋 Pendientes de `defamatory-content-review/`

Lo que queda, por prioridad. Todo sale de lo que ya dicen el README, el CHANGELOG y las decisiones del repo.

## 🔴 Alta

1. 🏷️ **Crear la etiqueta `6.0.0`.** La versión está en el CHANGELOG y fusionada, pero la etiqueta no existe. Solo la puede crear la persona.
2. 🗣️ **Revisión de hablante nativo de los diccionarios.** Los 24 `moderate` y los 3 `basic` (`isl`, `swa`, `tgl`) se escribieron sin ella, y no pueden subir de nivel sin eso (ver `CONTRIBUTING.md`).
3. 🧾 **Patrones apagados** (`'enabled' => false`) en `config/chat-topics/nld.php` y `pol.php`: esperan revisión nativa para activarse.

## 🟡 Media

4. 🔧 **PHPStan en `phone-directory/`:** sigue en nivel 6 y `defamatory-content-review/` ya está en 8, mientras que el `CLAUDE.md` raíz dice que comparten nivel y criterio. Hay que subir `phone-directory/` o corregir esa frase (archivo raíz: PR aparte); lo decide la persona.
5. 🧩 **Fusión fonética:** no cubre inglés, árabe, hebreo, japonés, tailandés, cantonés ni vietnamita.
6. 🌐 **Sin `intl`:** japonés, cantonés y tailandés solo se reconocen por palabra suelta.

## 🟢 Baja

7. 🔡 **Evasiones no cubiertas:** distancia de edición («Cerrda»), árabe dialectal y variedades regionales del chino.
8. 🧮 **Flexión de idiomas sin reglas:** suajili (decidido: sin reglas) e islandés (adjetivos no añadidos; UniMorph no permite llegar al 50 %).
9. 🖥️ **Publicación de `public/moderar.php`** en un dominio propio: no hay script en `vps-setup/` que lo haga.

## ✔️ Decidido, no es pendiente

- Los códigos de idioma son siempre ISO 639-3.
- Las traducciones de `config/messages/` no pasan por revisión nativa ni se anuncian como pendientes de ella.
- El cantonés es solo `yue`, sin lista de frecuencia.
