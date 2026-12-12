<?php

declare(strict_types=1);

namespace App\Support\Operacion\Copias;

/** Says when the copies in the folder are missing, too old or empty: what a cron that stopped running never says. */
final class Vigilancia
{
    /**
     * Says what is wrong with the copies of $sitios in $destino, by the date in the name: none at all, or the newest older
     * than $maxDias days, or empty. Nothing is read from the databases and nothing is changed.
     *
     * @param list<string> $sitios
     * @return list<string> one sentence per problem; empty when every site has a recent copy
     */
    public static function problemas(string $destino, array $sitios, int $maxDias, ?\DateTimeImmutable $hoy = null): array
    {
        if ($maxDias < 1 || $maxDias > 3650) {
            throw new \InvalidArgumentException('Los días de antigüedad son un número de 1 a 3650.');
        }
        if (!is_dir($destino)) {
            return ["No existe la carpeta de copias {$destino}."];
        }
        $hoy ??= new \DateTimeImmutable('today');
        $copias = Archivos::copias($destino);
        $problemas = [];
        foreach ($sitios as $sitio) {
            $ultima = null;
            foreach ($copias as $copia) {
                if ($copia['sitio'] === $sitio && ($ultima === null || $copia['fecha'] > $ultima['fecha'])) {
                    $ultima = $copia;
                }
            }
            if ($ultima === null) {
                $problemas[] = "Copias de {$sitio}: no hay ninguna en {$destino}.";
                continue;
            }
            $fecha = \DateTimeImmutable::createFromFormat('!Y-m-d', $ultima['fecha']);
            $dias = $fecha === false ? PHP_INT_MAX : max(0, (int)$fecha->diff($hoy)->format('%r%a'));
            if ($dias > $maxDias) {
                $problemas[] = "Copias de {$sitio}: la última es del {$ultima['fecha']}, de hace {$dias} días (el límite es {$maxDias}).";
            } elseif ((int)@filesize($destino . '/' . $ultima['nombre']) === 0) {
                $problemas[] = "Copias de {$sitio}: la última ({$ultima['nombre']}) está vacía.";
            }
        }

        return $problemas;
    }
}
