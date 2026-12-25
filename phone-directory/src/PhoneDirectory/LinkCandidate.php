<?php

namespace PhoneDirectory;

use PhoneDirectory\Entity\PhoneDirectoryEntry;

/**
 * Una entrada con sus textos ya listos para comparar (LinkText). RecordLinker compara cada una con muchas otras:
 * prepararla una vez, y no en cada pareja, es lo que hace que un cruce de miles de entradas no tarde.
 */
final class LinkCandidate
{
    public readonly string $surname;
    public readonly string $street;
    public readonly string $phone;

    /** @param string $givenName el nombre de pila ya normalizado, que no puede estar vacío */
    public function __construct(
        public readonly PhoneDirectoryEntry $entry,
        public readonly string $givenName,
    ) {
        $this->surname = LinkText::normalize($entry->getPersonName()->getSurnameRoot());
        $this->street = LinkText::street($entry->getStreet());
        $this->phone = LinkText::phone($entry->getPhoneNumber());
    }

    /** Si los nombres de pila no se contradicen: son el mismo, o uno es la inicial del otro. */
    public function givenNameFits(self $other): bool
    {
        return $this->givenName === $other->givenName
            || ((strlen($this->givenName) === 1 || strlen($other->givenName) === 1) && $this->givenName[0] === $other->givenName[0]);
    }
}
