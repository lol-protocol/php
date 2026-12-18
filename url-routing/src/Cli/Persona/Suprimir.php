<?php

declare(strict_types=1);

namespace App\Cli\Persona;

use App\Repositories\Genealogy\RetiroRepository;
use App\Repositories\Genealogy\SupresionRepository;
use App\Support\Datos\Database;

/** `suprimir`: muestra qué se quitaría y, con --confirmar, lo quita (no se deshace sin una copia de seguridad). */
final class Suprimir
{
    public static function ejecutar(Database $db, SupresionRepository $repo, Argumentos $a): int
    {
        $id = (int)$a->id;
        $acceso = $repo->acceso($id);
        if ($acceso === null) {
            fwrite(STDERR, "No existe la persona {$id}.\n");

            return 1;
        }

        $nombres = (string)$acceso['persona']['nombres'];
        $apellidos = (string)$acceso['persona']['apellidos'];
        echo "Persona {$id}: {$nombres} {$apellidos}\n";
        if (!$a->confirmar) {
            echo "Se quitaría:\n";
            foreach ($repo->resumen($id) as $que => $cuantas) {
                echo "  {$que}: {$cuantas}\n";
            }
            self::menciones($repo->menciones($nombres, $apellidos));
            echo "Nada cambió. Para suprimirla, repetir con --confirmar. Sin una copia de seguridad no se puede deshacer.\n";

            return 0;
        }

        $quitado = $repo->suprimir($id, $a->pedido);
        echo "Suprimida. Se quitó:\n";
        foreach ($quitado as $que => $cuantas) {
            echo "  {$que}: {$cuantas}\n";
        }
        if ($a->pedido !== null) {
            $nota = 'Datos de la persona suprimidos el ' . date('Y-m-d') . '.';
            echo (new RetiroRepository($db))->decidir($a->pedido, 'retirar', $nota)
                ? "El pedido {$a->pedido} quedó como «retirado» con esa nota.\n"
                : "No se pudo anotar el pedido {$a->pedido}: anótalo en /0/3/.\n";
        }
        self::menciones($repo->menciones($nombres, $apellidos));
        echo "Si se restaura una copia de seguridad vieja, corre: php bin/persona.php reaplicar --confirmar\n";

        return 0;
    }

    /** @param array<string, array{total: int, ids: list<int>}> $menciones */
    private static function menciones(array $menciones): void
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
