<?php

declare(strict_types=1);

namespace SistemaNuevo\Estadisticas;

/**
 * Varios GET en paralelo con curl_multi, para que un servicio colgado cueste un solo timeout (~3 s) y no uno por pedido.
 * Lo usa ClienteEstadisticas.
 */
final class PedidoParalelo
{
    /**
     * @param array<string,string> $urlsPorTipo
     * @return array{0: array<string,?string>, 1: bool} Cuerpo por tipo (o null si falló) y si algún
     *         tipo tuvo respuesta HTTP real (aunque no haya sido 200) -- eso es lo que distingue
     *         "el servicio está caído/colgado del todo" de "este tipo puntual falló".
     */
    public static function pedir(array $urlsPorTipo): array
    {
        $mh = curl_multi_init();
        $handles = [];
        foreach ($urlsPorTipo as $type => $url) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 3,
                CURLOPT_CONNECTTIMEOUT => 2,
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$type] = $ch;
        }

        $activos = null;
        do {
            $estado = curl_multi_exec($mh, $activos);
        } while ($estado === CURLM_CALL_MULTI_PERFORM);
        while ($activos && $estado === CURLM_OK) {
            if (curl_multi_select($mh) === -1) {
                usleep(10_000);
            }
            do {
                $estado = curl_multi_exec($mh, $activos);
            } while ($estado === CURLM_CALL_MULTI_PERFORM);
        }

        $cuerpos = [];
        $huboRespuesta = false;
        foreach ($handles as $type => $ch) {
            $body = curl_multi_getcontent($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            if ($httpCode !== 0) {
                $huboRespuesta = true;
            }
            $cuerpos[$type] = $httpCode === 200 ? $body : null;
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);

        return [$cuerpos, $huboRespuesta];
    }
}
