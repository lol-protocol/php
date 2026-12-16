<?php

declare(strict_types=1);

namespace SistemaNuevo\Saneador;

/**
 * Orquesta el saneamiento de un registro de acción completo, combinando las
 * primitivas y los sub-saneadores (accion-monto.php, accion-campos.php,
 * accion-ip.php) según el esquema canónico.
 */
final class Accion
{
    public const TIPOS_VALIDOS = [
        'login', 'search', 'view_product', 'add_to_cart', 'checkout_start', 'payment',
        'support_ticket', 'logout', 'password_reset', 'profile_update', 'review_submit',
        'api_call', 'file_upload', 'refund',
    ];

    public const TIPOS_CON_MONTO = ['payment', 'refund'];

    /**
     * Sanea un registro crudo de acción hacia el esquema canónico. Devuelve null si
     * el registro no es recuperable (le faltan campos esenciales o son inválidos).
     *
     * @param array<string,mixed> $crudo Registro tal como "llegó", con formatos inconsistentes
     * @param array{
     *   usuarios_por_id: array<string,array{country: string}>,
     *   monedas_validas: string[],
     *   moneda_por_pais: array<string,string>,
     *   tasa_por_moneda: array<string,float>,
     *   etiquetas: array<string,string>,
     *   rutas: array<string,string>,
     *   paises_validos: string[],
     *   offset_por_pais: array<string,float>
     * } $contexto
     * @return array<string,mixed>|null
     */
    public static function sanear(array $crudo, array $contexto): ?array
    {
        $userId = Primitivas::idUsuario($crudo['user_id'] ?? null);
        $tipo = Primitivas::tipoAccion($crudo['type'] ?? null);
        $timestamp = MarcaTemporal::normalizar($crudo['timestamp'] ?? null);
        $duracion = MarcaTemporal::duracionMs($crudo['duration_ms'] ?? null);

        if ($userId === null || $tipo === null || $timestamp === null || $duracion === null) {
            return null;
        }
        $usuario = $contexto['usuarios_por_id'][$userId] ?? null;
        if ($usuario === null) {
            return null;
        }

        $limpio = [
            'id' => is_string($crudo['id'] ?? null) ? $crudo['id'] : null,
            'user_id' => $userId,
            'type' => $tipo,
            'label' => $contexto['etiquetas'][$tipo] ?? $tipo,
            'timestamp' => $timestamp,
            'duration_ms' => $duracion,
            'path' => Primitivas::texto($crudo['path'] ?? null, 160) ?? ($contexto['rutas'][$tipo] ?? '/desconocido'),
            'amount_local' => null,
            'currency' => null,
            'amount_usd' => null,
            'comment' => null,
            'endpoint' => null,
            'http_status' => null,
            'file_size_kb' => null,
            'ip' => null,
            'ip_country' => null,
            'ip_local_time' => null,
            'ip_isp' => null,
        ];

        AccionMonto::aplicar($limpio, $crudo, $tipo, $usuario, $contexto);
        AccionCampos::aplicar($limpio, $crudo, $tipo);
        AccionIp::aplicar($limpio, $crudo, $timestamp, $contexto);

        return $limpio;
    }
}
