<?php

declare(strict_types=1);

namespace Tests;

use InvalidArgumentException;
use PersonasEspeciales\Exclusion;
use PersonasEspeciales\Motivo;
use PersonasEspeciales\Solicitante;
use PHPUnit\Framework\TestCase;

/** Lo que se exige de lo que entra: ids, personas, motivos y pruebas. */
final class ExclusionValidacionTest extends TestCase
{
    use ConSolicitudes;

    /** @dataProvider camposInvalidos */
    public function testCamposObligatoriosNoPuedenEstarVaciosNiFueraDeRango(string $id, int $persona): void
    {
        $this->expectException(InvalidArgumentException::class);
        Exclusion::solicitar($id, $persona, Solicitante::Apoderado, Motivo::Otro, $this->t0);
    }

    /** @return iterable<string, array{string, int}> */
    public static function camposInvalidos(): iterable
    {
        yield 'id vacío' => ['', 1];
        yield 'id en blanco' => [' ', 1];
        yield 'persona cero' => ['s-1', 0];
        yield 'persona negativa' => ['s-1', -7];
    }

    public function testElIdDeLaPersonaAdmiteTodoElRangoDeUnBigint(): void
    {
        $e = Exclusion::solicitar('s-1', PHP_INT_MAX, Solicitante::Persona, Motivo::Otro, $this->t0);

        self::assertSame(PHP_INT_MAX, $e->personaId());
    }

    /** @dataProvider motivosLibres */
    public function testDesdeRechazaUnMotivoQueNoEstaEnLaLista(string $motivo): void
    {
        // Lo que ya estuviera guardado con texto libre no se reconstruye: la lista es cerrada.
        $this->expectException(InvalidArgumentException::class);
        Exclusion::desde('s-9', 9, 'persona', $motivo, null, 'pendiente', $this->t0, $this->t0);
    }

    /** @return iterable<string, array{string}> */
    public static function motivosLibres(): iterable
    {
        yield 'texto libre' => ['Pide no aparecer.'];
        yield 'dato sensible' => ['es judío'];
        yield 'vacío' => [''];
        yield 'mayúsculas' => ['SEGURIDAD'];
    }

    public function testElMotivoSeGuardaTalCual(): void
    {
        $e = Exclusion::solicitar('s-1', 1, Solicitante::Persona, Motivo::AsociacionConFamiliar, $this->t0);

        self::assertSame(Motivo::AsociacionConFamiliar, $e->motivo());
    }

    public function testElMotivoEsUnaListaCerradaSinCategoriasDePersona(): void
    {
        // Decisión: ningún motivo nombra una religión, un origen ni una organización, y no hay texto libre.
        $valores = array_map(static fn (Motivo $m): string => $m->value, Motivo::cases());

        self::assertSame(['privacidad_personal', 'seguridad', 'asociacion_con_familiar', 'otro'], $valores);
    }

    public function testNoHayCategoriasDePersonaEnElModelo(): void
    {
        // La decisión de la Fase 0: solo quien pide, nunca una etiqueta de la persona.
        $valores = array_map(static fn (Solicitante $s): string => $s->value, Solicitante::cases());

        self::assertSame(['persona', 'familiar_fallecido', 'apoderado'], $valores);
    }

    /** @dataProvider idsInvalidos */
    public function testUnIdConControlesOUtf8InvalidoSeRechaza(string $malo): void
    {
        $this->expectException(InvalidArgumentException::class);
        Exclusion::solicitar($malo, 1, Solicitante::Persona, Motivo::Otro, $this->t0);
    }

    /** @return iterable<string, array{string}> */
    public static function idsInvalidos(): iterable
    {
        yield 'NUL' => ["con\0nul"];
        yield 'salto de línea' => ["uno\ndos"];
        yield 'UTF-8 inválido' => ["\xC3\x28"];
    }

    public function testLaPruebaAdmiteVariasLineasPeroNoNul(): void
    {
        $e = Exclusion::solicitar('s-1', 1, Solicitante::Persona, Motivo::Otro, $this->t0)
            ->verificar("Cédula vista.\nNúmero anotado aparte.", $this->t0);
        self::assertSame("Cédula vista.\nNúmero anotado aparte.", $e->prueba());

        $this->expectException(InvalidArgumentException::class);
        Exclusion::solicitar('s-2', 1, Solicitante::Persona, Motivo::Otro, $this->t0)->verificar("mala\0", $this->t0);
    }
}
