<?php

namespace PhoneDirectory\Entity;

use PhoneDirectory\Validation\InputValidator;

class JuridicalEntity
{
    use InputValidator;
    use DirectoryRecord;

    private string $businessName;
    private ?string $legalName;
    private string $street;
    private ?string $businessType;
    private string $countryCode;
    private bool $markedPublishable = false;

    public function __construct(
        string $businessName,
        string $street,
        ?string $legalName = null,
        ?string $businessType = null,
        ?string $phoneNumber = null,
        ?int $id = null,
        ?\DateTime $recordDate = null,
        string $countryCode = 'US',
        ?string $sourceDirectoryId = null,
        ?int $sourceLine = null
    ) {
        $this->validateCountryCode($countryCode);

        $this->id = $id ?? 0;
        $this->businessName = $businessName;
        $this->legalName = $legalName;
        $this->street = $street;
        $this->phoneNumber = $phoneNumber;
        $this->businessType = $businessType;
        $this->recordDate = $recordDate ?? new \DateTime();
        $this->countryCode = strtoupper($countryCode);
        $this->sourceDirectoryId = $sourceDirectoryId;
        $this->sourceLine = $sourceLine;
    }

    public function getBusinessName(): string
    {
        return $this->businessName;
    }

    public function getLegalName(): ?string
    {
        return $this->legalName;
    }

    public function getStreet(): string
    {
        return $this->street;
    }

    public function getBusinessType(): ?string
    {
        return $this->businessType;
    }

    public function getCountryCode(): string
    {
        return $this->countryCode;
    }

    /**
     * Whether the owner has said this business may be shown although its name holds a given name (see
     * JuridicalEntityPDODatabase::markPublishable()). Without the mark a visitor does not see a recent business
     * that is named after a person (Privacy::mayNameALivingPerson()).
     */
    public function isMarkedPublishable(): bool
    {
        return $this->markedPublishable;
    }

    /**
     * A copy of this business that says it is publishable. It is not stored by itself: the only way to record
     * the mark is JuridicalEntityPDODatabase::markPublishable(), which asks for the evidence, so insert() and
     * update() leave the mark alone.
     */
    public function withPublishable(bool $publishable): static
    {
        $copy = clone $this;
        $copy->markedPublishable = $publishable;

        return $copy;
    }

    /**
     * @return array{
     *     id: int,
     *     businessName: string,
     *     legalName: string|null,
     *     street: string,
     *     phoneNumber: string|null,
     *     businessType: string|null,
     *     recordDate: string,
     *     countryCode: string,
     *     sourceDirectoryId: string|null,
     *     sourceLine: int|null,
     *     publishable: bool
     * }
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'businessName' => $this->businessName,
            'legalName' => $this->legalName,
            'street' => $this->street,
            'phoneNumber' => $this->phoneNumber,
            'businessType' => $this->businessType,
            'recordDate' => $this->recordDate->format('Y-m-d H:i:s'),
            'countryCode' => $this->countryCode,
            'sourceDirectoryId' => $this->sourceDirectoryId,
            'sourceLine' => $this->sourceLine,
            'publishable' => $this->markedPublishable,
        ];
    }
}
