<?php

namespace PhoneDirectory\Cli;

/** El despachador de `phonedir`: elige el comando y convierte sus errores en «Error: …» con código 1. */
final class Application
{
    private const COMMANDS = [
        'import' => ImportCommand::class,
        'search' => SearchCommand::class,
        'stats' => StatsCommand::class,
        'link' => LinkCommand::class,
        'deceased' => DeceasedCommand::class,
        'publishable' => PublishableCommand::class,
        'catalog' => CatalogCommand::class,
    ];

    /** @param list<string> $argv Como llega a un script: el primero es la ruta del script. */
    public static function run(array $argv): int
    {
        $tokens = array_slice($argv, 1);
        $command = array_shift($tokens);

        if ($command === null || in_array($command, ['help', '--help', '-h'], true)) {
            echo Help::text();

            return 0;
        }

        $class = self::COMMANDS[$command] ?? null;
        if ($class === null) {
            fwrite(STDERR, "Comando desconocido: {$command}\n\n");
            echo Help::text();

            return 1;
        }

        try {
            return $class::run(Options::parse($tokens));
        } catch (\Throwable $e) {
            fwrite(STDERR, "Error: {$e->getMessage()}\n");

            return 1;
        }
    }
}
