<?php

namespace PhoneDirectory\Cli;

use PhoneDirectory\Privacy;

/**
 * Lo que el usuario escribió después del comando: argumentos sueltos y opciones (--clave=valor o --bandera).
 * La conexión también puede venir del entorno (PHONEDIR_DSN, PHONEDIR_USER, PHONEDIR_PASSWORD): así la clave no
 * queda en el historial del shell ni en `ps`. Una opción de la línea de comandos manda sobre el entorno.
 */
final class Options
{
    private const DEFAULT_DSN = 'sqlite:phonedirectory.sqlite';

    /**
     * @param list<string> $args
     * @param array<string, string|true> $values
     */
    private function __construct(public readonly array $args, private readonly array $values)
    {
    }

    /** @param list<string> $tokens Lo que sigue al comando. */
    public static function parse(array $tokens): self
    {
        $args = [];
        $values = [];
        foreach ($tokens as $token) {
            if (!str_starts_with($token, '--')) {
                $args[] = $token;
                continue;
            }
            $body = substr($token, 2);
            if (str_contains($body, '=')) {
                [$key, $value] = explode('=', $body, 2);
                $values[$key] = $value;
            } else {
                $values[$body] = true;
            }
        }

        return new self($args, $values);
    }

    public function has(string $key): bool
    {
        return isset($this->values[$key]);
    }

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
