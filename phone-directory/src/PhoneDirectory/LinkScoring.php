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
    /** El enlace entre dos entradas, o null si no puede haberlo o no llega a $minimumScore. */
    private function compare(LinkCandidate $a, LinkCandidate $b, float $minimumScore): ?RecordLink
    {
        if (!$a->givenNameFits($b) || $a->entry->getSourceDirectoryId() === $b->entry->getSourceDirectoryId()) {
            return null;
        }

        $score = 0.0;
        $evidence = [];

        if ($a->givenName === $b->givenName) {
            $score += self::WEIGHT_SAME_GIVEN_NAME;
            $evidence[] = 'same given name';
        } else {
            $score += self::WEIGHT_MATCHING_INITIAL;
            $evidence[] = 'matching initial';
        }

        if ($a->surname === $b->surname) {
            $score += self::WEIGHT_SAME_SURNAME;
            $evidence[] = 'same surname';
        } else {
            $score += self::WEIGHT_SIMILAR_SURNAME;
            $evidence[] = 'similar-sounding surname';
        }

        if ($a->street === $b->street) {
            $score += self::WEIGHT_SAME_STREET;
            $evidence[] = 'same address';
        }

        if ($a->phone !== '' && $a->phone === $b->phone) {
            $score += self::WEIGHT_SAME_PHONE;
            $evidence[] = 'same phone number';
        }

        $score = round($score, 2);
        if ($score < $minimumScore) {
            return null;
        }

        [$earlier, $later] = $this->year($a->entry) <= $this->year($b->entry) ? [$a->entry, $b->entry] : [$b->entry, $a->entry];

        return new RecordLink($earlier, $later, $score, $evidence);
    }

    private function year(PhoneDirectoryEntry $entry): int
    {
        // Genuinely unknown: fall back to whichever entry was given to link() first, rather than
        // claiming a chronology we don't have.
        return $this->catalog->yearOfDirectory($entry->getSourceDirectoryId()) ?? PHP_INT_MAX;
    }
}
