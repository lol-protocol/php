<?php

declare(strict_types=1);

namespace LolProtocol\Interruptores\Panel;

/** Las cabeceras de seguridad: nada se indexa, nada se guarda en caché y la página no carga nada de fuera. */
function cabeceras(): void
{
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    header('Content-Type: text/html; charset=utf-8');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'");
}

function iniciarSesion(): void
{
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.use_strict_mode', '1');
    if (!empty($_SERVER['HTTPS'])) {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}

function escapar(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function volver(string $mensaje = ''): never
{
    if ($mensaje !== '') {
        $_SESSION['aviso'] = $mensaje;
    }
    header('Location: index.php');
    exit;
}

/** Cierra la sesión y deja un aviso para la página de entrada. */
function cerrarSesion(string $aviso): never
{
    $_SESSION = [];
    session_destroy();
    session_start();
    volver($aviso);
}

function tokenCsrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

/** Lo que el servidor exige a un POST ya dentro: sesión abierta y token CSRF; y, para cambiar algo, el rol de editor. */
function exigirPost(bool $cambia): void
{
    if (empty($_SESSION['usuario'])) {
        volver('Entra primero.');
    }
    if (!hash_equals(tokenCsrf(), (string) ($_POST['csrf'] ?? ''))) {
        volver('La sesión venció: vuelve a intentarlo.');
    }
    // El rol se comprueba aquí, en el servidor: un lector no cambia nada aunque falsifique el formulario.
    if ($cambia && ($_SESSION['rol'] ?? '') !== 'editor') {
        volver('Tu rol (lector) no permite cambiar nada.');
    }
}
