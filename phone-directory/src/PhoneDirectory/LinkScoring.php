<?php

namespace PhoneDirectory;

use PhoneDirectory\Entity\PhoneDirectoryEntry;

/**
 * Cómo RecordLinker puntúa a dos entradas de directorios distintos: la comparación que suma los pesos de cada
 * prueba (nombre, apellido, calle, teléfono). Lo usa RecordLinker, que aporta `$catalog` y las constantes WEIGHT_*
 * (no van aquí: una constante en un trait pide PHP 8.2 y el módulo llega a PHP 8.1).
 */
trait LinkScoring
{
    private function compare(PhoneDirectoryEntry $a, PhoneDirectoryEntry $b): ?RecordLink
    {
        if ($a->getSourceDirectoryId() === $b->getSourceDirectoryId()) {
            return null;
        }

        $givenA = LinkText::normalize($a->getFirstName());
        $givenB = LinkText::normalize($b->getFirstName());
        if ($givenA === '' || $givenB === '') {
            return null;
        }

        $score = 0.0;
        $evidence = [];

        if ($givenA === $givenB) {
            $score += self::WEIGHT_SAME_GIVEN_NAME;
            $evidence[] = 'same given name';
        } elseif ((strlen($givenA) === 1 || strlen($givenB) === 1) && $givenA[0] === $givenB[0]) {
            $score += self::WEIGHT_MATCHING_INITIAL;
            $evidence[] = 'matching initial';
        } else {
            return null;
        }

        if (LinkText::normalize($a->getPersonName()->getSurnameRoot()) === LinkText::normalize($b->getPersonName()->getSurnameRoot())) {
            $score += self::WEIGHT_SAME_SURNAME;
            $evidence[] = 'same surname';
        } else {
            $score += self::WEIGHT_SIMILAR_SURNAME;
            $evidence[] = 'similar-sounding surname';
        }

        if (LinkText::street($a->getStreet()) === LinkText::street($b->getStreet())) {
            $score += self::WEIGHT_SAME_STREET;
            $evidence[] = 'same address';
        }

        $phoneA = LinkText::phone($a->getPhoneNumber());
        if ($phoneA !== '' && $phoneA === LinkText::phone($b->getPhoneNumber())) {
            $score += self::WEIGHT_SAME_PHONE;
            $evidence[] = 'same phone number';
        }

        [$earlier, $later] = $this->year($a) <= $this->year($b) ? [$a, $b] : [$b, $a];

        return new RecordLink($earlier, $later, round($score, 2), $evidence);
    }

    private function year(PhoneDirectoryEntry $entry): int
    {
        // Genuinely unknown: fall back to whichever entry was given to link() first, rather than
        // claiming a chronology we don't have.
        return $this->catalog->yearOfDirectory($entry->getSourceDirectoryId()) ?? PHP_INT_MAX;
    }
}
