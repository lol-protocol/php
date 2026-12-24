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
     * @return array{0: array<string,?string>, 1: bool, 2: list<string>} Cuerpo por tipo (o null si falló), si algún
     *         tipo tuvo respuesta HTTP real (aunque no haya sido 200) -- eso es lo que distingue
     *         "el servicio está caído/colgado del todo" de "este tipo puntual falló" -- y los tipos que
     *         agotaron el timeout.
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

        do {
            $estado = curl_multi_exec($mh, $activos);
            // -1: curl no tiene todavía nada que vigilar; sin la pausa, el bucle giraría a toda velocidad.
            if ($activos && curl_multi_select($mh) === -1) {
                usleep(10_000);
            }
        } while ($activos && $estado === CURLM_OK);

        // Cómo terminó cada pedido. El código HTTP no alcanza: una respuesta 200 cortada a la mitad también dice 200.
        $finales = [];
        while (($aviso = curl_multi_info_read($mh)) !== false) {
            $finales[spl_object_id($aviso['handle'])] = $aviso['result'];
        }

        $cuerpos = [];
        $huboRespuesta = false;
        $agotados = [];
        foreach ($handles as $type => $ch) {
            $final = $finales[spl_object_id($ch)] ?? null;
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $huboRespuesta = $huboRespuesta || $httpCode !== 0;
            $cuerpos[$type] = $final === CURLE_OK && $httpCode === 200 ? curl_multi_getcontent($ch) : null;
            if ($final === CURLE_OPERATION_TIMEDOUT) {
                $agotados[] = $type;
            }
            curl_multi_remove_handle($mh, $ch);
        }
        curl_multi_close($mh);

        return [$cuerpos, $huboRespuesta, $agotados];
    }
}
