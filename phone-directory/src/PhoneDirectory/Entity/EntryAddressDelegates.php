<?php

namespace PhoneDirectory\Entity;


/**
 * Lo que PhoneDirectoryEntry le pregunta a su GeoLocation: país, zona, ciudad, calle y la dirección completa.
 */
trait EntryAddressDelegates
{
    public function getGeoLocation(): GeoLocation
    {
        return $this->geoLocation;
    }

    public function getCountryCode(): string
    {
        return $this->geoLocation->getCountryCode();
    }

    public function getZone(): ?string
    {
        return $this->geoLocation->getZone();
    }

    public function getCity(): ?string
    {
        return $this->geoLocation->getCity();
    }

    public function getStreet(): string
    {
        return $this->geoLocation->getStreet();
    }

    public function getFullAddress(): string
    {
        return $this->geoLocation->getFullAddress();
    }
}
