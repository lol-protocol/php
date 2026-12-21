<?php

namespace PhoneDirectory\Entity;

/**
 * Reconocer y quitar el título de un nombre ("Mrs.", "Dr.", "Vda. de") para PersonName: lo guarda en $this->title.
 */
trait NameTitles
{
    private function normalizeTitleToken(string $word): string
    {
        return mb_strtolower(rtrim($word, '.'), 'UTF-8');
    }

    /**
     * Removes a recognized honorific or widow phrase from the front of $words, recording it as the title.
     *
     * @param list<string> $words
     * @return list<string>
     */
    private function extractTitle(array $words): array
    {
        if (count($words) >= 2 && in_array(
            [$this->normalizeTitleToken($words[0]), $this->normalizeTitleToken($words[1])],
            NameWords::WIDOW_PHRASES,
            true
        )) {
            $this->title = $this->formatTitle(array_slice($words, 0, 2));
            return array_slice($words, 2);
        }

        if ($words !== [] && in_array($this->normalizeTitleToken($words[0]), NameWords::TITLES, true)) {
            $this->title = $this->formatTitle([$words[0]]);
            return array_slice($words, 1);
        }

        return $words;
    }

    /**
     * Title Case for the first word, lowercase for the rest ("Vda. de", not "Vda. De").
     *
     * @param list<string> $words
     */
    private function formatTitle(array $words): string
    {
        $formatted = [mb_convert_case(mb_strtolower($words[0], 'UTF-8'), MB_CASE_TITLE, 'UTF-8')];
        for ($i = 1; $i < count($words); $i++) {
            $formatted[] = mb_strtolower($words[$i], 'UTF-8');
        }

        return implode(' ', $formatted);
    }
}
