<?php

namespace PhoneDirectory\Cli;

use PhoneDirectory\PhoneDirectoryCatalog;

/** phonedir catalog list|show: el catálogo de guías históricas. */
final class CatalogCommand
{
    public static function run(Options $options): int
    {
        $catalog = new PhoneDirectoryCatalog();
        $sub = $options->args[0] ?? 'list';

        return $sub === 'show' ? self::show($catalog, $options) : self::list($catalog, $options);
    }

    private static function show(PhoneDirectoryCatalog $catalog, Options $options): int
    {
        $id = $options->args[1] ?? throw new CliError('uso: phonedir catalog show <id>');
        $directory = $catalog->get($id) ?? throw new CliError("directorio desconocido: {$id}");

        foreach ($directory as $key => $value) {
            echo "{$key}: {$value}\n";
        }

        return 0;
    }

    private static function list(PhoneDirectoryCatalog $catalog, Options $options): int
    {
        $directories = $catalog->getAll();
        if (($country = $options->get('country')) !== null) {
            $directories = $catalog->getByCountry($country);
        }

        $from = $options->integer('year-from');
        $to = $options->integer('year-to');
        if ($from !== null || $to !== null) {
            $directories = $catalog->getByYearRange($from ?? 1800, $to ?? 2100);
        }

        foreach ($directories as $id => $directory) {
            printf("%-24s %4d  %-2s  %s\n", $id, $directory['year'], $directory['country'], $directory['title']);
        }

        return 0;
    }
}
