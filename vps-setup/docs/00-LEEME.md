# 🐢 Guía corta: de tu Windows al VPS

Para ti, sin tecnicismos. El detalle completo está en [DEPLOYMENT.md](DEPLOYMENT.md).

## 🧰 Una sola vez, en tu Windows

1. 🪟 Instala **WSL** (Ubuntu) o **Git Bash**: ahí corres los comandos de abajo.
2. 🔑 Crea tu llave SSH: `ssh-keygen -t ed25519` (nunca compartas el archivo privado).
3. 📂 Clona este repo y entra a `vps-setup/`.

## 🌐 Cuando tengas el VPS

1. 🖥️ Crea el VPS con **Ubuntu 24.04 LTS** y sube tu llave pública (no uses contraseña).
2. 📝 `cp config/vps.env.example vps.env` y rellena `VPS_HOST` (la IP), `VPS_USER` y `VPS_KEY`.
3. 🌍 En tu registrador, apunta `@` y `www` a la IP del VPS.
4. 🧪 Mira qué se subiría, sin tocar nada: `./despliegue/desplegar-vps.sh`
5. 📤 Súbelo de verdad (respalda antes y no borra): `./despliegue/desplegar-vps.sh --aplicar`
6. ✅ Comprueba que el servidor está listo: `./remote-run.sh 00-preflight.sh tudominio.com`
7. 🗺️ Mira el plan: `./remote-run.sh install-all.sh tudominio.com tu@email.com --dry-run`
8. 🚀 Instala: el mismo comando sin `--dry-run`.
9. 🔒 Cuando entres bien por llave desde otra terminal: `./remote-run.sh 07_C-harden-ssh.sh "$(cat ~/.ssh/id_ed25519.pub)"`
10. 🔔 Alertas: `./remote-run.sh 09_A-setup-monitoring.sh '<url-del-webhook>'`
11. 🩺 Verifica: `./remote-run.sh 08-healthcheck.sh tudominio.com`

## ⚠️ Cuidados

- 🙈 Nunca pegues contraseñas ni llaves privadas en el chat, en commits ni en `vps.env`.
- 🔁 Si algo falla, `install-all.sh ... --resume` sigue donde se quedó.
- 🗑️ Nada se borra: quitar un dominio lo **archiva** (`10_B-remove-domain.sh`).

## 🐛 Si algo sale mal

Mira «Troubleshooting» en el [README](../README.md) y pega aquí el error completo.
