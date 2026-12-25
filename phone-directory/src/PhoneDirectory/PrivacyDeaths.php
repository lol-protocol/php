<?php

namespace PhoneDirectory;

use PhoneDirectory\Entity\PhoneDirectoryEntry;

/**
 * Lo que Privacy hace con una defunción registrada: quién murió hace demasiado poco y a quién muestra solo la marca.
 */
trait PrivacyDeaths
{
    /** The latest recorded year of death that may be shown; null when nothing is hidden (the owner). */
    public function latestShownDeathYear(): ?int
    {
        return $this->latestShownDeathYear;
    }

    /**
     * Whether the person in this entry is recorded as dead less than YEARS_SINCE_DEATH whole years ago, and so must not
     * be shown, whatever year the directory came out: an old directory does not make a recent death an old one.
     */
    public function diedRecently(PhoneDirectoryEntry $entry): bool
    {
        $died = $entry->getDeceasedYear();

        return $died !== null && $this->latestShownDeathYear !== null && $died > $this->latestShownDeathYear;
    }

    /**
     * Whether the entry is shown only because a death was recorded: its directory is too recent (or has no
     * year), so without the mark it would be hidden. An entry from an old directory is shown anyway, and a
     * relative with the same phone number in a later edition changes nothing about it.
     */
    public function showsOnlyBecauseOfDeath(PhoneDirectoryEntry $entry): bool
    {
        $latest = $this->latestPublishableYear;
        if ($latest === null || $entry->getDeceasedYear() === null || $this->diedRecently($entry)) {
            return false;
        }

        return $this->tooRecent($entry->getSourceDirectoryId(), $latest);
    }
}
