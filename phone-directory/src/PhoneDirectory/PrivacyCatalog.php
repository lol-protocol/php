<?php

namespace PhoneDirectory;


/**
 * Lo que Privacy sabe de las guías del catálogo: cuáles son demasiado recientes para mostrar y cuáles bastante antiguas,
 * para que una base las deje fuera en SQL en vez de traer las filas y descartarlas.
 */
trait PrivacyCatalog
{
    /**
     * The catalog's directories too recent to show, so a database can leave their rows out in SQL instead of
     * fetching them to drop them here. Empty for the owner. Ids outside the catalog are not in it: their
     * year comes from the id itself (PhoneDirectoryCatalog::yearOfDirectory), and mayBeAlive() still decides.
     *
     * @return list<string>
     */
    public function hiddenCatalogDirectories(): array
    {
        return $this->catalogDirectories(fn(int $year, int $latest) => $year > $latest);
    }

    /**
     * The catalog's directories old enough to show: the entries in them are not someone who may be alive.
     * Empty for the owner. Anything else (a too-recent directory, none, an id outside the catalog) counts as
     * possibly alive when a database looks for relatives of a person recorded as dead.
     *
     * @return list<string>
     */
    public function shownCatalogDirectories(): array
    {
        return $this->catalogDirectories(fn(int $year, int $latest) => $year <= $latest);
    }

    /** Whether the directory is too recent to show, or has no known year. */
    private function tooRecent(?string $directoryId, int $latest): bool
    {
        $year = $this->catalog->yearOfDirectory($directoryId);

        return $year === null || $year > $latest;
    }

    /**
     * The catalog's directory ids whose year satisfies $test(year, latestPublishableYear); none for the owner.
     *
     * @param callable(int, int): bool $test
     * @return list<string>
     */
    private function catalogDirectories(callable $test): array
    {
        $latest = $this->latestPublishableYear;
        if ($latest === null) {
            return [];
        }

        $ids = [];
        foreach ($this->catalog->getAll() as $id => $directory) {
            if ($test($directory['year'], $latest)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }
}
