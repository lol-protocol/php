<?php

declare(strict_types=1);

namespace PortadasSvg\Cli;

/** Las opciones que no se pueden combinar entre sí. */
final class CombinacionesDeOpciones
{
    /**
     * @param list<string> $rutas archivos JSON de libros
     * @param list<string> $listas listas CSV
     * @throws UsoIncorrecto
     */
    public static function comprobar(bool $comprobar, array $rutas, array $listas, ?string $interruptores): void
    {
        if ($comprobar && ($rutas !== [] || $listas !== [])) {
            throw new UsoIncorrecto('--comprobar no admite archivos de libros ni listas.');
        }
        if ($comprobar && $interruptores !== null) {
            throw new UsoIncorrecto('--comprobar no admite --interruptores: compara la salida guardada, que no depende del estado.');
        }
        if (!$comprobar && $rutas === [] && $listas === []) {
            throw new UsoIncorrecto('Falta el archivo JSON del libro o una lista con --lista=.');
        }
    }
}
