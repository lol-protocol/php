<?php

declare(strict_types=1);

namespace App\Support\Seguridad;

/**
 * @deprecated Sin uso desde que se comprobó (2026-11-07): solo su propia prueba (RequestValidatorTest) la llama.
 *             Los controladores validan con BaseController::validateId() y los ids que el router ya fijó a
 *             un ancho. Se conserva como referencia, no se borra.
 */
class RequestValidator
{
    public static function validateNumericId(mixed $id): string|null
    {
        if (!isset($id) || !ctype_digit((string)$id)) {
            return null;
        }
        return (string)$id;
    }

    public static function validateAlphaCode(mixed $code): string|null
    {
        if (!isset($code) || !ctype_alpha((string)$code)) {
            return null;
        }
        return (string)$code;
    }

    /**
     * @return list<string>|null
     */
    public static function validateCodes(mixed $codes): array|null
    {
        if (!is_array($codes) || empty($codes)) {
            return null;
        }
        if (count($codes) > 3) {
            return null;
        }
        foreach ($codes as $code) {
            if (!is_string($code) || !ctype_alpha($code)) {
                return null;
            }
        }
        return array_values($codes);
    }

    /** Trims and caps at $maxLength BYTES; mb_strcut never leaves half of a multi-byte character at the end. */
    public static function validateString(mixed $value, int $maxLength = 1000): string|null
    {
        if (!is_string($value)) {
            return null;
        }
        $value = trim($value);
        if (strlen($value) > $maxLength) {
            $value = mb_strcut($value, 0, $maxLength, 'UTF-8');
        }
        return $value;
    }

    public static function validateEmail(mixed $email): string|null
    {
        if (!is_string($email)) {
            return null;
        }
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        return $email;
    }

    public static function validateUrl(mixed $url): string|null
    {
        if (!is_string($url)) {
            return null;
        }
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }
        return $url;
    }
}
