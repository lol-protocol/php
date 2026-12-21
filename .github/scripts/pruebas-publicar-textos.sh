#!/usr/bin/env bash
# Prueba publicar-textos.sh contra un remoto de juguete (git init --bare), con un repositorio de mentira
# como raíz: no toca el repositorio real. Comprueba que publica solo los textos (nunca HTML u otros
# archivos), que la rama queda sin historia común con master, que rechaza ramas y módulos raros y que no
# publica si no hay textos.
set -euo pipefail

real="$(cd "$(dirname "$0")" && pwd)/publicar-textos.sh"
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
fallos=0
ok() { echo "ok   - $1"; }
mal() { echo "FALLA - $1"; fallos=$((fallos + 1)); }

# Raíz de mentira: el script calcula la raíz como ../.. de donde está.
mkdir -p "$tmp/raiz/.github/scripts" "$tmp/raiz/privacy-laws/countries/cache/zz/texts" "$tmp/raiz/privacy-laws/countries/cache/zz/otros" "$tmp/raiz/copyright-laws"
cp "$real" "$tmp/raiz/.github/scripts/publicar-textos.sh"
git init -q --bare "$tmp/remoto.git"
printf -- '---\nsource: https://ejemplo\n---\ntexto de la ley\n' >"$tmp/raiz/privacy-laws/countries/cache/zz/texts/ley.md"
echo '{}' >"$tmp/raiz/privacy-laws/countries/cache/zz/texts/index.json"
echo '<html>nunca</html>' >"$tmp/raiz/privacy-laws/countries/cache/zz/texts/pagina.html"
echo 'otro archivo' >"$tmp/raiz/privacy-laws/countries/cache/zz/otros/dato.md"
s="$tmp/raiz/.github/scripts/publicar-textos.sh"
archivos() { git --git-dir="$tmp/remoto.git" ls-tree -r --name-only "$1" 2>/dev/null | sort | tr '\n' ' '; }

GITHUB_RUN_ID=123 bash "$s" privacy-laws "$tmp/remoto.git" datos/leyes-textos-privacy-laws >/dev/null 2>&1
[ "$(archivos datos/leyes-textos-privacy-laws)" = "LEEME.md countries/cache/zz/texts/index.json countries/cache/zz/texts/ley.md " ] \
  && ok "publica solo los textos y su índice (ni el HTML ni lo que no está en texts/)" || mal "archivos publicados: $(archivos datos/leyes-textos-privacy-laws)"
git --git-dir="$tmp/remoto.git" show datos/leyes-textos-privacy-laws:LEEME.md | grep "corrida 123" >/dev/null && ok "el LEEME dice de qué corrida es" || mal "LEEME sin la corrida"
[ "$(git --git-dir="$tmp/remoto.git" rev-list --count datos/leyes-textos-privacy-laws)" = 1 ] && ok "una sola confirmación, sin historia previa" || mal "historia inesperada"

# Segunda corrida con otro contenido: la rama se reescribe entera
rm "$tmp/raiz/privacy-laws/countries/cache/zz/texts/ley.md"; echo 'nuevo' >"$tmp/raiz/privacy-laws/countries/cache/zz/texts/otra.md"
bash "$s" privacy-laws "$tmp/remoto.git" datos/leyes-textos-privacy-laws >/dev/null 2>&1
[ "$(archivos datos/leyes-textos-privacy-laws)" = "LEEME.md countries/cache/zz/texts/index.json countries/cache/zz/texts/otra.md " ] \
  && ok "una corrida nueva reemplaza la anterior" || mal "no se reescribió: $(archivos datos/leyes-textos-privacy-laws)"

