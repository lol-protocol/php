<?php

declare(strict_types=1);

namespace App\Support\Operacion\Copias;

/** Restores a copy for real and counts the rows of every table. */
final class Verificacion
{
    /**
     * @param array<string, string> $entornoPg PGHOST, PGPORT, PGUSER, PGPASSWORD... for the scratch database
     * @return array<string, int> rows per table
     * @throws \RuntimeException when the copy cannot be restored or has no tables at all
     */
    public static function contar(string $archivo, ?string $identidad, array $entornoPg): array
    {
        if (!is_file($archivo) || preg_match(Archivos::NOMBRE, basename($archivo)) !== 1) {
            throw new \RuntimeException("«{$archivo}» no es una copia (se llama sitio-AAAA-MM-DD.dump|sqlite[.age]).");
        }
        $plano = $archivo;
        $temporal = null;
        $viejoUmask = umask(0077);
        try {
            if (str_ends_with($archivo, '.age')) {
                $plano = $temporal = Cifrado::descifrar($archivo, $identidad);
            }
            $tablas = str_contains(basename($archivo), '.sqlite') ? CopiaSqlite::contar($plano) : CopiaPostgres::contar($plano, $entornoPg);
        } finally {
            umask($viejoUmask);
            if ($temporal !== null) {
                @unlink($temporal);
            }
        }
        if ($tablas === []) {
            throw new \RuntimeException('La copia se abre pero no tiene ninguna tabla.');
        }

        return $tablas;
    }
}
