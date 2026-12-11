<?php

namespace PhoneDirectory\Cli;

/** phonedir stats: cuántas personas y empresas hay. */
final class StatsCommand
{
    public static function run(Options $options): int
    {
        $stats = Databases::manager($options)->getStatistics();

        echo "Total: {$stats['total']}\n";
        echo "Personas naturales: {$stats['natural_people']}\n";
        echo "Empresas: {$stats['juridical_entities']}\n";
        echo 'Proporción personas/empresas: ' . ($stats['ratio_natural_to_juridical'] ?? 'n/d') . "\n";

        return 0;
    }
}
