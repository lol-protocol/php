<?php

declare(strict_types=1);

namespace App\Operaciones;

use App\Repositories\Clientes\ClienteRepository;
use App\Dominio\ReglasDeCliente;
use App\Dominio\ReglasDePago;
use App\Http\EnvioUnico;
use App\Nucleo\Database;
use App\Repositories\Auditoria\AuditoriaRepository;
use App\Repositories\Boletas\BoletaRepository;
use App\Repositories\Pagos\PagoRepository;

/**
 * Registrar un pago (PagosController::nuevo): la validacion de saldo/anulada y el INSERT van bajo el candado de la
 * boleta. Validar con una lectura previa dejaba sobrecobrar con dos pagos simultaneos, o colar un pago en una boleta
 * que se estaba anulando (quedaba fuera de su nota de credito).
 */
final class RegistroDePago
{
    /**
     * @param array<string, mixed>|null $clienteElegido
     * @return array{redireccion: string}|array{error: string} A donde ir si quedo registrado, o el mensaje para el formulario
     */
    public static function registrar(string $token, ?array $clienteElegido, int $clienteId, int $boletaId, float $monto, string $fechaPago, string $metodo): array
    {
        return Database::transaccion(static function () use ($token, $clienteElegido, $clienteId, $boletaId, $monto, $fechaPago, $metodo): array {
            $boletaRepo = new BoletaRepository();
            $boleta = null;
            if ($boletaId > 0) {
                $boletaRepo->bloquear($boletaId);
                $boleta = $boletaRepo->porId($boletaId);
            }

            // Con el candado tomado, un envio simultaneo del mismo
            // formulario ya termino. Si registro el pago, este va a donde
            // fue aquel: si no, veria el saldo ya consumido y mostraria
            // "el monto supera el saldo" por un pago que si quedo hecho.
            $previa = EnvioUnico::redireccionPrevia($token);
            if ($previa !== null) {
                return ['redireccion' => $previa];
            }

            // Se relee con candado: mientras tanto pudo anonimizarse (ver porIdConCandado()).
            if ($clienteElegido !== null) {
                $clienteElegido = (new ClienteRepository())->porIdConCandado($clienteId);
            }

            // El saldo se valida en la moneda de la boleta: el pago tiene que
            // quedar en esa misma moneda, no en la que hoy tenga el pais
            // del cliente (si cambiara, se restarian monedas distintas).
            $moneda = $boleta !== null ? $boleta['moneda_codigo'] : ($clienteElegido['moneda_codigo'] ?? null);

            if ($clienteElegido === null) {
                return ['error' => 'Elegí un cliente válido.'];
            } elseif ($clienteElegido['anonimizado_en'] !== null) {
                return ['error' => ReglasDeCliente::MENSAJE_ANONIMIZADO];
            } elseif (($errorDeCampos = ReglasDePago::errorDeLosCampos($fechaPago, $metodo, $monto, $moneda)) !== null) {
                return ['error' => $errorDeCampos];
            } elseif ($boletaId !== 0 && !ReglasDePago::boletaEsValidaParaCliente($boleta, $clienteId)) {
                // 0 es un anticipo; un id negativo no es ninguna boleta y terminaba en un 500 de la base.
                return ['error' => 'La boleta elegida no es válida para este cliente.'];
            } elseif ($boleta !== null && ($errorContraLaBoleta = ReglasDePago::errorContraLaBoleta($fechaPago, $monto, $boleta)) !== null) {
                return ['error' => $errorContraLaBoleta];
            }

            return ['redireccion' => EnvioUnico::ejecutar($token, static function () use ($boletaId, $clienteId, $monto, $moneda, $clienteElegido, $fechaPago, $metodo): string {
                $id = (new PagoRepository())->crear([
                    'boleta_id' => $boletaId ?: null,
                    'cliente_id' => $clienteId,
                    'monto' => $monto,
                    'moneda_codigo' => $moneda,
                    'fecha_pago' => $fechaPago,
                    'metodo' => $metodo,
                ]);
                AuditoriaRepository::auditar('crear', 'pago', $id, sprintf(
                    'Pago #%d de %s: %s%s',
                    $id,
                    $clienteElegido['nombre'],
                    dinero_en_moneda($monto, $moneda),
                    $boletaId ? " (boleta #{$boletaId})" : ' (anticipo)'
                ));

                return '?page=pagos&creado=' . $id;
            })];
        });
    }
}
