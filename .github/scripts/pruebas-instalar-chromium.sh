#!/usr/bin/env bash
# Pruebas de .github/actions/instalar-chromium/instalar.sh con un playwright, un sudo y un apt-get de mentira.
set -uo pipefail

script="$(cd "$(dirname "$0")/.." && pwd)/actions/instalar-chromium/instalar.sh"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT
fallos=0
ok() { echo "  ok: $1"; }
mal() { echo "  MAL: $1"; fallos=$((fallos + 1)); }

mkdir "$tmp/bin" "$tmp/carpeta"
# Se comporta según $PLAN: una palabra por intento (bien, falla o cuelga). Un candado de otro intento lo hace fallar.
cat > "$tmp/bin/playwright" <<'P'
#!/usr/bin/env bash
echo "$*" >> "$TMP/llamadas"
n=$(wc -l < "$TMP/llamadas")
[ -e "$TMP/candado" ] && { echo "Could not get lock"; exit 100; }
case "$(echo "$PLAN" | cut -d' ' -f"$n")" in
  bien) exit 0 ;;
  cuelga) touch "$TMP/candado"; sleep 30 ;;
  *) exit 1 ;;
esac
P
# pkill suelta el candado, como matar al apt-get de verdad.
cat > "$tmp/bin/sudo" <<'P'
#!/usr/bin/env bash
echo "$*" >> "$TMP/sudo"
if [ "$1" = pkill ]; then rm -f "$TMP/candado"; fi
P
chmod +x "$tmp/bin/playwright" "$tmp/bin/sudo"

correr() { # $1: plan
  rm -f "$tmp/llamadas" "$tmp/sudo" "$tmp/candado"
  (cd "$tmp/carpeta" && TMP="$tmp" PLAN="$1" LIMITE=1 PAUSA=0 PATH="$tmp/bin:$PATH" bash "$script" > "$tmp/salida" 2>&1)
}
llamadas() { wc -l < "$tmp/llamadas" | tr -d ' '; }

correr "bien" && [ "$(llamadas)" = 1 ] && [ ! -e "$tmp/sudo" ] && ok "a la primera no reintenta ni toca apt" || mal "primer intento"
grep -qx "install --with-deps chromium" "$tmp/llamadas" && ok "pide Chromium con sus bibliotecas" || mal "argumentos"
correr "falla bien" && [ "$(llamadas)" = 2 ] && ok "si falla, reintenta" || mal "reintento"
correr "cuelga bien" && [ "$(llamadas)" = 2 ] && ok "si se cuelga, suelta el candado y el siguiente intento funciona" || mal "apt colgado"
if correr "falla falla falla"; then mal "tres fallos tenían que terminar en error"; else
  [ "$(llamadas)" = 3 ] && grep -q "::error::" "$tmp/salida" && ok "a la tercera se rinde con un error" || mal "tres intentos"
fi

if [ "$fallos" -gt 0 ]; then echo "$fallos fallo(s)"; exit 1; fi
echo "todo bien"
