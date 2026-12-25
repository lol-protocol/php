<?php

declare(strict_types=1);

namespace App\Repositories\Genealogy;

use App\Repositories\Repository;
use App\Support\Privacidad;

/**
 * The free texts the owner has to read before a visitor may (migration 022, Privacidad\Textos): what waits, what was
 * decided and the decision itself. It is only for the owner's page /0/5/: it reads the real rows.
 */
final class RevisionRepository extends Repository
{
    /** How many texts a page of the queue shows, and how many of the latest decisions. */
    public const POR_PAGINA = 50;

    /** Resource type => its table and its texts, with what each one is called on the page. */
    public const TIPOS = [
        'registro' => ['registros', ['titulo' => 'Título', 'fuente' => 'Referencia', 'url' => 'Enlace']],
        'suceso' => ['sucesos', ['descripcion' => 'Descripción']],
        'coleccion' => ['colecciones', ['descripcion' => 'Descripción']],
        'grupo' => ['grupos', ['origen' => 'Origen', 'descripcion' => 'Descripción']],
    ];

    /** Decision => whether a visitor may read the text from now on. */
    public const DECISIONES = ['publicar' => true, 'reservar' => false];

    /** @return list<array{tipo: string, id: int, textos: array<string, string>, huella: string}> the first ones that wait */
    public function pendientes(): array
    {
        $filas = [];
        foreach (array_keys(self::TIPOS) as $tipo) {
            $faltan = self::POR_PAGINA - count($filas);
            if ($faltan > 0) {
                array_push($filas, ...array_map(self::presentar($tipo), $this->db->fetchAll(
                    self::leer($tipo) . ' WHERE ' . self::espera($tipo) . ' ORDER BY t.id' . self::page($faltan)
                )));
            }
        }

        return $filas;
    }

    public function cuantasEsperan(): int
    {
        return array_sum(array_map(
            fn(string $tipo): int => (int)$this->db->fetchValue('SELECT COUNT(*) FROM ' . self::TIPOS[$tipo][0] . ' t WHERE ' . self::espera($tipo)),
            array_keys(self::TIPOS)
        ));
    }

    /** @return list<array{tipo: string, id: int, publico: bool, revisado_en: string}> the latest decisions still in force */
    public function decididas(): array
    {
        $partes = array_map(
            static fn(string $tipo): string => "SELECT '{$tipo}' AS tipo, t.id, t.revisado_publico AS publico, t.revisado_en FROM " . self::TIPOS[$tipo][0]
                . ' t WHERE ' . Privacidad::sqlRevisado('t') . ' AND ' . self::tieneTexto($tipo),
            array_keys(self::TIPOS)
        );

        return array_map(static fn(array $f): array => [
            'tipo' => (string)$f['tipo'], 'id' => (int)$f['id'], 'publico' => (bool)$f['publico'], 'revisado_en' => (string)$f['revisado_en'],
        ], $this->db->fetchAll('SELECT * FROM (' . implode(' UNION ALL ', $partes) . ') d ORDER BY revisado_en DESC, tipo, id' . self::page(self::POR_PAGINA)));
    }

    /**
     * Records the decision about the texts of a row, if they are still the ones the owner read: $huella is the one of
     * pendientes(). False when they changed in between, or there is no such row.
     */
    public function decidir(string $tipo, int $id, string $huella, string $decision): bool
    {
        return $this->db->transaction(function () use ($tipo, $id, $huella, $decision): bool {
            $fila = $this->db->fetchOne(self::leer($tipo) . ' WHERE t.id = ?', [$id]);
            if ($fila === null || !hash_equals(self::presentar($tipo)($fila)['huella'], $huella)) {
                return false;
            }

            return $this->db->execute('UPDATE ' . self::TIPOS[$tipo][0] . ' SET revisado_en = CURRENT_TIMESTAMP, revisado_publico = '
                . (self::DECISIONES[$decision] ? 'TRUE' : 'FALSE') . ' WHERE id = ?', [$id]) === 1;
        });
    }

    /** Takes a decision back: the text is hidden and waits again. */
    public function reabrir(string $tipo, int $id): bool
    {
        return $this->db->execute('UPDATE ' . self::TIPOS[$tipo][0] . ' SET revisado_en = NULL, revisado_publico = FALSE WHERE id = ?', [$id]) === 1;
    }

    private static function leer(string $tipo): string
    {
        [$tabla, $columnas] = self::TIPOS[$tipo];

        return 'SELECT t.id, t.' . implode(', t.', array_keys($columnas)) . " FROM {$tabla} t";
    }

    /** SQL boolean: the row t has a text nobody has read as it is now. */
    private static function espera(string $tipo): string
    {
        return self::tieneTexto($tipo) . ' AND NOT ' . Privacidad::sqlRevisado('t');
    }

    /** SQL boolean: the row t has something to read. A registro always does: all of it is hidden until it is published. */
    private static function tieneTexto(string $tipo): string
    {
        return $tipo === 'registro' ? 'TRUE' : '(' . implode(' OR ', array_map(
            static fn(string $columna): string => "COALESCE(t.{$columna}, '') <> ''",
            array_keys(self::TIPOS[$tipo][1])
        )) . ')';
    }

    /** @return \Closure(array<string, mixed>): array{tipo: string, id: int, textos: array<string, string>, huella: string} */
    private static function presentar(string $tipo): \Closure
    {
        return static function (array $fila) use ($tipo): array {
            $textos = [];
            foreach (self::TIPOS[$tipo][1] as $columna => $etiqueta) {
                if ((string)$fila[$columna] !== '') {
                    $textos[$etiqueta] = (string)$fila[$columna];
                }
            }

            return ['tipo' => $tipo, 'id' => (int)$fila['id'], 'textos' => $textos, 'huella' => substr(hash('sha256', serialize($textos)), 0, 16)];
        };
    }
}
