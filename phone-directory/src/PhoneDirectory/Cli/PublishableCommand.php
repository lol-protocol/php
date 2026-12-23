<?php

namespace PhoneDirectory\Cli;

use PhoneDirectory\Manager\ReadyDatabase;
use PhoneDirectory\Privacy;

/**
 * phonedir publishable: anota, o quita, que una empresa con un nombre de pila en su nombre no es el nombre de una
 * persona. Marcarla deja que un visitante la vea, así que es de quien tiene la base.
 */
final class PublishableCommand
{
    private const USAGE = 'uso: phonedir publishable <id> --evidence=<texto>  |  phonedir publishable <id> --clear';

    public static function run(Options $options): int
    {
        $id = EntityId::fromOptions($options, 'publishable', self::USAGE, 'una empresa como publicable');

        $database = ReadyDatabase::of(Databases::juridical($options, Privacy::forOwner()));
        $business = $database->findById($id) ?? throw new CliError("no hay ninguna empresa con id {$id}");

        if ($options->has('clear')) {
            if ($options->has('evidence')) {
                throw new CliError('--clear no se combina con --evidence');
            }
            $database->clearPublishable($id);
            echo "Marca quitada: {$business->getBusinessName()} vuelve a juzgarse por su nombre.\n";

            return 0;
        }

        $evidence = $options->get('evidence') ?? throw new CliError(self::USAGE);

        $database->markPublishable($id, $evidence);
        echo "Registrado: {$business->getBusinessName()} es publicable.\n";
        echo "Un visitante ya puede ver esta empresa aunque su guía sea reciente. El comprobante queda en la base.\n";

        return 0;
    }
}
