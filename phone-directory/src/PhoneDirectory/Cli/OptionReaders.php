<?php

namespace PhoneDirectory\Cli;

use PhoneDirectory\Privacy;

/**
 * Lo que se lee de las opciones ya separadas: un texto, un entero, la conexión y la vista de privacidad. Lo usa
 * Options, que aporta `$values` y el DSN por omisión.
 */
trait OptionReaders
{
    /** El valor de una opción; una bandera sin valor (`--dsn`) cuenta como ausente. */
    public function get(string $key, ?string $default = null): ?string
    {
        $value = $this->values[$key] ?? null;
        $value = $value === true ? null : $value;

        if ($value === null && in_array($key, ['dsn', 'user', 'password'], true)) {
            $fromEnvironment = getenv('PHONEDIR_' . strtoupper($key));
            $value = $fromEnvironment !== false && $fromEnvironment !== '' ? $fromEnvironment : null;
        }

        return $value ?? $default;
    }

    /** Un entero (con signo opcional); null si la opción no está; error si no es un número. */
    public function integer(string $key, ?int $default = null): ?int
    {
        $raw = $this->get($key);
        if ($raw === null) {
            return $default;
        }
        if (preg_match('/^-?\d+\z/', $raw) !== 1) {
            throw new CliError("--{$key} tiene que ser un número entero, no \"{$raw}\"");
        }

        return (int) $raw;
    }

    /** @return array{0: string, 1: ?string, 2: ?string} DSN, usuario y clave. */
    public function connection(): array
    {
        return [$this->get('dsn', self::DEFAULT_DSN) ?? self::DEFAULT_DSN, $this->get('user'), $this->get('password')];
    }

    /**
     * Quién pregunta. El CLI es de quien tiene la base, así que ve todo salvo que --publico pida la vista del
     * visitante (ver Privacy).
     */
    public function privacy(): Privacy
    {
        if (!$this->has('publico')) {
            return Privacy::forOwner();
        }

        $hoy = $this->get('hoy');
        if ($hoy === null) {
            return Privacy::forVisitors();
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $hoy);
        if ($date === false || $date->format('Y-m-d') !== $hoy) {
            throw new CliError("--hoy debe ser una fecha AAAA-MM-DD, no \"{$hoy}\"");
        }

        return Privacy::forVisitors($date);
    }
}
