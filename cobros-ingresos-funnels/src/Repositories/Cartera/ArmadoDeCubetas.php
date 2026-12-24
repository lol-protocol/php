<?php

declare(strict_types=1);

namespace App\Repositories\Cartera;

use DateTimeImmutable;

/** Completa las cubetas del flujo de caja: siempre todas y en orden, una sin boletas en cero (ver FlujoDeCajaRepository::cubetas()). */
final class ArmadoDeCubetas
{
    /**
     * @param array<int, array<string, mixed>> $porCubeta las filas de la consulta, por numero de cubeta (-1 vencido, 0.. meses, $meses despues)
     * @return list<array{clave: string, boletas: int, clientes: int, saldo_usd: float, con_historial_usd: float}>
     */
    public static function completas(array $porCubeta, int $meses): array
    {
        $primerMes = new DateTimeImmutable('first day of this month');
        $armar = static function (string $clave, int $cubeta) use ($porCubeta): array {
            $fila = $porCubeta[$cubeta] ?? null;

            return [
                'clave' => $clave,
                'boletas' => $fila === null ? 0 : (int) $fila['boletas'],
                'clientes' => $fila === null ? 0 : (int) $fila['clientes'],
                'saldo_usd' => $fila === null ? 0.0 : (float) $fila['saldo_usd'],
                'con_historial_usd' => $fila === null ? 0.0 : (float) $fila['con_historial_usd'],
            ];
        };

        $cubetas = [$armar(FlujoDeCajaRepository::VENCIDO, -1)];
        for ($i = 0; $i < $meses; $i++) {
            $cubetas[] = $armar($primerMes->modify("+{$i} months")->format('Y-m'), $i);
        }
        $cubetas[] = $armar(FlujoDeCajaRepository::DESPUES, $meses);

        return $cubetas;
    }
}
