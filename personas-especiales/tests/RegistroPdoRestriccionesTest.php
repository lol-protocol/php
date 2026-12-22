<?php

declare(strict_types=1);

namespace Tests;

use PDO;
use PersonasEspeciales\Estado;
use PersonasEspeciales\RazonRechazo;
use PHPUnit\Framework\TestCase;

/** Corre contra PostgreSQL de verdad (ver PostgresDePrueba). */
/** Lo que la base rechaza por su cuenta: motivos, razones y estados fuera de la lista cerrada. */
final class RegistroPdoRestriccionesTest extends TestCase
{
    use ConRegistroPdo;

    public function testLaBaseRechazaUnMotivoDeTextoLibre(): void
    {
        // La lista cerrada vale también en la base: aunque otro código escriba directo, no entra texto libre.
        try {
            $this->insertarCruda(['id' => 'x', 'persona_id' => 5, 'motivo' => 'es judío', 'estado' => 'pendiente']);
            self::fail('La base aceptó un motivo de texto libre.');
        } catch (\PDOException $e) {
            self::assertStringContainsString('motivo', $e->getMessage());
        }
        $this->insertarCruda(['id' => 'x', 'persona_id' => 5, 'motivo' => 'seguridad', 'estado' => 'pendiente']); // uno de la lista sí entra
        $this->addToAssertionCount(1);
    }

    public function testLaRazonDeUnRechazoVaEnSuColumnaYNoEnLaPrueba(): void
    {
        $pendiente = $this->pendiente();
        $this->registro->insertar($pendiente);
        $this->registro->actualizar($pendiente->rechazar(RazonRechazo::Duplicada, $this->t0), Estado::Pendiente);

        $leida = $this->registro->porId('s-1');

        self::assertSame(Estado::Rechazada, $leida?->estado());
        self::assertSame(RazonRechazo::Duplicada, $leida->razon());
        self::assertNull($leida->prueba());
        $fila = $this->pdo->query("SELECT prueba, razon FROM exclusion WHERE id = 's-1'")?->fetch(PDO::FETCH_ASSOC);
        self::assertSame(['prueba' => null, 'razon' => 'duplicada'], $fila);
    }

    public function testLaBaseRechazaUnaRazonDeTextoLibre(): void
    {
        // Igual que el motivo: la lista cerrada vale también en la base, aunque otro código escriba directo.
        try {
            $this->insertarCruda(['id' => 'x', 'persona_id' => 5, 'razon' => 'No es de esa religión.', 'estado' => 'rechazada']);
            self::fail('La base aceptó una razón de texto libre.');
        } catch (\PDOException $e) {
            self::assertStringContainsString('exclusion_razon_cerrada', $e->getMessage());
        }
        $this->insertarCruda(['id' => 'x', 'persona_id' => 5, 'razon' => 'otra', 'estado' => 'rechazada']); // una de la lista sí entra
        $this->addToAssertionCount(1);
    }

    /** @dataProvider filasIncoherentes */
    public function testLaBaseRechazaUnEstadoSinLoQueLeCorresponde(string $estado, ?string $prueba, ?string $razon): void
    {
        try {
            $this->insertarCruda(['id' => 'x', 'persona_id' => 5, 'prueba' => $prueba, 'razon' => $razon, 'estado' => $estado]);
            self::fail('La base aceptó una fila incoherente.');
        } catch (\PDOException $e) {
            self::assertStringContainsString('exclusion_estado_coherente', $e->getMessage());
        }
    }

    /** @return iterable<string, array{string, ?string, ?string}> */
    public static function filasIncoherentes(): iterable
    {
        yield 'pendiente con prueba' => ['pendiente', 'p', null];
        yield 'pendiente con razón' => ['pendiente', null, 'otra'];
        yield 'activa con razón' => ['activa', 'p', 'otra'];
        yield 'revocada sin prueba' => ['revocada', null, null];
        yield 'rechazada con prueba' => ['rechazada', 'p', null];
        yield 'rechazada sin razón' => ['rechazada', null, null];
    }
}
