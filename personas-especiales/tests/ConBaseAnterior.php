<?php

declare(strict_types=1);

namespace Tests;

use PersonasEspeciales\Migrador;

/**
 * Para las pruebas de una migración que cambia datos que ya existen: deja la base tal como estaba antes de ella,
 * con solo las migraciones que se le piden, copiadas de las reales. Quien lo usa aplica después la migración
 * nueva (una prueba con la base vacía no ejercita lo que mueve).
 */
trait ConBaseAnterior
{
    use ConBaseLimpia;
    use ConCarpetaTemporal;

    /**
     * @param list<string> $migraciones nombres de archivo, p. ej. `001_exclusion.sql`
     * @return string la carpeta con esas migraciones, por si la prueba le copia después la nueva
     */
    private function prepararBaseAnterior(array $migraciones): string
    {
        $this->pdo->exec('DROP TABLE IF EXISTS exclusion_evento, exclusion, schema_migraciones CASCADE');
        $this->pdo->exec('DROP FUNCTION IF EXISTS exclusion_evento_solo_agrega() CASCADE');

        $carpeta = $this->carpetaTemporal('pe-anterior-');
        foreach ($migraciones as $nombre) {
            copy(__DIR__ . '/../database/migraciones/' . $nombre, $carpeta . '/' . $nombre);
        }
        (new Migrador($this->pdo, $carpeta))->aplicar();

        return $carpeta;
    }
}
