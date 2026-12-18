<?php

declare(strict_types=1);

namespace App\Cli\Respaldo;

use App\Support\Operacion\Copias;

/** `--verificar`: restaura una copia en una base temporal y cuenta sus tablas y sus filas. */
final class Verificar
{
    public static function ejecutar(Argumentos $a): int
    {
        $entornoPg = [];
        foreach (['PGHOST', 'PGPORT', 'PGUSER', 'PGPASSWORD', 'PGSSLMODE', 'PGSERVICE'] as $variable) {
            if (getenv($variable) !== false) {
                $entornoPg[$variable] = (string)getenv($variable);
            }
        }
        try {
            $tablas = (new Copias(''))->verificar($a->verificar, $a->identidad !== '' ? $a->identidad : null, $entornoPg);
        } catch (\RuntimeException $e) {
            fwrite(STDERR, 'No se pudo verificar: ' . $e->getMessage() . "\n");

            return 1;
        }
        echo 'La copia se restauró y tiene ' . count($tablas) . ' tablas (' . array_sum($tablas) . " filas):\n";
        foreach ($tablas as $nombre => $filas) {
            echo "  {$nombre}: {$filas}\n";
        }

        return 0;
    }
}
