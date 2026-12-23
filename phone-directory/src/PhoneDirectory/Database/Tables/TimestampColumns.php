<?php

namespace PhoneDirectory\Database\Tables;

/** Las tres columnas de fecha que llevan las dos tablas (personas y empresas), con el mismo valor por omisión. Sin lógica. */
final class TimestampColumns
{
    public const COLUMNS = [
        'record_date' => ['datetime', 'DEFAULT CURRENT_TIMESTAMP'],
        'created_at' => ['datetime', 'DEFAULT CURRENT_TIMESTAMP'],
        'updated_at' => ['datetime', 'DEFAULT CURRENT_TIMESTAMP'],
    ];
}
