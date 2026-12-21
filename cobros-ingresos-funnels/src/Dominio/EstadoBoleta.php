<?php

declare(strict_types=1);

namespace App\Dominio;

final class EstadoBoleta
{
    /**
     * Calcula el saldo y el estado de una boleta a partir de lo pagado y su
     * vencimiento. No se guarda en la base para que nunca quede desincronizado.
     * Una boleta anulada siempre queda en estado 'anulada', sin importar el saldo.
     *
     * La misma regla esta escrita en SQL en BoletaRepository::ESTADO_SQL, que es
     * lo que usa el filtro de estado de Cobros para paginar en la base:
     * EstadoBoletaSqlTest compara las dos, asi que un cambio aca va con el otro.
     *
     * @return array{saldo: float, estado: string}
     */
    public static function calcular(float $monto, float $pagado, string $fechaVencimiento, ?string $hoy = null, bool $anulada = false): array
    {
        $hoy ??= date('Y-m-d');
        $saldo = round($monto - $pagado, 3);

        $estado = match (true) {
            $anulada => 'anulada',
            Dinero::cuentaComoCero($saldo) => 'pagada',
            $fechaVencimiento < $hoy => 'vencida',
            $pagado > 0 => 'parcial',
            default => 'pendiente',
        };

        return ['saldo' => $saldo, 'estado' => $estado];
    }

    /**
     * Agrega saldo y estado calculados a cada fila de boletas (con sus columnas monto, pagado, fecha_vencimiento y anulada), que es
     * lo que traen las consultas de boletas_con_saldo.
     *
     * @param array<int, array<string, mixed>> $filas
     * @return array<int, array<string, mixed>>
     */
    public static function enFilas(array $filas): array
    {
        foreach ($filas as &$fila) {
            $calculo = self::calcular((float) $fila['monto'], (float) $fila['pagado'], $fila['fecha_vencimiento'], null, (bool) $fila['anulada']);
            $fila['saldo'] = $calculo['saldo'];
            $fila['estado'] = $calculo['estado'];
        }

        return $filas;
    }
}
