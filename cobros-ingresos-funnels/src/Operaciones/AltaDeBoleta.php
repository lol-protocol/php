<?php

declare(strict_types=1);

namespace App\Operaciones;

use App\Repositories\Clientes\ClienteRepository;
use App\Nucleo\Database;
use App\Dominio\ReglasDeBoleta;
use App\Dominio\ReglasDeCliente;
use App\Http\EnvioUnico;
use App\Repositories\Auditoria\AuditoriaRepository;
use App\Repositories\Boletas\BoletaRepository;

/**
 * Dar de alta una boleta (BoletasController::nueva): validar el formulario contra el cliente elegido y crear la boleta
 * con su auditoria, una sola vez por formulario (EnvioUnico).
 */
final class AltaDeBoleta
{
    /**
     * @param array<string, mixed>|null $cliente el cliente elegido (de ClienteRepository::porId), o null si no existe
     * @return array{redireccion: string}|array{error: string} A donde ir si quedo creada, o el mensaje para el formulario
     */
    public static function crear(?string $token, ?array $cliente, int $clienteId, string $concepto, float $monto, string $fechaEmision, string $fechaVencimiento): array
    {
        if ($token === null) {
            return ['error' => EnvioUnico::MENSAJE_SIN_TOKEN];
        }

        // Todo bajo el candado del cliente: el que leyo el controlador pudo anonimizarse mientras tanto.
        return Database::transaccion(static function () use ($token, $cliente, $clienteId, $concepto, $monto, $fechaEmision, $fechaVencimiento): array {
            $cliente = $cliente === null ? null : (new ClienteRepository())->porIdConCandado($clienteId);
            if ($cliente === null) {
                return ['error' => 'Elegí un cliente válido.'];
            }
            if ($cliente['anonimizado_en'] !== null) {
                return ['error' => ReglasDeCliente::MENSAJE_ANONIMIZADO];
            }
            $errorDeCampos = ReglasDeBoleta::errorDeLosCampos($concepto, $monto, $fechaEmision, $fechaVencimiento, $cliente['moneda_codigo']);
            if ($errorDeCampos !== null) {
                return ['error' => $errorDeCampos];
            }

            return ['redireccion' => EnvioUnico::ejecutar($token, static function () use ($clienteId, $concepto, $monto, $cliente, $fechaEmision, $fechaVencimiento): string {
                $id = (new BoletaRepository())->crear([
                    'cliente_id' => $clienteId,
                    'concepto' => $concepto,
                    'monto' => $monto,
                    'moneda_codigo' => $cliente['moneda_codigo'],
                    'fecha_emision' => $fechaEmision,
                    'fecha_vencimiento' => $fechaVencimiento,
                ]);
                AuditoriaRepository::auditar('crear', 'boleta', $id, sprintf(
                    'Boleta #%d para %s: "%s" %s',
                    $id,
                    $cliente['nombre'],
                    $concepto,
                    dinero_en_moneda($monto, $cliente['moneda_codigo'])
                ));

                return '?page=cobros&creada=' . $id;
            })];
        });
    }
}
