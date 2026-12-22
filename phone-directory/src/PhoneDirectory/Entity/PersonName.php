<?php

namespace PhoneDirectory\Entity;

use PhoneDirectory\Utf8;
use PhoneDirectory\Exception\InvalidEncodingException;

/**
 * @phpstan-type PersonNameData array{
 *     fullName: string,
 *     formattedName: string,
 *     firstName: string,
 *     firstNames: list<string>,
 *     middleNames: list<string>,
 *     lastNames: list<string>,
 *     primaryLastName: string,
 *     title: string|null
 * }
 */
class PersonName
{
    use NameTitles;
    use NameAccessors;

    public const PARTICLES = NameWords::PARTICLES;
    public const LANGUAGE_SURNAME_COUNT = NameWords::LANGUAGE_SURNAME_COUNT;
    /** @var list<string> */
    private array $firstNames;
    /** @var list<string> */
    private array $lastNames;
    private ?string $language;
    private ?string $title = null;

    /**
     * Parse and normalize a person's full name
     *
     * @param string $fullName Full name to parse. Supports "LastName, FirstName" format.
     *                          For names without comma, assumes Western order: given names followed by surname.
     * @param string|null $language Language code (es, en, fr, pt, de, it) for language-specific parsing rules.
     *                               If not provided, defaults to English rules.
     * @throws \InvalidArgumentException If fullName is empty
     * @throws InvalidEncodingException If fullName is not valid UTF-8
     */
    public function __construct(string $fullName, ?string $language = null)
    {
        if (trim($fullName) === '') {
            throw new \InvalidArgumentException('Full name cannot be empty');
        }

        // The /u regexes used while parsing return false on invalid UTF-8, which would surface as a TypeError.
        if (!Utf8::valid($fullName)) {
            throw new InvalidEncodingException('Full name is not valid UTF-8');
        }

        $this->firstNames = [];
        $this->lastNames = [];
        $this->language = $language !== null ? strtolower($language) : null;
        $this->parse($fullName);
    }

    private function isParticle(string $word): bool
    {
        $lower = mb_strtolower($word, 'UTF-8');

        return in_array($lower, self::PARTICLES, true)
            || in_array($lower, NameWords::LANGUAGE_CONNECTORS[$this->language] ?? [], true);
    }

    private function normalizeCase(string $word, bool $isLeadingToken = false): string
    {
        if (!$isLeadingToken && $this->isParticle($word)) {
            return mb_strtolower($word, 'UTF-8');
        }

        return mb_convert_case(mb_strtolower($word, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }

    /** @return list<string> */
    private function splitWords(string $text): array
    {
        return preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    private function parse(string $fullName): void
    {
        $fullName = trim($fullName);

        if ($fullName === '') {
            throw new \InvalidArgumentException("Full name cannot be empty");
        }

        if (str_contains($fullName, ',')) {
            [$lastNamePart, $firstNamePart] = explode(',', $fullName, 2);
            $this->lastNames = array_map(fn($w) => $this->normalizeCase($w), $this->splitWords($lastNamePart));
            $firstNameWords = $this->extractTitle($this->splitWords($firstNamePart));
            $this->firstNames = array_map(
                fn($w, $i) => $this->normalizeCase($w, $i === 0),
                $firstNameWords,
                array_keys($firstNameWords)
            );
            return;
        }

        $words = $this->extractTitle($this->splitWords($fullName));
        $parts = array_map(fn($w, $i) => $this->normalizeCase($w, $i === 0), $words, array_keys($words));

        // Walk backwards taking one surname per iteration, pulling in any particles that precede it
        // ("de la Cruz", "van der Rohe", "Ortega y Gasset"); the first token always stays a given name.
        $surnameCount = self::LANGUAGE_SURNAME_COUNT[$this->language] ?? 1;
        $lastNames = [];
        $taken = 0;

        while ($taken < $surnameCount && count($parts) > 1) {
            $group = [array_pop($parts)];
            while (count($parts) > 1 && $this->isParticle(end($parts))) {
                array_unshift($group, array_pop($parts));
            }
            $lastNames = array_merge($group, $lastNames);
            $taken++;
        }

        $this->firstNames = $parts;
        $this->lastNames = $lastNames;
    }

}
