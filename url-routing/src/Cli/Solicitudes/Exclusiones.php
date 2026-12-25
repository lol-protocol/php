<?php

declare(strict_types=1);

namespace App\Cli\Solicitudes;

use App\Cli\Consola;

/** Lo que bin/solicitudes.php dice de las solicitudes de exclusión (`/q/{id}/`): cuántas, nunca de quién. */
final class Exclusiones
{
    /** @param array{total: int, bloqueos: int, desde: string} $cuenta de ExclusionRepository::avisarNuevas() */
    public static function nuevas(array $cuenta): void
    {
        self::decir($cuenta, 'Llegó %d solicitud de exclusión.', 'Llegaron %d solicitudes de exclusión.');
    }

    /** @param array{total: int, bloqueos: int, desde: string} $cuenta de ExclusionRepository::enEspera() */
    public static function pendientes(array $cuenta): void
    {
        $desde = "la más antigua, desde el {$cuenta['desde']}";
        self::decir($cuenta, "%d solicitud de exclusión espera decisión, desde el {$cuenta['desde']}.", "%d solicitudes de exclusión esperan decisión; {$desde}.");
    }

    /** @param array{total: int, bloqueos: int, desde: string} $cuenta */
    private static function decir(array $cuenta, string $una, string $varias): void
    {
        if ($cuenta['total'] === 0) {
            return;
        }
        echo Consola::cuantos($cuenta['total'], $una, $varias) . "\n";
        if ($cuenta['bloqueos'] > 0) {
            echo Consola::cuantos(
                $cuenta['bloqueos'],
                "ATENCIÓN: %d pide un bloqueo temporal, que se responde en dos días hábiles.\n",
                "ATENCIÓN: %d piden un bloqueo temporal, que se responde en dos días hábiles.\n"
            );
        }
        echo "Se atienden en el panel /x/.\n";
    }
}
