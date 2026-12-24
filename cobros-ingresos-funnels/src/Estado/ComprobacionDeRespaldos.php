<?php

declare(strict_types=1);

namespace App\Estado;

use App\Respaldo\RespaldoDeLaBase;
use App\Respaldo\TamanoDeRespaldo;
use DateTimeImmutable;

/**
 * La fila «Respaldos» de EstadoDelSistema: que haya un respaldo reciente. Solo lee.
 *
 * @phpstan-import-type Fila from EstadoDelSistema
 */
final class ComprobacionDeRespaldos
{
    /**
     * Cuanto puede tener el ultimo respaldo antes de pedir atencion. El respaldo se hace una vez por dia
     * (cron): 36 horas deja pasar una corrida tardia, pero no un dia entero sin respaldar.
     */
    public const HORAS_MAXIMAS_SIN_RESPALDO = 36;

    /** @return Fila */
    public static function fila(RespaldoDeLaBase $respaldos, DateTimeImmutable $ahora): array
    {
        $ultimo = $respaldos->masReciente();
        if ($ultimo === null) {
            return ['tema' => 'Respaldos', 'ok' => false, 'detalle' => 'no hay ninguno en la carpeta de respaldos: corra php bin/respaldar.php'];
        }

        $descripcion = sprintf('%s, %s, %s', $ultimo['nombre'], EstadoDelSistema::hace($ultimo['momento'], $ahora), TamanoDeRespaldo::legible($ultimo['bytes']));
        if ($ultimo['momento'] < $ahora->modify('-' . self::HORAS_MAXIMAS_SIN_RESPALDO . ' hours')) {
            return [
                'tema' => 'Respaldos',
                'ok' => false,
                'detalle' => 'el último es de hace más de ' . self::HORAS_MAXIMAS_SIN_RESPALDO . ' horas (' . $descripcion . '): el cron del respaldo no está corriendo',
            ];
        }

        return ['tema' => 'Respaldos', 'ok' => true, 'detalle' => 'el último: ' . $descripcion];
    }
}
