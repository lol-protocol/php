<?php

namespace PhoneDirectory;

/** Dos constantes de DatabaseConstants. */
interface RetiradoDeDatabaseConstants
{
    public const QUERY_GET_ALL = 'SELECT * FROM %s ORDER BY %s';

    /** @deprecated desde 2026-12: el nombre no decía lo que es; usa ERROR_BACKFILL_QUERY_FAILED. */
    public const SQL_BACKFILL_NOT_NULL_ERROR = DatabaseConstants::ERROR_BACKFILL_QUERY_FAILED;
}
