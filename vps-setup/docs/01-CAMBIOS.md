# Cambios de esta pasada de pulido

## ✅ Aplicado
- ✅ C2 · `tests/e2e/run.sh` · la lectura de los headers de la landing reintenta hasta 3 veces (con `-m 10`) y,
  si sigue vacía, imprime lo recibido. Antes una lectura vacía daba 7 fallos seguidos sin pistas.
- ✅ C3 · auditoría línea por línea de lo que faltaba: `02_A`, `02_C`, `02_D`, `02_E`, `02_F`, `02_G`, `04`, `05`,
  `06_C`, `06_D`, `07_A`, `07_B`, `07_D`, `07_E` y búsqueda de construcciones peligrosas (`eval`, `curl | sh`,
  `rm -rf`, `chmod 777`, `-k`, `StrictHostKeyChecking`) en `01`, `02_I`, `02_J`, `03`, `08`, `install-all` y
  `remote-run`. **Sin hallazgos que corregir.** Observaciones que se dejan como están:
  - `07_B`: si `nginx -t` falla solo quita el vhost por defecto; los headers quedan escritos. Es una decisión
    documentada en el propio script y en su test.
  - `06_C`: la zona se validaba después de registrarla (corregido más abajo, C6).
  - `remote-run.sh` usa `StrictHostKeyChecking=accept-new` (confía en la primera conexión): aceptado.
- ✅ D1 · `docs/00-LEEME.md` · guía corta de Windows al VPS.
- ✅ D2 · `docs/00-CONTEXTO_IA.md` · contexto para otra IA (sin ningún secreto).
- ✅ D3 · `despliegue/desplegar-vps.sh` (+ 6 pruebas) · sin argumentos solo simula; `--aplicar` respalda lo que
  haya en el VPS en `~/respaldos/` y sube `vps-setup/` y `landing-page/` con `tar` (sin `rsync`, sin `--delete`,
  sin `rm`). No ejecuta nada en el VPS.
- ✅ D4 · `docs/02-PENDIENTES.md` · lo que queda, con prioridad.
- ✅ CI · el shellcheck y `bash -n` de la CI incluyen `vps-setup/despliegue/*.sh`.

## ✅ Segunda pasada
- ✅ C6 · `06_C-setup-dns-server.sh` · `named-checkzone` corre justo después de escribir la zona y antes de
  registrarla en `named.conf.local`; si la zona es inválida se aborta sin tocar la configuración de BIND.
  2 pruebas nuevas (fallan con el código anterior).
- ✅ C2 · `CLAUDE.md` raíz · el comando de shellcheck de `vps-setup/` incluye `despliegue/` (PR aparte).

## ⏳ No aplicado (y por qué)
- C1 · rotar la contraseña filtrada: solo la persona puede hacerlo.
- C4 · probar en un VPS real: no existe todavía.
- C5 · Ubuntu 26.04: decisión de la persona (ver pendientes).
- `manifiesto.tsv`: se regenera aparte (archivo compartido).
