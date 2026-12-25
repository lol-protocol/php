<?php

namespace PhoneDirectory\Cli;

/**
 * Los argumentos con que se llamó al script. Los guiones de bin/ los piden aquí y no usan $argv, que depende de la
 * opción register_argc_argv de PHP (PHPStan en PHP 8.5 ya no lo da por definido).
 */
final class CommandLine
{
    /** @return list<string> Como $argv: el primero es la ruta del script. */
    public static function arguments(): array
    {
        $arguments = $_SERVER['argv'] ?? [];

        return is_array($arguments) ? array_values(array_filter($arguments, 'is_string')) : [];
    }
}
