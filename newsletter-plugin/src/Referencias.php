<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/** Busca en un texto lo que un patrón cita y avisa de cada cita que apunta a algo que no existe. */
final class Referencias
{
    /**
     * @param string $patron lo que se cita; `$grupo` dice cuál de sus grupos es el valor citado
     * @param callable(string):bool $existe ¿existe lo citado?
     * @param string $plantilla el aviso, con `%s` donde va lo citado
     * @return list<string> «ruta:línea: aviso» por cada cita que no existe
     */
    public static function inexistentes(
        Documentos $docs,
        string $ruta,
        string $texto,
        string $patron,
        int $grupo,
        callable $existe,
        string $plantilla,
    ): array {
        $problemas = [];
        foreach (Markdown::coincidencias($patron, $texto, $grupo) as [$citado, $posicion]) {
            if (!$existe($citado)) {
                $problemas[] = $docs->ubicacion($ruta, $texto, $posicion) . ': ' . sprintf($plantilla, $citado);
            }
        }
        return $problemas;
    }
}
