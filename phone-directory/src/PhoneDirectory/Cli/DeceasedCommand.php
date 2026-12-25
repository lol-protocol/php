<?php

namespace PhoneDirectory\Cli;

use PhoneDirectory\Manager\ReadyDatabase;
use PhoneDirectory\Privacy;

/**
 * phonedir deceased: anota, o quita, que la persona de una entrada murió. Marcarla deja que un visitante la vea
 * si murió hace bastante (Privacy::YEARS_SINCE_DEATH), así que es de quien tiene la base y nunca de la vista pública.
 */
final class DeceasedCommand
{
    private const USAGE = 'uso: phonedir deceased <id> --year=AAAA --evidence=<texto>  |  phonedir deceased <id> --clear';

    public static function run(Options $options): int
    {
        $id = EntityId::fromOptions($options, 'deceased', self::USAGE, 'una defunción');

        $database = ReadyDatabase::of(Databases::natural($options, Privacy::forOwner()));
        $entry = $database->findById($id) ?? throw new CliError("no hay ninguna entrada con id {$id}");

        if ($options->has('clear')) {
            if ($options->has('year') || $options->has('evidence')) {
                throw new CliError('--clear no se combina con --year ni --evidence');
            }
            $database->clearDeceased($id);
            echo "Marca quitada: {$entry->getFormattedName()} vuelve a seguir el año de su guía.\n";

            return 0;
        }

        $year = $options->get('year');
        $evidence = $options->get('evidence');
        if ($year === null || $evidence === null) {
            throw new CliError(self::USAGE);
        }
        if (!ctype_digit($year)) {
            throw new CliError("--year debe ser un año AAAA, no \"{$year}\"");
        }

        $database->markDeceased($id, (int) $year, $evidence);
        echo "Registrado: {$entry->getFormattedName()} murió en {$year}.\n";
        echo ((int) $year <= Privacy::forVisitors()->latestShownDeathYear()
            ? 'Un visitante ya puede ver esta entrada aunque su guía sea reciente, salvo que comparta teléfono o dirección con alguien que pueda estar vivo.'
            : 'Un visitante no la ve todavía: murió hace menos de ' . Privacy::YEARS_SINCE_DEATH . ' años.') . " El comprobante queda en la base.\n";

        return 0;
    }
}
