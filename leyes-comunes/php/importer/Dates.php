<?php
declare(strict_types=1);

// AAAA-MM-DD → AAAA-MM-DD; vacío o N/A → null.

trait Dates
{
    /**
     * AAAA-MM-DD → AAAA-MM-DD; vacío o N/A → null. Cualquier otra cosa lanza una excepción: antes una
     * fecha mal escrita se convertía en NULL sin avisar.
     */
    public static function parseDate(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || $value === 'N/A') {
            return null;
        }
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        $errors = DateTime::getLastErrors();
        if ($date === false || ($errors && ($errors['warning_count'] || $errors['error_count'])) || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException("fecha no válida «{$value}» (se espera AAAA-MM-DD)");
        }
        return $value;
    }
}
