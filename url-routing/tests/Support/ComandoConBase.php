<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Datos\Database;
use App\Support\Datos\Migrator;

/** Un comando de bin/ contra una base SQLite de genealogía propia de cada prueba, migrada y vacía, que se borra al terminar. */
trait ComandoConBase
{
    use ComandoDePrueba;

    protected string $archivo;
    protected Database $db;

    /** Va en setUp(). $prefijo es el del archivo temporal. */
    protected function crearBase(string $prefijo): void
    {
        $this->archivo = tempnam(sys_get_temp_dir(), $prefijo) . '.sqlite';
        $this->db = new Database('sqlite:' . $this->archivo);
        (new Migrator($this->db, dirname(__DIR__, 2) . '/database/genealogy', 'genealogy'))->migrate();
    }

    protected function tearDown(): void
    {
        self::borrarBase($this->archivo);
    }

    /** Borra el archivo, lo que SQLite deja a su lado y el nombre sin «.sqlite» que creó tempnam(). */
    protected static function borrarBase(string $archivo): void
    {
        foreach ([$archivo, $archivo . '-wal', $archivo . '-shm', substr($archivo, 0, -7)] as $f) {
            @unlink($f);
        }
    }

    /**
     * @param list<string> $args
     * @param array<string, string> $env
     * @param list<string> $php options for the php binary itself (-d ...)
     * @return array{0: int, 1: string, 2: string} exit code, stdout, stderr
     */
    protected function ejecutarConBase(string $script, array $args, array $env = [], array $php = []): array
    {
        return $this->ejecutarComando($script, $args, $env + ['DB_DSN_GENEALOGY' => 'sqlite:' . $this->archivo], $php);
    }
}
