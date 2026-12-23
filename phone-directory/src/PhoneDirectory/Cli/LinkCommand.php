<?php

namespace PhoneDirectory\Cli;

use PhoneDirectory\RecordLinker;

/** phonedir link: propone qué entradas de distintas ediciones son la misma persona. */
final class LinkCommand
{
    public static function run(Options $options): int
    {
        $sourcesOption = $options->get('sources')
            ?? throw new CliError('uso: phonedir link --sources=<id1>,<id2>,... [--min-score=0.5]');
        $sources = array_unique(array_filter(array_map('trim', explode(',', $sourcesOption))));
        if (count($sources) < 2) {
            throw new CliError('--sources necesita al menos dos ids de directorio distintos, separados por coma');
        }

        $minScore = self::minimumScore($options);

        $database = Databases::manager($options)->getNaturalDatabase();
        $entries = [];
        foreach ($sources as $sourceId) {
            $entries = array_merge($entries, $database->findBySourceDirectory($sourceId));
        }

        $privacy = $options->privacy();
        $links = (new RecordLinker(minimumScore: $minScore, privacy: $privacy))->link($entries);

        foreach ($links as $link) {
            printf(
                "%.2f  %s (%s)  ->  %s (%s)  [%s]\n",
                $link->score,
                $link->earlier->getFormattedName(),
                $link->earlier->getSourceDirectoryId(),
                $link->later->getFormattedName(),
                $link->later->getSourceDirectoryId(),
                implode(', ', $link->evidence)
            );
        }

        echo "\n" . count($links) . " enlace(s) propuesto(s)\n";
        echo Formatter::publicViewNote($privacy);

        return 0;
    }

    /** Un número entre 0 y 1; lo que no lo es no se toma por 0 (que enlazaría todo). */
    private static function minimumScore(Options $options): float
    {
        $raw = $options->get('min-score', '0.5') ?? '0.5';
        if (!is_numeric($raw) || (float) $raw < 0 || (float) $raw > 1) {
            throw new CliError("--min-score debe ser un número entre 0 y 1, no \"{$raw}\"");
        }

        return (float) $raw;
    }
}
