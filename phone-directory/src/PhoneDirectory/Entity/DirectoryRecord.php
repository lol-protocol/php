<?php

namespace PhoneDirectory\Entity;

use PhoneDirectory\DatabaseConstants;

/**
 * Lo que tiene toda fila del directorio, sea de una persona o de una empresa: su id, el teléfono, la fecha del
 * registro y de qué directorio y línea salió. Cada entidad lo asigna en su constructor.
 */
trait DirectoryRecord
{
    private int $id;
    private ?string $phoneNumber;
    private \DateTime $recordDate;
    private ?string $sourceDirectoryId;
    private ?int $sourceLine;

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): self
    {
        $this->id = $id;
        return $this;
    }

    public function getPhoneNumber(): ?string
    {
        return $this->phoneNumber;
    }

    public function getRecordDate(): \DateTime
    {
        return $this->recordDate;
    }

    /** La fecha del registro como la escriben toArray() y la base. */
    private function recordDateText(): string
    {
        return $this->recordDate->format(DatabaseConstants::DATETIME_FORMAT);
    }

    public function getSourceDirectoryId(): ?string
    {
        return $this->sourceDirectoryId;
    }

    public function getSourceLine(): ?int
    {
        return $this->sourceLine;
    }
}
