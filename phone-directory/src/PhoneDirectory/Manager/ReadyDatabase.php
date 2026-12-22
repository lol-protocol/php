<?php

namespace PhoneDirectory\Manager;

use PhoneDirectory\DirectoryDatabaseInterface;

/** Dejar una base lista para usar: conectada y con su tabla. Lo mismo para la de personas y la de empresas. */
final class ReadyDatabase
{
    /**
     * Conecta y crea la tabla la primera vez que se pide; después devuelve la misma base sin tocarla.
     *
     * @template TDatabase of DirectoryDatabaseInterface
     * @param TDatabase $database
     * @return TDatabase
     */
    public static function of(DirectoryDatabaseInterface $database): DirectoryDatabaseInterface
    {
        if (!$database->isConnected()) {
            $database->connect();
            $database->createTable();
        }

        return $database;
    }
}