# Tercera corrida con otro país: conserva el anterior (zz) y suma el nuevo (yy)
mkdir -p "$tmp/raiz/privacy-laws/countries/cache/yy/texts"
echo 'otro país' >"$tmp/raiz/privacy-laws/countries/cache/yy/texts/ley.md"
mv "$tmp/raiz/privacy-laws/countries/cache/zz" "$tmp/zz-guardado"
bash "$s" privacy-laws "$tmp/remoto.git" datos/leyes-textos-privacy-laws >/dev/null 2>&1
[ "$(archivos datos/leyes-textos-privacy-laws)" = "LEEME.md countries/cache/yy/texts/ley.md countries/cache/zz/texts/index.json countries/cache/zz/texts/otra.md " ] \
  && ok "una corrida de otro país conserva las carpetas que no tocó" || mal "no conservó zz: $(archivos datos/leyes-textos-privacy-laws)"
# Cuarta: zz vuelve con otros archivos y se reemplaza entero (no se mezcla con el anterior)
mv "$tmp/zz-guardado" "$tmp/raiz/privacy-laws/countries/cache/zz"; rm "$tmp/raiz/privacy-laws/countries/cache/zz/texts/otra.md"; echo 'tercera' >"$tmp/raiz/privacy-laws/countries/cache/zz/texts/tercera.md"
bash "$s" privacy-laws "$tmp/remoto.git" datos/leyes-textos-privacy-laws >/dev/null 2>&1
[ "$(archivos datos/leyes-textos-privacy-laws)" = "LEEME.md countries/cache/yy/texts/ley.md countries/cache/zz/texts/index.json countries/cache/zz/texts/tercera.md " ] \
  && ok "una carpeta que vuelve en la corrida se reemplaza entera" || mal "zz no se reemplazó: $(archivos datos/leyes-textos-privacy-laws)"
git --git-dir="$tmp/remoto.git" show datos/leyes-textos-privacy-laws:LEEME.md | grep "Los archivos son 3" >/dev/null && ok "el LEEME cuenta también los conservados (3)" || mal "LEEME con la cuenta equivocada"

# Una rama de antes de separar source/built/cache (textos en countries/<código>/texts): sus carpetas pasan a countries/cache/
viejo=$(mktemp -d)
git -C "$viejo" init -q
mkdir -p "$viejo/countries/xx/texts" && echo 'viejo' >"$viejo/countries/xx/texts/a.md"
git -C "$viejo" add -A && git -C "$viejo" -c user.email=t@t -c user.name=t commit -q -m viejo
git -C "$viejo" push -q "$tmp/remoto.git" HEAD:refs/heads/datos/viejo
bash "$s" privacy-laws "$tmp/remoto.git" datos/viejo >/dev/null 2>&1
[ "$(archivos datos/viejo)" = "LEEME.md countries/cache/xx/texts/a.md countries/cache/yy/texts/ley.md countries/cache/zz/texts/index.json countries/cache/zz/texts/tercera.md " ] \
  && ok "las carpetas de la rama vieja pasan a countries/cache/" || mal "no migró: $(archivos datos/viejo)"
rm -rf "$viejo"

if bash "$s" privacy-laws "$tmp/remoto.git" master >/dev/null 2>&1; then mal "debía rechazar una rama que no es datos/…"; else ok "rechaza una rama que no es datos/…"; fi
mkdir -p "$tmp/raiz/otro-modulo/countries/cache/zz/texts" && echo "texto" >"$tmp/raiz/otro-modulo/countries/cache/zz/texts/x.md"  # con textos: solo la validación puede rechazarlo
if bash "$s" otro-modulo "$tmp/remoto.git" datos/x >/dev/null 2>&1; then mal "debía rechazar un módulo raro"; else ok "rechaza un módulo raro"; fi
if bash "$s" copyright-laws "$tmp/remoto.git" datos/leyes-textos-copyright-laws >/dev/null 2>&1; then mal "sin textos debía fallar"; else ok "sin textos no publica"; fi
[ -z "$(archivos datos/leyes-textos-copyright-laws)" ] && ok "…y no crea la rama" || mal "creó una rama vacía"

echo
if [ "$fallos" -gt 0 ]; then echo "$fallos fallo(s)"; exit 1; fi
echo "todo bien"
