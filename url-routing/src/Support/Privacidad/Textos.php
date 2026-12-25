<?php

declare(strict_types=1);

namespace App\Support\Privacidad;

use App\Support\Datos\Identificador;

/**
 * The free texts nobody has read yet are not shown: a title or a description may name someone who lives, or say what
 * should not be said of someone who died (migration 022; the owner reads them at /0/5/, see RevisionRepository).
 *
 * Part of App\Support\Privacidad (see its docblock for the rules): it only holds the methods, and reads the
 * same $ocultaVivas of the class that uses it.
 */
trait Textos
{
    /**
     * SQL boolean: the owner read the texts of the row aliased $q (of registros, sucesos, colecciones or grupos) as they
     * are now. A change made after that, or in the same instant, has not been read. Never NULL.
     */
    public static function sqlRevisado(string $q): string
    {
        Identificador::alias($q);

        return "({$q}.revisado_en IS NOT NULL AND ({$q}.actualizado_en IS NULL OR {$q}.actualizado_en < {$q}.revisado_en))";
    }

    /** SQL boolean: this request may read the texts of the row aliased $q: she is the owner, or the owner published them. */
    public function sqlTextoVisible(string $q): string
    {
        return $this->ocultaVivas ? "({$q}.revisado_publico AND " . self::sqlRevisado($q) . ')' : 'TRUE';
    }

    /** The text column $columna of the row aliased $q, NULL when this request may not read it. */
    public function sqlTexto(string $q, string $columna): string
    {
        Identificador::alias($q);
        Identificador::palabra($columna, 'columna de texto');

        return $this->ocultaVivas ? "CASE WHEN {$this->sqlTextoVisible($q)} THEN {$q}.{$columna} END" : "{$q}.{$columna}";
    }
}
