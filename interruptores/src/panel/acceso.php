<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores\Panel;

/**
 * Se revisa en cada petición: una sesión caducada o de un usuario borrado se cierra aquí,
 * y un cambio de rol se aplica en la siguiente acción, no al volver a entrar.
 */
function sesionVigente(Contexto $contexto): void
{
    if (empty($_SESSION['usuario'])) {
        return;
    }
    $usuario = (string) $_SESSION['usuario'];
    if (time() - (int) ($_SESSION['ultimo'] ?? 0) > $contexto->caducidad) {
        $contexto->registrarAcceso('caducada', $usuario);
        cerrarSesion('Sesión caducada por inactividad. Entra de nuevo.');
    }
    $vigente = $contexto->usuarios->buscar($usuario);
    if ($vigente === null) {
        $contexto->registrarAcceso('usuario_borrado', $usuario);
        cerrarSesion('Tu usuario ya no existe.');
    }
    $_SESSION['rol'] = $vigente['rol'];
    $_SESSION['ultimo'] = time();
}

function accionEntrar(Contexto $contexto): never
{
    $nombre = strtolower(trim((string) ($_POST['usuario'] ?? '')));
    // Un origen bloqueado recibe el mismo mensaje y la misma espera que una clave mala: un usuario que existe y uno
    // que no se ven igual. Que está bloqueado queda solo en el registro de accesos.
    $bloqueado = $contexto->usuarios->bloqueado($nombre, $contexto->origen);
    $ok = $contexto->usuarios->verificar($nombre, (string) ($_POST['clave'] ?? ''), $contexto->origen);
    if ($ok !== null) {
        session_regenerate_id(true);
        $_SESSION = ['usuario' => $ok['nombre'], 'rol' => $ok['rol'], 'csrf' => bin2hex(random_bytes(16)), 'ultimo' => time()];
        $contexto->registrarAcceso('entrar', $ok['nombre']);
        volver();
    }
    $contexto->registrarAcceso($bloqueado ? 'bloqueado' : 'entrar_fallido', $nombre);
    usleep(400000); // frena la fuerza bruta además del bloqueo
    volver('Usuario o clave incorrectos.');
}

function accionSalir(Contexto $contexto): never
{
    // Con token: una página ajena no puede cerrarle la sesión a nadie.
    if (!empty($_SESSION['usuario']) && hash_equals(tokenCsrf(), (string) ($_POST['csrf'] ?? ''))) {
        $contexto->registrarAcceso('salir', (string) $_SESSION['usuario']);
        $_SESSION = [];
        session_destroy();
    }
    header('Location: index.php');
    exit;
}
