<?php

declare(strict_types=1);

namespace App\Cli\Persona;

use App\Repositories\Genealogy\SupresionRepository;
use App\Support\Nucleo\Tiempo;

/** Las órdenes de bin/persona.php que solo leen: `acceso` (todo lo guardado, en JSON) y `resumen` (el borrador para ella). */
final class Consultar
{
    public static function acceso(SupresionRepository $repo, Argumentos $a): int
    {
        $acceso = $repo->acceso($a->id);
        if ($acceso === null) {
            fwrite(STDERR, "No existe la persona {$a->id}.\n");

            return 1;
        }
        $acceso['generado_en'] = Tiempo::marca();
        echo json_encode($acceso, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";

        return 0;
    }

    public static function resumen(SupresionRepository $repo, Argumentos $a): int
    {
        $texto = $repo->resumenLegible($a->id);
        if ($texto === null) {
            fwrite(STDERR, "No existe la persona {$a->id}.\n");

            return 1;
        }
        // The draft goes alone to stdout (to paste or pipe); what to do with it, to stderr.
        fwrite(STDERR, "Borrador para revisar antes de mandar: solo dice lo que un visitante ya ve y cuántas cosas hay, nunca fechas, lugares ni nombres de parientes.\n"
            . "Añade el saludo, y comprueba antes quién pide (docs/SOLICITUDES.md).\n\n");
        echo $texto;

        return 0;
    }
}
