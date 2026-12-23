<?php

declare(strict_types=1);

// La conexión a MySQL / MariaDB que comparten el importador y la comprobación de la base:
// DB_HOST (localhost), DB_PORT (3306), DB_USER (root) y DB_PASSWORD (vacía).

/** @return array{host: string, port: string} */
function databaseServer(): array
{
    return ['host' => getenv('DB_HOST') ?: 'localhost', 'port' => getenv('DB_PORT') ?: '3306'];
}

/** Sin `$database` se conecta al servidor sin elegir base (para poder crearla). */
function connectDatabase(?string $database = null): PDO
{
    ['host' => $host, 'port' => $port] = databaseServer();
    return new PDO(
        "mysql:host=$host;port=$port;" . ($database === null ? '' : "dbname=$database;") . 'charset=utf8mb4',
        getenv('DB_USER') ?: 'root',
        getenv('DB_PASSWORD') ?: '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
}
