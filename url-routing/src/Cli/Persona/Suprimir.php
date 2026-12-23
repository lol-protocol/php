<?php

declare(strict_types=1);

namespace App\Cli\Persona;

use App\Cli\Consola;
use App\Repositories\Genealogy\RetiroRepository;
use App\Repositories\Genealogy\SupresionRepository;
use App\Support\Datos\Database;
use App\Support\Nucleo\Tiempo;

/** Las órdenes de bin/persona.php que borran: `suprimir` (sin --confirmar solo muestra qué se quitaría) y `reaplicar`. */
final class Suprimir
{
    public static function suprimir(Database $db, SupresionRepository $repo, Argumentos $a): int
    {
        $id = $a->id;
        $acceso = $repo->acceso($id);
        if ($acceso === null) {
            return Consola::error("No existe la persona {$id}.\n");
        }

        $nombres = (string)$acceso['persona']['nombres'];
        $apellidos = (string)$acceso['persona']['apellidos'];
        echo "Persona {$id}: {$nombres} {$apellidos}\n";
        if (!$a->confirmar) {
            echo "Se quitaría:\n";
            foreach ($repo->resumen($id) as $que => $cuantas) {
                echo "  {$que}: {$cuantas}\n";
            }
            self::imprimirMenciones($repo->menciones($nombres, $apellidos));
            echo "Nada cambió. Para suprimirla, repetir con --confirmar. Sin una copia de seguridad no se puede deshacer.\n";

            return 0;
        }

        $quitado = $repo->suprimir($id, $a->pedido);
        echo "Suprimida. Se quitó:\n";
        foreach ($quitado as $que => $cuantas) {
            echo "  {$que}: {$cuantas}\n";
        }
        if ($a->pedido !== null) {
            $nota = 'Datos de la persona suprimidos el ' . Tiempo::dia() . '.';
            echo (new RetiroRepository($db))->decidir($a->pedido, 'retirar', $nota)
                ? "El pedido {$a->pedido} quedó como «retirado» con esa nota.\n"
                : "No se pudo anotar el pedido {$a->pedido}: anótalo en /0/3/.\n";
        }
        self::imprimirMenciones($repo->menciones($nombres, $apellidos));
        echo "Si se restaura una copia de seguridad vieja, corre: php bin/persona.php reaplicar --confirmar\n";

        return 0;
    }

    public static function reaplicar(SupresionRepository $repo, Argumentos $a): int
    {
        $volvieron = $repo->volvieron();
        if ($volvieron === []) {
            echo "Ninguna persona suprimida está en la base: no hay nada que volver a quitar.\n";

            return 0;
        }
        echo count($volvieron) . ' ' . (count($volvieron) === 1 ? 'persona suprimida volvió' : 'personas suprimidas volvieron')
            . ' con la copia de seguridad: ' . implode(', ', $volvieron) . ".\n";
        if (!$a->confirmar) {
            echo "Nada cambió. Para quitarlas otra vez, repetir con --confirmar.\n";

            return 0;
        }
        $repo->reaplicar();
        echo "Quitadas otra vez.\n";

        return 0;
    }

    /** @param array<string, array{total: int, ids: list<int>}> $menciones */
    private static function imprimirMenciones(array $menciones): void
    {
        if ($menciones === []) {
            echo "Ningún texto libre (descripciones, títulos, notas) nombra a esa persona.\n";

            return;
        }
        echo "Textos libres que nombran a esa persona: se leen y se corrigen a mano, esto no los toca.\n";
        foreach ($menciones as $donde => $hallazgo) {
            $mas = $hallazgo['total'] > count($hallazgo['ids']) ? ' …' : '';
            echo sprintf("  %s: %d (ids %s%s)\n", $donde, $hallazgo['total'], implode(', ', $hallazgo['ids']), $mas);
        }
    }
}
