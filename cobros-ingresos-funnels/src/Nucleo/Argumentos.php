<?php

declare(strict_types=1);

namespace App\Nucleo;

use InvalidArgumentException;

/**
 * Los argumentos de un comando de bin/, leidos sin adivinar: lo que no se entiende es un error. A mano y no con getopt(),
 * que ignora en silencio "--archivo=" vacio (p. ej. de una variable de shell sin definir) y el comando corria como si nada.
 */
final class Argumentos
{
    /**
     * @param list<string> $argumentos sin el nombre del comando
     * @param list<string> $banderas las que van solas, p. ej. "--simular"
     * @param list<string> $conValor las que exigen "=algo", p. ej. "--archivo"
     * @return array<string, string> nombre => valor ('' en las banderas)
     * @throws InvalidArgumentException si hay algo desconocido, repetido, sin valor o con un valor de mas
     */
    public static function leer(array $argumentos, array $banderas, array $conValor = []): array
    {
        $leidos = [];
        foreach ($argumentos as $argumento) {
            [$nombre, $valor] = explode('=', $argumento, 2) + [1 => null];
            if (!in_array($nombre, [...$banderas, ...$conValor], true)) {
                throw new InvalidArgumentException("Argumento desconocido: {$argumento}");
            }
            if (isset($leidos[$nombre])) {
                throw new InvalidArgumentException("Argumento repetido: {$argumento}");
            }
            $llevaValor = in_array($nombre, $conValor, true);
            if ($llevaValor ? ($valor === null || $valor === '') : $valor !== null) {
                throw new InvalidArgumentException(($llevaValor ? 'Falta el valor: ' : 'No lleva valor: ') . $argumento);
            }
            $leidos[$nombre] = (string) $valor;
        }

        return $leidos;
    }

    /**
     * Como leer(), para el comando en marcha: con "--ayuda" imprime el uso y termina bien; con un error lo dice y termina
     * con 2. Asi ningun comando llega a hacer algo que no se le pidio.
     *
     * @param list<string> $banderas
     * @param list<string> $conValor
     * @return array<string, string>
     */
    public static function oSalir(string $uso, array $banderas = [], array $conValor = []): array
    {
        try {
            $argumentos = array_values(array_map(strval(...), array_slice((array) ($_SERVER['argv'] ?? []), 1)));
            $leidos = self::leer($argumentos, [...$banderas, '--ayuda'], $conValor);
        } catch (InvalidArgumentException $e) {
            fwrite(STDERR, $e->getMessage() . "\n\n" . $uso . "\n");
            exit(2);
        }
        if (isset($leidos['--ayuda'])) {
            echo $uso . "\n";
            exit(0);
        }

        return $leidos;
    }
}
