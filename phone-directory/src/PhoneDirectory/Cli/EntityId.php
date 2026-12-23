<?php

namespace PhoneDirectory\Cli;

/** Lo que comparten `deceased` y `publishable`: el id de la persona o empresa y las reglas de quién puede marcar. */
final class EntityId
{
    /**
     * El id que dio el usuario como primer argumento. Marcar una entrada publica datos de alguien, así que es
     * cosa de quien tiene la base y nunca de la vista pública (--publico).
     */
    public static function fromOptions(Options $options, string $command, string $usage, string $what): int
    {
        if ($options->has('publico')) {
            throw new CliError("--publico no se usa con {$command}: marcar {$what} es cosa de quien tiene la base");
        }

        $raw = $options->args[0] ?? throw new CliError($usage);
        if (!ctype_digit($raw) || (int) $raw === 0) {
            throw new CliError("el id debe ser un número positivo (míralo con 'search'), no \"{$raw}\"");
        }

        return (int) $raw;
    }
}
