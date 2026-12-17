<?php

declare(strict_types=1);

/** Procesos y servidores PHP de verdad que las pruebas levantan: puertos libres, servidor colgado y detener. */

/**
 * Corre un comando, espera a que termine y devuelve lo que escribió (la salida y la de errores, juntas y en el orden en
 * que las escribió) y su código de salida. Con $entorno null corre con el del proceso actual.
 *
 * Los errores van a la misma tubería que la salida (['redirect', 1]) y no a una propia: con dos tuberías, leer una
 * hasta el final mientras el proceso se llena la otra (a los ~64 KB) lo deja esperando y a quien lee también.
 *
 * @param string[] $comando
 * @param array<string,string>|null $entorno
 * @return array{salida: string, codigo: int}
 */
function ejecutar_proceso(array $comando, ?string $directorio = null, ?array $entorno = null): array
{
    $proceso = proc_open($comando, [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, $directorio, $entorno);
    $salida = (string) stream_get_contents($pipes[1]);
    return ['salida' => $salida, 'codigo' => proc_close($proceso)];
}
/** El puerto de un socket abierto con "tcp://127.0.0.1:0": el sistema operativo elige uno libre. */
function puerto_de($socket): int
{
    return (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
}
/** Un puerto de 127.0.0.1 que nadie usa: se abre un socket, se anota el puerto y se cierra. */
function puerto_libre(): int
{
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $puerto = puerto_de($socket);
    fclose($socket);
    return $puerto;
}
/**
 * Un servidor que acepta conexiones y nunca responde: peor que uno caído, porque cada pedido espera su timeout entero.
 * Al terminar hay que cerrar el socket con fclose().
 *
 * @return array{0: resource, 1: int} El socket y su puerto.
 */
function servidor_colgado(): array
{
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    return [$socket, puerto_de($socket)];
}
/**
 * Levanta "php -S" en un puerto libre con $router y espera a que acepte conexiones (si no lo hace, falla). $entorno son las
 * variables que le llegan al router, además del PATH. Se termina con detener_servidor_php().
 *
 * @param array<string,string> $entorno
 * @return array{proceso: resource, puerto: int}
 */
function levantar_servidor_php(string $router, array $entorno = []): array
{
    $puerto = puerto_libre();
    $proceso = proc_open(
        [PHP_BINARY, '-S', "127.0.0.1:$puerto", $router],
        [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
        $pipes,
        null,
        $entorno + ['PATH' => (string) getenv('PATH')]
    );
    for ($intento = 0; $intento < 50; $intento++) {
        $conexion = @fsockopen('127.0.0.1', $puerto, $codigoError, $mensajeError, 0.2);
        if ($conexion) {
            fclose($conexion);
            return ['proceso' => $proceso, 'puerto' => $puerto];
        }
        usleep(100_000);
    }
    proc_terminate($proceso);
    proc_close($proceso);
    throw new RuntimeException("El servidor de prueba ($router) no levantó en el puerto $puerto");
}
/** @param array{proceso: resource, puerto: int} $servidor */
function detener_servidor_php(array $servidor): void
{
    proc_terminate($servidor['proceso']);
    proc_close($servidor['proceso']);
}
