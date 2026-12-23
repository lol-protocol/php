<?php

namespace PhoneDirectory\Cli;

/** phonedir search: busca personas y empresas por nombre, calle, teléfono o apellido por sonido. */
final class SearchCommand
{
    public static function run(Options $options): int
    {
        $type = $options->get('type', 'all');
        if (!in_array($type, ['natural', 'juridical', 'all'], true)) {
            throw new CliError("--type debe ser natural, juridical o all, no \"{$type}\"");
        }
        $manager = Databases::manager($options);

        // Por tipo: con --type=all, --limite=10 da hasta 10 personas y hasta 10 empresas.
        $limit = $options->integer('limite');
        $offset = $options->integer('desde', 0) ?? 0;
        if (($limit !== null && $limit < 1) || $offset < 0) {
            throw new CliError('--limite tiene que ser un entero de 1 o más y --desde uno de 0 o más');
        }

        if (($name = $options->get('name')) !== null) {
            $natural = fn() => $manager->findNaturalPeopleByName($name, $limit, $offset);
            $juridical = fn() => $manager->findJuridicalEntitiesByName($name, $limit, $offset);
        } elseif (($street = $options->get('street')) !== null) {
            $natural = fn() => $manager->findNaturalPeopleByStreet($street, $limit, $offset);
            $juridical = fn() => $manager->findJuridicalEntitiesByStreet($street, $limit, $offset);
        } elseif (($phone = $options->get('phone')) !== null) {
            $natural = fn() => array_filter([$manager->findNaturalPersonByPhone($phone)]);
            $juridical = fn() => array_filter([$manager->findJuridicalEntityByPhone($phone)]);
        } elseif (($surname = $options->get('surname-sound')) !== null) {
            $language = $options->get('language');
            $natural = fn() => $manager->findNaturalPeopleBySurnameSound($surname, $language, $limit, $offset);
            $juridical = fn() => [];
        } else {
            throw new CliError('indica un criterio: --name=, --street=, --phone= o --surname-sound=');
        }

        $count = 0;
        if ($type === 'natural' || $type === 'all') {
            foreach ($natural() as $entry) {
                echo Formatter::natural($entry) . "\n";
                $count++;
            }
        }
        if ($type === 'juridical' || $type === 'all') {
            foreach ($juridical() as $entity) {
                echo Formatter::juridical($entity) . "\n";
                $count++;
            }
        }

        echo "\n{$count} resultado(s)\n";
        echo Formatter::publicViewNote($options->privacy());

        return 0;
    }
}
