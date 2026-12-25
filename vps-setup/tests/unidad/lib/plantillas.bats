#!/usr/bin/env bats
# Pruebas de lib/plantillas (antes en tests/plantillas.bats).
load ../../helpers

# render_template (lib/plantillas.sh) y las plantillas de plantillas/.
setup() {
    source "$VPS_DIR/lib.sh"
    TEMPLATES_DIR="$BATS_TEST_TMPDIR/plantillas"
    mkdir -p "$TEMPLATES_DIR"
}

@test "render_template cambia los marcadores y deja los \$ de Nginx intactos" {
    printf 'server_name @@DOMINIO@@;\ntry_files $uri $uri/ =404;\n' > "$TEMPLATES_DIR/t.conf"
    run render_template t.conf DOMINIO=ejemplo.com
    [ "$status" -eq 0 ]
    [ "$output" = $'server_name ejemplo.com;\ntry_files $uri $uri/ =404;' ]
}

@test "render_template conserva el archivo byte a byte (saltos de linea finales incluidos)" {
    printf 'a @@X@@\n\n' > "$TEMPLATES_DIR/t.conf"
    render_template t.conf X=1 > "$BATS_TEST_TMPDIR/out"
    printf 'a 1\n\n' > "$BATS_TEST_TMPDIR/esperado"
    cmp "$BATS_TEST_TMPDIR/out" "$BATS_TEST_TMPDIR/esperado"
}

@test "render_template: un valor con & o / o \\ se escribe literal" {
    printf 'v=@@V@@\n' > "$TEMPLATES_DIR/t.conf"
    run render_template t.conf 'V=a&b/c\d'
    [ "$output" = 'v=a&b/c\d' ]
}

@test "render_template falla, sin escribir nada, si queda un marcador sin valor" {
    printf 'a @@UNO@@ b @@DOS@@\n' > "$TEMPLATES_DIR/t.conf"
    run render_template t.conf UNO=1
    [ "$status" -eq 1 ]
    [[ "$output" == *"@@DOS@@"* ]]
    [[ "$output" != "a 1"* ]]
}

@test "render_template falla si la plantilla no existe" {
    run render_template no-existe.conf
    [ "$status" -eq 1 ]
    [[ "$output" == *"no existe la plantilla"* ]]
}

@test "toda plantilla real tiene solo marcadores en MAYUSCULAS y no usa \${} de bash" {
    for f in $(find "$VPS_DIR/plantillas" -type f); do
        ! grep -nE '\$\{|@@[a-z]' "$f" || { echo "revisa $f"; return 1; }
    done
}

# ---------------- render_to ----------------
@test "render_to escribe el destino byte a byte y -a agrega al final" {
    sudo() { "$@"; }   # sin elevar: el destino es una ruta de la prueba
    printf 'a @@X@@\n\n' > "$TEMPLATES_DIR/t.conf"
    render_to "$BATS_TEST_TMPDIR/dest" t.conf X=1
    render_to -a "$BATS_TEST_TMPDIR/dest" t.conf X=2
    printf 'a 1\n\na 2\n\n' > "$BATS_TEST_TMPDIR/esperado"
    cmp "$BATS_TEST_TMPDIR/dest" "$BATS_TEST_TMPDIR/esperado"
}

@test "render_to con un marcador sin valor falla y NO toca el destino (antes tee lo dejaba vacio)" {
    sudo() { "$@"; }   # sin elevar: el destino es una ruta de la prueba
    printf 'a @@X@@ @@Y@@\n' > "$TEMPLATES_DIR/t.conf"
    echo previo > "$BATS_TEST_TMPDIR/dest"
    run render_to "$BATS_TEST_TMPDIR/dest" t.conf X=1
    [ "$status" -eq 1 ]
    [ "$(cat "$BATS_TEST_TMPDIR/dest")" = previo ]
}

@test "render_to con una plantilla inexistente falla sin crear el destino" {
    sudo() { "$@"; }   # sin elevar: el destino es una ruta de la prueba
    run render_to "$BATS_TEST_TMPDIR/dest" no-existe.conf
    [ "$status" -eq 1 ]
    [ ! -e "$BATS_TEST_TMPDIR/dest" ]
}
