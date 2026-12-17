<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/** Compara dos listas y escribe un problema por cada elemento que una tiene y la otra no. */
final class Diferencias
{
    /**
     * @param list<int|string> $deLaPrimera
     * @param list<int|string> $deLaSegunda
     * @param string $plantilla con `%s`, que se reemplaza por cada elemento que está en la primera y no en la segunda
     * @return list<string>
     */
    public static function faltantes(array $deLaPrimera, array $deLaSegunda, string $plantilla): array
    {
        return array_map(
            static fn (int|string $elemento): string => sprintf($plantilla, $elemento),
            array_values(array_diff($deLaPrimera, $deLaSegunda)),
        );
    }
}
