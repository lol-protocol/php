<?php

declare(strict_types=1);

namespace App\Estado;

use App\Nucleo\Config;
use App\Repositories\Catalogos\MonedaRepository;
use DateTimeImmutable;
use DateTimeZone;

/**
 * La fila «Tasas de cambio» de EstadoDelSistema: que las tasas sean reales y recientes. Solo lee.
 *
 * @phpstan-import-type Fila from EstadoDelSistema
 */
final class ComprobacionDeTasas
{
    /** @return Fila */
    public static function fila(DateTimeImmutable $ahora): array
    {
        $estado = MonedaRepository::estadoDeLasTasas();
        if ($estado['ultima'] === null) {
            return [
                'tema' => 'Tasas de cambio',
                'ok' => false,
                'detalle' => 'todas son de ejemplo, no reales: los totales en USD no valen. Corra php bin/actualizar_tasas.php',
            ];
        }

        $cotizada = $estado['ultima']->setTimezone(new DateTimeZone(Config::zonaHoraria()))->format('Y-m-d H:i');
        $problemas = [];
        if ($estado['ultima'] < $ahora->modify('-' . MonedaRepository::DIAS_DE_VIGENCIA . ' days')) {
            $problemas[] = sprintf(
                'la cotización más reciente es del %s (%s): la actualización diaria dejó de correr (php bin/actualizar_tasas.php)',
                $cotizada,
                EstadoDelSistema::hace($estado['ultima'], $ahora)
            );
        }
        if ($estado['pendientes'] !== []) {
            $problemas[] = 'monedas con movimientos y tasa de ejemplo o de hace más de ' . MonedaRepository::DIAS_DE_VIGENCIA
                . ' días: ' . implode(', ', $estado['pendientes']);
        }
        if ($problemas !== []) {
            return ['tema' => 'Tasas de cambio', 'ok' => false, 'detalle' => implode('; ', $problemas)];
        }

        return [
            'tema' => 'Tasas de cambio',
            'ok' => true,
            'detalle' => 'al día: cotización del ' . $cotizada . ($estado['fuente'] !== null ? ', ' . $estado['fuente'] : ''),
        ];
    }
}
