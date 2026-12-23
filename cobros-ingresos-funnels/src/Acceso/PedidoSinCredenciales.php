<?php

declare(strict_types=1);

namespace App\Acceso;

/**
 * El pedido HTTP con el que ComprobadorDeAcceso toca una pantalla del panel: un GET que no manda ninguna credencial. Salio de
 * ComprobadorDeAcceso, que lo conserva como pedirPorHttp() delegando aca y que es quien decide que dice cada estado.
 */
final class PedidoSinCredenciales
{
    /**
     * Un GET sin credenciales, sin seguir redirecciones y con la verificacion del certificado
     * de siempre. Solo importa el estado: se lee un poco del cuerpo y nada mas.
     *
     * @return array{estado: ?int, destino: ?string, error: ?string}
     */
    public static function get(string $url): array
    {
        $contexto = stream_context_create(['http' => [
            'method' => 'GET',
            'timeout' => 15,
            'ignore_errors' => true,
            'follow_location' => 0,
            'header' => "User-Agent: cobros-ingresos-funnels/comprobar-acceso\r\n",
        ]]);

        error_clear_last();
        // fopen y no file_get_contents: las cabeceras salen de stream_get_meta_data(), porque
        // $http_response_header esta deprecada desde PHP 8.5 (y el piso del proyecto es 8.3).
        $flujo = @fopen($url, 'r', false, $contexto);
        if ($flujo === false) {
            return ['estado' => null, 'destino' => null, 'error' => 'no se pudo conectar: ' . (error_get_last()['message'] ?? 'sin detalle')];
        }

        $estado = null;
        $destino = null;
        $cabeceras = stream_get_meta_data($flujo)['wrapper_data'] ?? [];
        fclose($flujo);
        foreach ($cabeceras as $linea) {
            if (preg_match('#^HTTP/\d(?:\.\d)? (\d{3})#', $linea, $m) === 1) {
                $estado = (int) $m[1];
                $destino = null;   // cada redireccion trae su linea de estado: vale el Location de la ultima
            } elseif (stripos($linea, 'Location:') === 0) {
                $destino = trim(substr($linea, 9));
            }
        }

        return ['estado' => $estado, 'destino' => $destino, 'error' => null];
    }
}
