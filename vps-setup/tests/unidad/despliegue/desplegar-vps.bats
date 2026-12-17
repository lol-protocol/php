#!/usr/bin/env bats
# despliegue/desplegar-vps.sh: sube vps-setup al VPS, respaldando antes y sin borrar nada.
load ../../helpers

setup() {
	setup_stubs
	export VPS_ENV="$BATS_TEST_TMPDIR/vps.env"
	printf 'VPS_HOST=203.0.113.5\nVPS_USER=deploy\nVPS_PORT=2222\n' > "$VPS_ENV"
	export SSH_LOG="$BATS_TEST_TMPDIR/ssh.log" SSH_STDIN="$BATS_TEST_TMPDIR/ssh.stdin"
	: > "$SSH_LOG"; : > "$SSH_STDIN"
	# ssh falso: registra los argumentos y, solo en la subida, guarda el listado del tar que le llega por stdin
	make_stub ssh 'echo "$*" >> "$SSH_LOG"; case "$*" in *"tar -xzf -"*) tar -tz >> "$SSH_STDIN" ;; esac'
	DESP="$VPS_DIR/despliegue/desplegar-vps.sh"
}

@test "sin argumentos solo simula: no llama a ssh" {
	run bash "$DESP"
	[ "$status" -eq 0 ]
	[[ "$output" == *"[simulacro]"* ]]
	[ ! -s "$SSH_LOG" ]
}

@test "--aplicar respalda primero y despues sube, por el puerto y usuario configurados" {
	run bash "$DESP" --aplicar
	[ "$status" -eq 0 ]
	[ "$(wc -l < "$SSH_LOG")" -eq 2 ]
	[[ "$(sed -n 1p "$SSH_LOG")" == *"-p 2222"*"deploy@203.0.113.5"*"respaldos"* ]]
	[[ "$(sed -n 2p "$SSH_LOG")" == *"tar -xzf -"* ]]
}

@test "lo que sube no incluye vps.env ni tests" {
	run bash "$DESP" --aplicar
	[ "$status" -eq 0 ]
	grep -q '^vps-setup/lib.sh$' "$SSH_STDIN"
	! grep -qE '^vps-setup/(vps\.env|tests/)' "$SSH_STDIN"
}

@test "nunca borra: sin rsync, sin --delete y sin rm -rf en el script" {
	# solo el codigo: los comentarios del encabezado dicen justamente que no se usan
	! grep -vE '^[[:space:]]*#' "$DESP" | grep -nE 'rsync|--delete|rm -rf'
}

@test "rechaza un host que se leeria como opcion de ssh, y falla claro sin VPS_HOST" {
	printf 'VPS_HOST=-oProxyCommand=x\n' > "$VPS_ENV"
	run bash "$DESP" --aplicar
	[ "$status" -ne 0 ]
	[ ! -s "$SSH_LOG" ]
	: > "$VPS_ENV"
	run bash "$DESP"
	[ "$status" -eq 1 ]
	[[ "$output" == *"falta VPS_HOST"* ]]
}

@test "un argumento desconocido muestra el uso y sale con 2" {
	run bash "$DESP" --borrar-todo
	[ "$status" -eq 2 ]
	[ ! -s "$SSH_LOG" ]
}
