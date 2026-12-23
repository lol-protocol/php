<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Un GET a otro servidor, con la verificacion del certificado de siempre y sin seguir redirecciones: lo que comparten bajar las
 * tasas de cambio (DescargaDeTasas) y comprobar que el panel pide credenciales (PedidoSinCredenciales). Aca no se decide que
 * significa cada estado ni que se puede mostrar de la URL: eso es de cada uno.
 */
final class PedidoHttp
{
    /**
     * 'error' es el aviso de PHP si no se pudo conectar (puede traer la URL entera, con sus claves) y null si hubo respuesta.
     *
     * @param list<string> $cabeceras las que se envian ("Accept: application/json")
     * @param int $maximoDeBytes cuanto leer del cuerpo; con 0 no se lee
     * @return array{estado: ?int, destino: ?string, cuerpo: string, error: ?string}
     */
    public static function get(string $url, int $segundosDeEspera, array $cabeceras, int $maximoDeBytes = 0): array
    {
        $contexto = stream_context_create(['http' => [
            'method' => 'GET',
            'timeout' => $segundosDeEspera,
            'ignore_errors' => true,
            'follow_location' => 0,
            'header' => implode("\r\n", $cabeceras) . "\r\n",
        ]]);

        error_clear_last();
        // fopen y no file_get_contents: las cabeceras salen de stream_get_meta_data(), porque
        // $http_response_header esta deprecada desde PHP 8.5 (y el piso del proyecto es 8.3).
        $flujo = @fopen($url, 'r', false, $contexto);
        if ($flujo === false) {
            return ['estado' => null, 'destino' => null, 'cuerpo' => '', 'error' => error_get_last()['message'] ?? 'sin detalle'];
        }

        $recibidas = stream_get_meta_data($flujo)['wrapper_data'] ?? [];
        $cuerpo = $maximoDeBytes > 0 ? (string) stream_get_contents($flujo, $maximoDeBytes, 0) : '';
        fclose($flujo);

        return [...self::estadoYDestino($recibidas), 'cuerpo' => $cuerpo, 'error' => null];
    }

    /**
     * El codigo de la ultima linea de estado ("HTTP/1.1 200 OK") y el Location que la acompaña.
     *
     * @param array<int, string> $cabeceras
     * @return array{estado: ?int, destino: ?string}
     */
    private static function estadoYDestino(array $cabeceras): array
    {
        $estado = null;
        $destino = null;
        foreach ($cabeceras as $linea) {
            if (preg_match('#^HTTP/\d(?:\.\d)? (\d{3})#', $linea, $m) === 1) {
                $estado = (int) $m[1];
                $destino = null;   // cada respuesta trae su linea de estado: vale el Location de la ultima
            } elseif (stripos($linea, 'Location:') === 0) {
                $destino = trim(substr($linea, 9));
            }
        }

        return ['estado' => $estado, 'destino' => $destino];
    }
}
