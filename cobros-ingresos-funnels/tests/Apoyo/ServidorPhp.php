<?php

declare(strict_types=1);

namespace App\Tests\Apoyo;

use RuntimeException;

/** Un `php -S` en la propia maquina, en un puerto libre, que ya contesta cuando se lo recibe. Se apaga con detener(). */
final class ServidorPhp
{
    /** @param resource $proceso */
    private function __construct(
        private $proceso,
        /** La direccion, sin barra final: http://127.0.0.1:puerto */
        public readonly string $base,
        private readonly ?string $carpetaTemporal,
    ) {
    }

    /** Sirve una carpeta (la app de verdad, sobre public/); lo que imprime el servidor se agrega al archivo $log. */
    public static function sobreCarpeta(string $carpeta, string $log): self
    {
        return self::lanzar(['-t', $carpeta], $log);
    }

    /** Un servidor de mentira que contesta lo que diga $router, el codigo PHP de su router. */
    public static function conRouter(string $router): self
    {
        $carpeta = sys_get_temp_dir() . '/servidor-de-prueba-' . bin2hex(random_bytes(4));
        mkdir($carpeta);
        file_put_contents($carpeta . '/router.php', $router);

        return self::lanzar([$carpeta . '/router.php'], '/dev/null', $carpeta);
    }

    /** Un puerto en el que no escucha nadie: se le pide uno al sistema y se lo suelta enseguida. */
    public static function puertoLibre(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        if ($socket === false) {
            throw new RuntimeException('No se pudo reservar un puerto para el servidor de prueba.');
        }
        $puerto = (int) substr((string) strrchr((string) stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        return $puerto;
    }

    public function detener(): void
    {
        if (is_resource($this->proceso)) {
            proc_terminate($this->proceso);
            proc_close($this->proceso);
        }
        if ($this->carpetaTemporal !== null) {
            @unlink($this->carpetaTemporal . '/router.php');
            @rmdir($this->carpetaTemporal);
        }
    }

    /** @param list<string> $queSirve lo que va detras de `php -S direccion` */
    private static function lanzar(array $queSirve, string $log, ?string $carpetaTemporal = null): self
    {
        $puerto = self::puertoLibre();
        $proceso = proc_open(
            [PHP_BINARY, '-S', "127.0.0.1:{$puerto}", ...$queSirve],
            [0 => ['file', '/dev/null', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
            $tuberias
        );
        if ($proceso === false) {
            throw new RuntimeException('No se pudo lanzar php -S.');
        }
        $servidor = new self($proceso, "http://127.0.0.1:{$puerto}", $carpetaTemporal);

        for ($intento = 0; $intento < 100; $intento++) {
            $conexion = @fsockopen('127.0.0.1', $puerto);
            if ($conexion !== false) {
                fclose($conexion);
                return $servidor;
            }
            usleep(50_000);
        }
        $servidor->detener();
        throw new RuntimeException('El servidor de prueba no arranco: ' . file_get_contents($log));
    }
}
