<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores\Panel;

foreach (['Contexto', 'http', 'acceso', 'acciones', 'vista-estilos', 'vista-entrar', 'vista-boton', 'vista-funciones',
    'vista-escenas', 'vista-programados', 'vista-historial', 'vista-pagina'] as $modulo) {
    require_once __DIR__ . "/{$modulo}.php";
}

/** Atiende una petición del panel. Los usuarios se crean con bin/usuarios.php: sin usuarios, el panel no entra. */
function atender(): void
{
    cabeceras();
    $contexto = new Contexto();
    if (!$contexto->usuarios->hay()) {
        http_response_code(503);
        echo 'Panel sin usuarios. Crea uno con: php interruptores/bin/usuarios.php crear <nombre> editor';
        return;
    }
    iniciarSesion();
    sesionVigente($contexto);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        procesarPost($contexto, (string) ($_POST['accion'] ?? ''));
    }
    $aviso = (string) ($_SESSION['aviso'] ?? '');
    unset($_SESSION['aviso']);
    empty($_SESSION['usuario']) ? vistaEntrar($aviso) : vistaPagina($contexto, $aviso);
}

function procesarPost(Contexto $contexto, string $accion): never
{
    if ($accion === 'entrar') {
        accionEntrar($contexto);
    }
    if ($accion === 'salir') {
        accionSalir($contexto);
    }
    exigirPost(in_array($accion, ['cambiar', 'escena', 'deshacer', 'agendar', 'cancelar_programado'], true));
    match (true) {
        $accion === 'cambiar' => accionCambiar($contexto),
        in_array($accion, ['escena', 'deshacer', 'agendar', 'cancelar_programado'], true) => accionEscenas($contexto, $accion),
        default => volver('Acción desconocida.'),
    };
}
