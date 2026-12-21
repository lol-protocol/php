<?php

namespace PhoneDirectory\Entity;


/**
 * Lo que PhoneDirectoryEntry le pregunta a su PersonName: nombre completo y con formato, título, nombres y apellidos.
 */
trait EntryNameDelegates
{
    public function getFullName(): string
    {
        return $this->personName->getFullName();
    }

    public function getFormattedName(): string
    {
        return $this->personName->getFormattedName();
    }

    public function getTitle(): ?string
    {
        return $this->personName->getTitle();
    }

    public function getFirstName(): string
    {
        return $this->personName->getFirstName();
    }

    /** @return list<string> */
    public function getLastNames(): array
    {
        return $this->personName->getLastNames();
    }

    public function getPrimaryLastName(): string
    {
        return $this->personName->getPrimaryLastName();
    }
}
