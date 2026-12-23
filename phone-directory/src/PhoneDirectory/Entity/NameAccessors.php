<?php

namespace PhoneDirectory\Entity;


/**
 * Lo que PersonName cuenta de un nombre ya leído: idioma, título, nombres, apellidos, raíz del apellido y el arreglo completo.
 *
 * @phpstan-import-type PersonNameData from PersonName
 */
trait NameAccessors
{
    public function getLanguage(): ?string
    {
        return $this->language;
    }

    /** The honorific or widow phrase stripped from the given name ("Mrs.", "Vda. de"); null when none was found. */
    public function getTitle(): ?string
    {
        return $this->title;
    }

    /** @return list<string> */
    public function getFirstNames(): array
    {
        return $this->firstNames;
    }

    public function getFirstName(): string
    {
        return $this->firstNames[0] ?? '';
    }

    /** @return list<string> */
    public function getMiddleNames(): array
    {
        return array_slice($this->firstNames, 1);
    }

    /** @return list<string> */
    public function getLastNames(): array
    {
        return $this->lastNames;
    }

    /** First surname word that is not a particle ("de la Cruz" → "Cruz"); null when there is no surname. */
    public function getSurnameRoot(): ?string
    {
        foreach ($this->lastNames as $word) {
            if (!$this->isParticle($word)) {
                return $word;
            }
        }

        return null;
    }

    public function getPrimaryLastName(): string
    {
        return $this->lastNames[0] ?? '';
    }

    public function getFullName(): string
    {
        $all = array_merge($this->firstNames, $this->lastNames);
        return implode(' ', $all);
    }

    public function getFormattedName(): string
    {
        $lastNameStr = implode(' ', $this->lastNames);
        $firstNameStr = implode(' ', $this->firstNames);

        if ($lastNameStr === '') {
            return $firstNameStr;
        }

        return "{$lastNameStr}, {$firstNameStr}";
    }

    /** @return PersonNameData */
    public function toArray(): array
    {
        return [
            'fullName' => $this->getFullName(),
            'formattedName' => $this->getFormattedName(),
            'firstName' => $this->getFirstName(),
            'firstNames' => $this->firstNames,
            'middleNames' => $this->getMiddleNames(),
            'lastNames' => $this->lastNames,
            'primaryLastName' => $this->getPrimaryLastName(),
            'title' => $this->title,
        ];
    }
}
