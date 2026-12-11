<?php

namespace PhoneDirectory\Cli;

use PhoneDirectory\Entity\JuridicalEntity;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Privacy;

/** Cómo se imprime lo que encuentra el CLI. */
final class Formatter
{
    public static function natural(PhoneDirectoryEntry $entry): string
    {
        $phone = $entry->getPhoneNumber() ? " | {$entry->getPhoneNumber()}" : '';
        $source = $entry->getSourceDirectoryId() ? " | {$entry->getSourceDirectoryId()}" : '';
        $died = $entry->getDeceasedYear() !== null ? " | † {$entry->getDeceasedYear()}" : '';

        return "  [persona #{$entry->getId()}] {$entry->getFormattedName()} | {$entry->getStreet()}, {$entry->getCountryCode()}{$phone}{$source}{$died}";
    }

    public static function juridical(JuridicalEntity $entity): string
    {
        $phone = $entity->getPhoneNumber() ? " | {$entity->getPhoneNumber()}" : '';
        $publishable = $entity->isMarkedPublishable() ? ' | publicable' : '';

        return "  [empresa #{$entity->getId()}] {$entity->getBusinessName()} | {$entity->getStreet()}, {$entity->getCountryCode()}{$phone}{$publishable}";
    }

    /** La línea que dice que un resultado es la vista del visitante, o '' si es la del propietario. */
    public static function publicViewNote(Privacy $privacy): string
    {
        if (!$privacy->hidesLiving()) {
            return '';
        }

        return "(Vista pública: solo guías hasta {$privacy->latestPublishableYear()}; las demás pueden incluir personas vivas.)\n";
    }
}
