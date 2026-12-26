<?php

declare(strict_types=1);

namespace SistemaNuevo\Estadisticas;

/**
 * Cliente HTTP hacia el microservicio de estadísticas en Java (servicio-estadisticas-java).
 *
 * @phpstan-type StatsDeTipo array{type:string,count:int,avg_duration_ms:float,median_duration_ms:?float,p90_duration_ms:?float,avg_amount_usd:?float,median_amount_usd:?float,p90_amount_usd:?float,currency:string}
 */
final class ClienteEstadisticas
{
    private const ESPERA_ENTRE_INTENTOS_MS = 150;

    /** Sin respuesta HTTP en el último pedido (caído o colgado): corta los pedidos siguientes de esta instancia. */
    private bool $sinRespuesta = false;

    private readonly string $baseUrl;

    /**
     * $baseUrl explícito (usado por las pruebas para apuntar a servidores falsos/colgados)
     * gana siempre; si no se pasa, sale de BACKOFFICE_JAVA_URL o, en su defecto, del
     * default de desarrollo local -- mismo patrón que ConexionBd.php. No puede ir como
     * valor default del parámetro: PHP no permite llamadas a función (getenv) ahí.
     */
    public function __construct(?string $baseUrl = null)
    {
        $this->baseUrl = $baseUrl ?? (getenv('BACKOFFICE_JAVA_URL') ?: 'http://localhost:8081');
    }

    /**
     * Cohorte (promedio, mediana y p90 de duración y monto) de cada tipo de acción para un universo, pedidas
     * todas en paralelo (curl_multi) en vez de una por una. /api/timeline llama esto una sola vez con los tipos
     * distintos de la página -- así, con el servicio colgado, el límite es un timeout total para toda la página
     * (~3s) en vez de uno por cada tipo distinto (ver README, "Notas / alcance").
     *
     * @param string[] $types
     * @param Universo $universo contra quién se compara (países, edad, género y el usuario que queda afuera)
     * @return array<string, StatsDeTipo|null>
     *         Una entrada por tipo; null si el servicio no respondió para ese tipo (p. ej. no está corriendo).
     */
    public function statsVarios(array $types, Universo $universo): array
    {
        if ($types === []) {
            return [];
        }
        if ($this->sinRespuesta) {
            return array_fill_keys($types, null);
        }

        $urls = [];
        foreach ($types as $type) {
            $urls[$type] = $this->baseUrl . '/stats?' . http_build_query(['type' => $type] + $universo->aQuery());
        }

        [$cuerpos, $huboRespuesta, $agotados] = PedidoParalelo::pedir($urls);

        $fallidos = array_diff(array_keys($cuerpos, null, true), $agotados);
        if ($fallidos !== [] && $huboRespuesta) {
            // Al menos un tipo respondió (el servicio no está caído del todo): vale la
            // pena reintentar una vez los que fallaron. Pensado para el caso real de
            // que el servicio Java esté a mitad de recargar el CSV en caliente
            // (CargadorAcciones.iniciarWatcher, cada 5s) y momentáneamente no acepte
            // alguna conexión -- no para esperar a un servicio caído de verdad. Un
            // solo reintento para todo el lote, no uno por tipo. Los que agotaron el
            // timeout no se reintentan: harían esperar otro timeout entero.
            usleep(self::ESPERA_ENTRE_INTENTOS_MS * 1000);
            [$reintento] = PedidoParalelo::pedir(array_intersect_key($urls, array_flip($fallidos)));
            foreach ($reintento as $type => $body) {
                if ($body !== null) {
                    $cuerpos[$type] = $body;
                }
            }
        }

        $this->sinRespuesta = !$huboRespuesta;

        return array_map(static function (?string $body) {
            if ($body === null) {
                return null;
            }
            /** @var StatsDeTipo|null $decoded el contrato del servicio de estadísticas (servicio-estadisticas-java) */
            $decoded = json_decode($body, true);
            return is_array($decoded) ? $decoded : null;
        }, $cuerpos);
    }
}
