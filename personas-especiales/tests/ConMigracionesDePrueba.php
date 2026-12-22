<?php

declare(strict_types=1);

namespace Tests;

use PersonasEspeciales\Migrador;

/** Lo común de las pruebas del migrador: una carpeta temporal de migraciones y un migrador sobre ella. */
trait ConMigracionesDePrueba
{
    use ConBaseLimpia;
    use ConCarpetaTemporal;

    private string $carpeta;

    protected function setUp(): void
    {
        $this->carpeta = $this->carpetaTemporal('pe-migraciones-');
    }

    protected function tearDown(): void
    {
        $this->pdo->exec('DROP TABLE IF EXISTS pe_prueba_a, pe_prueba_b');
    }

    /** Escribe una migración de prueba en la carpeta temporal. */
    private function migracion(string $nombre, string $sql): void
    {
        file_put_contents($this->carpeta . '/' . $nombre, $sql);
    }

    /** Un migrador sobre la carpeta temporal. */
    private function migrador(): Migrador
    {
        return new Migrador($this->pdo, $this->carpeta);
    }

    /** ¿Está libre el candado del migrador? (Lo mira desde otra conexión.) */
    private function candadoLibre(): bool
    {
        $otra = $this->abrir();
        $consulta = $otra->query('SELECT pg_try_advisory_lock(' . Migrador::CLAVE_CANDADO . ')');
        $libre = $consulta !== false && $consulta->fetchColumn() === true;
        if ($libre) {
            $otra->query('SELECT pg_advisory_unlock(' . Migrador::CLAVE_CANDADO . ')');
        }

        return $libre;
    }
}
