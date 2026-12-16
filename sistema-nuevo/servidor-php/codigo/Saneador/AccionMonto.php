<?php

declare(strict_types=1);

namespace SistemaNuevo\Saneador;

/** El monto y la moneda de una acción cruda. */
final class AccionMonto
{
    /**
     * Sanea el monto (pagos/reembolsos) de un registro y lo escribe en $limpio.
     * Si la moneda cruda es inválida, se asume la del país del usuario en vez de
     * descartar el pago entero: el monto sí se registró.
     *
     * @param array<string,mixed> $limpio
     * @param array<string,mixed> $crudo
     * @param array{country: string} $usuario
     * @param array{monedas_validas: string[], moneda_por_pais: array<string,string>, tasa_por_moneda: array<string,float>} $contexto
     */
    public static function aplicar(array &$limpio, array $crudo, string $tipo, array $usuario, array $contexto): void
    {
        if (!in_array($tipo, Accion::TIPOS_CON_MONTO, true)) {
            return;
        }

        $monto = Primitivas::numero($crudo['amount'] ?? null);
        if ($monto === null || $monto <= 0) {
            return;
        }

        $moneda = Primitivas::moneda($crudo['currency'] ?? null, $contexto['monedas_validas'])
            ?? $contexto['moneda_por_pais'][$usuario['country']]
            ?? 'USD';
        $tasa = $contexto['tasa_por_moneda'][$moneda] ?? 1.0;

        $limpio['amount_local'] = round($monto, 2);
        $limpio['currency'] = $moneda;
        $limpio['amount_usd'] = round($monto / $tasa, 2);
    }
}
