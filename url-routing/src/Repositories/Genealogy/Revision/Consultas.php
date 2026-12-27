<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy\Revision;

use App\Support\Privacidad;

/**
 * The SQL of the review queue, one piece per resource type, and how a row is shown on the page.
 *
 * Part of App\Repositories\Genealogy\RevisionRepository (its constants and state): it only holds the methods.
 */
trait Consultas
{
    private static function leer(string $tipo): string
    {
        [$tabla, $columnas] = self::TIPOS[$tipo];

        return 'SELECT t.id, t.' . implode(', t.', array_keys($columnas)) . " FROM {$tabla} t";
    }

    /** SQL boolean: the row t has a text nobody has read as it is now. */
    private static function espera(string $tipo): string
    {
        return self::tieneTexto($tipo) . ' AND NOT ' . Privacidad::sqlRevisado('t');
    }

    /** SQL boolean: the row t has something to read. A registro always does: all of it is hidden until it is published. */
    private static function tieneTexto(string $tipo): string
    {
        return $tipo === 'registro' ? 'TRUE' : '(' . implode(' OR ', array_map(
            static fn(string $columna): string => "COALESCE(t.{$columna}, '') <> ''",
            array_keys(self::TIPOS[$tipo][1])
        )) . ')';
    }

    /** @return \Closure(array<string, mixed>): array{tipo: string, id: int, textos: array<string, string>, huella: string} */
    private static function presentar(string $tipo): \Closure
    {
        return static function (array $fila) use ($tipo): array {
            $textos = [];
            foreach (self::TIPOS[$tipo][1] as $columna => $etiqueta) {
                if ((string)$fila[$columna] !== '') {
                    $textos[$etiqueta] = (string)$fila[$columna];
                }
            }

            return ['tipo' => $tipo, 'id' => (int)$fila['id'], 'textos' => $textos, 'huella' => substr(hash('sha256', serialize($textos)), 0, 16)];
        };
    }
}
