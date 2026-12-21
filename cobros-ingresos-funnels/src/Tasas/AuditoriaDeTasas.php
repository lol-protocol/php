<?php

declare(strict_types=1);

namespace App\Tasas;

use DateTimeImmutable;
use DateTimeZone;

/** El texto de la entrada de auditoria de una actualizacion de tasas (ver ActualizadorDeTasas), sin datos personales. */
final class AuditoriaDeTasas
{
    /**
     * @param array{actualizadas: array<string, mixed>, sinDato: list<string>, rechazadas: array<string, string>, sospechosas: array<string, mixed>, reexpresadas: array<string, array{boletas: int, pagos: int, notas_credito: int}>} $informe
     */
    public static function texto(string $fuente, DateTimeImmutable $cuando, array $informe): string
    {
        $filas = ['boletas' => 0, 'pagos' => 0, 'notas_credito' => 0];
        foreach ($informe['reexpresadas'] as $cuenta) {
            foreach ($cuenta as $tabla => $cantidad) {
                $filas[$tabla] += $cantidad;
            }
        }

        return sprintf(
            'Tasas de cambio actualizadas desde %s (cotización del %s UTC): %d monedas%s%s',
            $fuente,
            $cuando->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i'),
            count($informe['actualizadas']),
            $informe['sinDato'] === [] && $informe['rechazadas'] === [] && $informe['sospechosas'] === []
                ? ''
                : sprintf(
                    '; sin dato: %d, rechazadas: %d, con un salto sospechoso: %d',
                    count($informe['sinDato']),
                    count($informe['rechazadas']),
                    count($informe['sospechosas'])
                ),
            $informe['reexpresadas'] === []
                ? ''
                : sprintf(
                    '; filas que pasan de la tasa de ejemplo a la real: %d boletas, %d pagos, %d notas de crédito',
                    $filas['boletas'],
                    $filas['pagos'],
                    $filas['notas_credito']
                )
        );
    }
}
