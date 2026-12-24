<?php

namespace PhoneDirectory\Cli;

/**
 * Lo que el usuario escribió después del comando: argumentos sueltos y opciones (--clave=valor o --bandera).
 * La conexión también puede venir del entorno (PHONEDIR_DSN, PHONEDIR_USER, PHONEDIR_PASSWORD): así la clave no
 * queda en el historial del shell ni en `ps`. Una opción de la línea de comandos manda sobre el entorno.
 */
final class Options
{
    use OptionReaders;

    private const DEFAULT_DSN = 'sqlite:phonedirectory.sqlite';

    /** Las que se escriben sin valor. */
    private const FLAGS = ['clear', 'publico'];

    /** Las que llevan valor, de todos los comandos. */
    private const WITH_VALUE = [
        'dsn', 'user', 'password', 'hoy', 'catalog', 'country', 'source', 'language', 'lote', 'type', 'limite', 'desde',
        'name', 'street', 'phone', 'surname-sound', 'sources', 'min-score', 'year', 'evidence', 'year-from', 'year-to',
    ];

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
            $parts = explode('=', substr($token, 2), 2);
            $key = $parts[0];
            $value = $parts[1] ?? true;
            self::assertKnown($key, $value);
            $values[$key] = $value;
        }

        return new self($args, $values);
    }

    /** Una opción mal escrita falla: ignorarla cambiaría el resultado sin avisar (--publco daría la vista del propietario). */
    private static function assertKnown(string $key, string|bool $value): void
    {
        $isFlag = in_array($key, self::FLAGS, true);
        if (!$isFlag && !in_array($key, self::WITH_VALUE, true)) {
            throw new CliError("opción desconocida: --{$key} (ver 'phonedir help')");
        }
        if ($isFlag && $value !== true) {
            throw new CliError("--{$key} no lleva valor");
        }
    }

    public function has(string $key): bool
    {
        return isset($this->values[$key]);
    }
}
