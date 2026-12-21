<?php

declare(strict_types=1);

namespace Tests;

use PDO;
use PDOException;
use PersonasEspeciales\Migrador;
use PHPUnit\Framework\TestCase;

/**
 * La migración 004 cambia datos que ya existen: las razones de rechazo escritas a mano pasan a la lista cerrada
 * y `persona_id` pasa de texto a BIGINT. Una prueba con la base vacía no la ejercita; esta parte de una base con
 * la forma anterior (migraciones 001 a 003) y con filas dentro.
 */
final class Migracion004Test extends TestCase
{
    use ConBaseAnterior;

    private const NUEVA = '004_razon_cerrada_y_persona_numerica.sql';

    protected function setUp(): void
    {
        $this->prepararBaseAnterior(['001_exclusion.sql', '002_exclusion_evento.sql', '003_razon_del_rechazo.sql']);
    }

    private function insertarComoAntes(string $id, string $persona, string $estado, ?string $prueba, ?string $razon): void
    {
        $this->insertarCruda(['id' => $id, 'persona_id' => $persona, 'prueba' => $prueba, 'razon' => $razon, 'estado' => $estado]);
    }

    /** @return list<string> */
    private function aplicar(): array
    {
        return (new Migrador($this->pdo, __DIR__ . '/../database/migraciones'))->aplicar();
    }

    private function tipoDePersonaId(): string
    {
        $tipo = $this->pdo->query("SELECT data_type FROM information_schema.columns WHERE table_name = 'exclusion' AND column_name = 'persona_id'")?->fetchColumn();

        return is_string($tipo) ? $tipo : '';
    }

    public function testLasRazonesLibresPasanALaListaCerradaYLasDeLaListaSeConservan(): void
    {
        $this->insertarComoAntes('a', '1000000001', 'pendiente', null, null);
        $this->insertarComoAntes('b', '1000000002', 'activa', 'Cédula.', null);
        $this->insertarComoAntes('c', '1000000003', 'rechazada', null, 'No es de esa religión, lo dijo su prima.');
        $this->insertarComoAntes('d', '1000000004', 'rechazada', null, 'duplicada');

        self::assertSame([self::NUEVA, '005_una_solicitud_abierta.sql'], $this->aplicar(), 'Aplica la 004 y lo que viene después: las tres primeras no cambiaron.');

        $filas = $this->pdo->query('SELECT id, persona_id, razon FROM exclusion ORDER BY id')?->fetchAll(PDO::FETCH_ASSOC);
        self::assertSame([
            ['id' => 'a', 'persona_id' => 1000000001, 'razon' => null],
            ['id' => 'b', 'persona_id' => 1000000002, 'razon' => null],
            ['id' => 'c', 'persona_id' => 1000000003, 'razon' => 'otra'],
            ['id' => 'd', 'persona_id' => 1000000004, 'razon' => 'duplicada'],
        ], $filas);
        self::assertSame('bigint', $this->tipoDePersonaId());
    }

    public function testElTextoLibreYaNoEntraYElIdDePersonaDebeSerPositivo(): void
    {
        $this->aplicar();

        foreach ([
            'razón libre' => ['exclusion_razon_cerrada', ['persona_id' => 5, 'razon' => 'texto libre', 'estado' => 'rechazada']],
            'persona cero' => ['exclusion_persona_id_positivo', ['persona_id' => 0, 'estado' => 'pendiente']],
        ] as $caso => [$regla, $campos]) {
            try {
                $this->insertarCruda(['id' => 'x'] + $campos);
                self::fail("{$caso}: debía rechazarse.");
            } catch (PDOException $e) {
                self::assertStringContainsString($regla, $e->getMessage(), $caso);
            }
        }
    }

    public function testElIndiceDeLasActivasSobreviveAlCambioDeTipo(): void
    {
        $this->aplicar();

        $definicion = $this->pdo->query("SELECT indexdef FROM pg_indexes WHERE indexname = 'exclusion_persona_activa'")?->fetchColumn();
        self::assertIsString($definicion);
        self::assertStringContainsString("WHERE (estado = 'activa'::text)", $definicion);
    }

    public function testSiUnaPersonaNoEsNumericaLaMigracionFallaEnteraYNoDejaNadaAMedias(): void
    {
        $this->insertarComoAntes('x', 'no-es-un-numero', 'pendiente', null, null);

        try {
            $this->aplicar();
            self::fail('Debía fallar.');
        } catch (PDOException $e) {
            self::assertStringContainsString('bigint', $e->getMessage());
        }

        self::assertSame('text', $this->tipoDePersonaId(), 'El tipo no debe quedar a medias.');
        $anotada = $this->pdo->query("SELECT count(*) FROM schema_migraciones WHERE nombre = '" . self::NUEVA . "'")?->fetchColumn();
        self::assertSame(0, (int) $anotada);
    }
}
