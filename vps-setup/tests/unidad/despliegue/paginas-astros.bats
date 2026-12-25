#!/usr/bin/env bats
# 05_B: astros-3d/, efemerides/ y web-animations/ en subcarpetas de la landing.
load ../../helpers

setup() {
    setup_stubs
    export WWW_DIR="$BATS_TEST_TMPDIR/www" SUDO_EXEC=1
    SITIO="$WWW_DIR/landing-page/ejemplo.com"
}

@test "05_B publica las dos paginas con todo lo que cargan, y no toca la landing" {
    mkdir -p "$SITIO"; echo hola > "$SITIO/index.html"
    run bash "$VPS_DIR/05_B-deploy-paginas-astros.sh" ejemplo.com
    [ "$status" -eq 0 ] || { echo "$output"; return 1; }
    [ "$(cat "$SITIO/index.html")" = hola ]
    for p in astros-3d efemerides; do
        # cada src y href relativo del index.html (scripts, estilos, enlaces) existe en lo publicado
        n=0
        while read -r ruta; do
            [ -f "$SITIO/$p/$ruta" ] || { echo "falta $p/$ruta"; return 1; }
            n=$((n + 1))
        done < <(grep -oE '(src|href)="[^"#:]+"' "$SITIO/$p/index.html" | cut -d'"' -f2)
        [ "$n" -gt 10 ]
        [ "$(stat -c %a "$SITIO/$p/index.html")" = 644 ]
        [ "$(stat -c %a "$SITIO/$p/js")" = 755 ]
    done
}

@test "05_B no publica pruebas, herramientas, PHP ni documentos; repetirlo da lo mismo" {
    mkdir -p "$SITIO"
    bash "$VPS_DIR/05_B-deploy-paginas-astros.sh" ejemplo.com > /dev/null
    antes=$(cd "$SITIO" && find . -type f | sort)
    bash "$VPS_DIR/05_B-deploy-paginas-astros.sh" ejemplo.com > /dev/null
    [ "$antes" = "$(cd "$SITIO" && find . -type f | sort)" ]
    ! echo "$antes" | grep -vE '^\./(astros-3d|efemerides)/(index\.html|css/.+\.css|js/.+\.js|datos/generado/[a-z-]+\.(js|md))$|^\./web-animations/(index\.html|README\.md|data/.+\.js|docs/guides/.+\.md|src/.+\.(html|css|js))$'
}

@test "05_B publica la galeria de animaciones con todo lo que cargan sus paginas" {
    mkdir -p "$SITIO"
    bash "$VPS_DIR/05_B-deploy-paginas-astros.sh" ejemplo.com > /dev/null
    [ -f "$SITIO/web-animations/index.html" ]
    n=0
    for pagina in "$SITIO"/web-animations/src/animations/*.html; do
        while read -r ruta; do
            [ -f "$(dirname "$pagina")/$ruta" ] || { echo "$(basename "$pagina"): falta $ruta"; return 1; }
            n=$((n + 1))
        done < <(grep -oE '(src|href)="[^"#:$]+"' "$pagina" | cut -d'"' -f2)
    done
    [ "$n" -gt 100 ]
}

@test "05_B sin el sitio creado, o sin las carpetas del repo, falla sin copiar nada" {
    run bash "$VPS_DIR/05_B-deploy-paginas-astros.sh" ejemplo.com
    [ "$status" -eq 1 ]; [[ "$output" == *"03-configure-nginx-site.sh ejemplo.com"* ]]
    mkdir -p "$SITIO" "$BATS_TEST_TMPDIR/solo/vps-setup"
    cp -r "$VPS_DIR/05_B-deploy-paginas-astros.sh" "$VPS_DIR/lib.sh" "$VPS_DIR/lib" "$BATS_TEST_TMPDIR/solo/vps-setup/"
    run bash "$BATS_TEST_TMPDIR/solo/vps-setup/05_B-deploy-paginas-astros.sh" ejemplo.com
    [ "$status" -eq 1 ]; [[ "$output" == *"remote-run.sh"* ]]
    [ -z "$(ls -A "$SITIO")" ]
}
