<?php

declare(strict_types=1);

namespace App\Acceso;

use App\Http\PedidoHttp;

/**
 * El pedido HTTP con el que ComprobadorDeAcceso toca una pantalla del panel: un GET que no manda ninguna credencial. Salio de
 * ComprobadorDeAcceso, que lo conserva como pedirPorHttp() delegando aca y que es quien decide que dice cada estado.
 */
final class PedidoSinCredenciales
{
    /**
     * Un GET sin credenciales, sin seguir redirecciones y con la verificacion del certificado
     * de siempre. Solo importa el estado: el cuerpo no se lee.
     *
     * @return array{estado: ?int, destino: ?string, error: ?string}
     */
    public static function get(string $url): array
    {
        $respuesta = PedidoHttp::get($url, 15, ['User-Agent: cobros-ingresos-funnels/comprobar-acceso']);

        return [
            'estado' => $respuesta['estado'],
            'destino' => $respuesta['destino'],
            'error' => $respuesta['error'] === null ? null : 'no se pudo conectar: ' . $respuesta['error'],
        ];
    }
}
