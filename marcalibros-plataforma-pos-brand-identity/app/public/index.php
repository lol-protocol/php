<?php

/**
 * Punto de entrada. Con el servidor de PHP:
 *     php -S localhost:8080 -t public public/index.php
 * Con nginx o Apache, dirige todas las peticiones que no sean archivos de public/ a este archivo.
 */

require dirname(__DIR__) . '/bootstrap.php';

use MarcalibrosApp\Application;
use MarcalibrosApp\Config;
use MarcalibrosApp\FuncionesApagables;
use MarcalibrosApp\Request;
use MarcalibrosApp\Response;

// El servidor integrado de PHP entrega solo los archivos estáticos que existen.
if (PHP_SAPI === 'cli-server') {
    $requested = parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_string($requested) && str_starts_with($requested, '/assets/') && is_file(__DIR__ . $requested)) {
        return false;
    }
}

// Si no se puede armar la aplicación (un ajuste inválido, sin catálogo, los interruptores ilegibles), no se atiende
// nada: un aviso para la persona y el motivo en el registro, nunca el error de PHP en la página.
try {
    $env = getenv() ?: [];
    $config = Config::fromEnvironment(dirname(__DIR__), $env);
    $request = Request::fromGlobals($config, $_SERVER, $_GET, $_POST, $_FILES);
    // Interruptores (opcional): con MARCALIBROS_INTERRUPTORES se pueden apagar la aplicación y categorías del catálogo.
    $application = Application::create($config, dirname(__DIR__), FuncionesApagables::fromEnvironment($env));
} catch (\Throwable $e) {
    error_log('marcalibros: no se pudo iniciar: ' . $e->getMessage());
    Response::text('No disponible por ahora.', 503)->send(($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD');
    return;
}

$application->handle($request)->send($request->method === 'HEAD');
