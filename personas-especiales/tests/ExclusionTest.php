<?php

declare(strict_types=1);

namespace Tests;

use DomainException;
use InvalidArgumentException;
use PersonasEspeciales\Estado;
use PersonasEspeciales\Exclusion;
use PersonasEspeciales\Motivo;
use PersonasEspeciales\RazonRechazo;
use PersonasEspeciales\Solicitante;
use PHPUnit\Framework\TestCase;

final class ExclusionTest extends TestCase
{
    use ConSolicitudes;


    public function testSolicitarQuedaPendienteSinPrueba(): void
    {
        $e = $this->pendiente();

        self::assertSame(Estado::Pendiente, $e->estado());
        self::assertNull($e->prueba());
        self::assertFalse($e->estaActiva());
        self::assertSame(Solicitante::Persona, $e->solicitante());
    }

    public function testVerificarActivaConPrueba(): void
    {
        $t1 = $this->t0->modify('+1 day');
        $e = $this->pendiente()->verificar('Cédula presentada en la oficina.', $t1);

        self::assertSame(Estado::Activa, $e->estado());
        self::assertTrue($e->estaActiva());
        self::assertSame('Cédula presentada en la oficina.', $e->prueba());
        self::assertEquals($t1, $e->cambiadaEn());
        self::assertEquals($this->t0, $e->creadaEn());
    }

    public function testVerificarSinPruebaVacia(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->pendiente()->verificar('   ', $this->t0);
    }

    public function testRechazarGuardaLaRazonYNoActiva(): void
    {
        $e = $this->pendiente()->rechazar(RazonRechazo::SinPruebaSuficiente, $this->t0);

        self::assertSame(Estado::Rechazada, $e->estado());
        self::assertFalse($e->estaActiva());
        self::assertSame(RazonRechazo::SinPruebaSuficiente, $e->razon());
        self::assertNull($e->prueba(), 'La razón de un rechazo no es una prueba.');
    }

    public function testRevocarSoloDesdeActiva(): void
    {
        $activa = $this->pendiente()->verificar('Acta de defunción.', $this->t0);
        $revocada = $activa->revocar($this->t0->modify('+5 days'));

        self::assertSame(Estado::Revocada, $revocada->estado());
        self::assertFalse($revocada->estaActiva());
        self::assertSame('Acta de defunción.', $revocada->prueba());

        $this->expectException(DomainException::class);
        $this->pendiente()->revocar($this->t0);
    }

    public function testEstadosFinalesNoCambian(): void
    {
        $rechazada = $this->pendiente()->rechazar(RazonRechazo::NoCorresponde, $this->t0);

        $this->expectException(DomainException::class);
        $rechazada->verificar('Otra prueba.', $this->t0);
    }

    public function testNoSePuedeRechazarUnaActiva(): void
    {
        $activa = $this->pendiente()->verificar('Prueba.', $this->t0);

        $this->expectException(DomainException::class);
        $activa->rechazar(RazonRechazo::Otra, $this->t0);
    }

    public function testInmutable(): void
    {
        $original = $this->pendiente();
        $original->verificar('Prueba.', $this->t0->modify('+1 day'));

        self::assertSame(Estado::Pendiente, $original->estado());
    }

    public function testNoVuelveAtrasEnElTiempo(): void
    {
        $e = $this->pendiente()->verificar('Prueba.', $this->t0->modify('+1 day'));

        $this->expectException(InvalidArgumentException::class);
        $e->revocar($this->t0);
    }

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

    public function testDesdeReconstruyeUnaActiva(): void
    {
        $e = Exclusion::desde(
            's-9', 9, 'familiar_fallecido', 'seguridad', 'Acta.', 'activa',
            $this->t0, $this->t0->modify('+1 day'),
        );

        self::assertSame(Estado::Activa, $e->estado());
        self::assertSame(Solicitante::FamiliarFallecido, $e->solicitante());
    }

    public function testDesdeRechazaActivaSinPrueba(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Exclusion::desde('s-9', 9, 'persona', 'privacidad_personal', null, 'activa', $this->t0, $this->t0);
    }

    public function testDesdeRechazaSolicitanteDesconocido(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Exclusion::desde('s-9', 9, 'religion', 'privacidad_personal', null, 'pendiente', $this->t0, $this->t0);
    }

    public function testDesdeRechazaEstadoDesconocido(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Exclusion::desde('s-9', 9, 'persona', 'privacidad_personal', null, 'borrada', $this->t0, $this->t0);
    }

    public function testDesdeRechazaCambioAnteriorAlAlta(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Exclusion::desde('s-9', 9, 'persona', 'privacidad_personal', null, 'pendiente', $this->t0, $this->t0->modify('-1 day'));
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

    /** @dataProvider razonesLibres */
    public function testDesdeRechazaUnaRazonQueNoEsDeLaListaCerrada(string $razon): void
    {
        // Lo que ya estuviera guardado como texto libre no se reconstruye: la lista es cerrada.
        $this->expectException(InvalidArgumentException::class);
        Exclusion::desde('s-9', 9, 'persona', 'otro', null, 'rechazada', $this->t0, $this->t0, $razon);
    }

    /** @return iterable<string, array{string}> */
    public static function razonesLibres(): iterable
    {
        yield 'texto libre' => ['No es de esa religión.'];
        yield 'vacía' => [''];
        yield 'otra capitalización' => ['OTRA'];
    }

    public function testCadaRazonDeRechazoSeGuardaTalCual(): void
    {
        foreach (RazonRechazo::cases() as $razon) {
            self::assertSame($razon, $this->pendiente()->rechazar($razon, $this->t0)->razon());
        }
    }

    /** @dataProvider combinacionesIncoherentes */
    public function testDesdeRechazaUnEstadoQueNoTieneLoQueLeCorresponde(string $estado, ?string $prueba, ?string $razon): void
    {
        $this->expectException(InvalidArgumentException::class);
        Exclusion::desde('s-9', 9, 'persona', 'otro', $prueba, $estado, $this->t0, $this->t0, $razon);
    }

    /** @return iterable<string, array{string, ?string, ?string}> */
    public static function combinacionesIncoherentes(): iterable
    {
        yield 'pendiente con prueba' => ['pendiente', 'una prueba', null];
        yield 'pendiente con razón' => ['pendiente', null, 'otra'];
        yield 'activa sin prueba' => ['activa', null, null];
        yield 'activa con razón' => ['activa', 'una prueba', 'otra'];
        yield 'revocada sin prueba' => ['revocada', null, null];
        yield 'revocada con razón' => ['revocada', 'una prueba', 'otra'];
        yield 'rechazada sin razón' => ['rechazada', null, null];
        yield 'rechazada con prueba' => ['rechazada', 'una prueba', null];
        yield 'rechazada con prueba y razón' => ['rechazada', 'una prueba', 'otra'];
    }

    /** @dataProvider combinacionesCoherentes */
    public function testDesdeAceptaCadaEstadoConLoQueLeCorresponde(string $estado, ?string $prueba, ?string $razon): void
    {
        $e = Exclusion::desde('s-9', 9, 'persona', 'otro', $prueba, $estado, $this->t0, $this->t0, $razon);

        self::assertSame($estado, $e->estado()->value);
        self::assertSame($prueba, $e->prueba());
        self::assertSame($razon, $e->razon()?->value);
    }

    /** @return iterable<string, array{string, ?string, ?string}> */
    public static function combinacionesCoherentes(): iterable
    {
        yield 'pendiente' => ['pendiente', null, null];
        yield 'activa' => ['activa', 'una prueba', null];
        yield 'revocada' => ['revocada', 'una prueba', null];
        yield 'rechazada' => ['rechazada', null, 'otra'];
    }

    public function testCadaTransicionDejaElEstadoCoherente(): void
    {
        $activa = $this->pendiente()->verificar('Cédula.', $this->t0);
        $revocada = $activa->revocar($this->t0->modify('+1 day'));
        $rechazada = $this->pendiente()->rechazar(RazonRechazo::NoCorresponde, $this->t0);

        self::assertSame(['Cédula.', null], [$activa->prueba(), $activa->razon()]);
        self::assertSame(['Cédula.', null], [$revocada->prueba(), $revocada->razon()], 'Revocar conserva la prueba.');
        self::assertSame([null, RazonRechazo::NoCorresponde], [$rechazada->prueba(), $rechazada->razon()]);
        self::assertSame([null, null], [$this->pendiente()->prueba(), $this->pendiente()->razon()]);
    }

    public function testConLoQueCambiaDeCopiaSoloLoQueUnaTransicionCambia(): void
    {
        $guardada = $this->pendiente('s-1', 1, Motivo::Seguridad, Solicitante::Persona);
        // Otra solicitud distinta en todo, ya verificada: de ella solo debe tomarse lo que cambia una transición.
        $otra = Exclusion::solicitar('s-OTRA', 99, Solicitante::Apoderado, Motivo::Otro, $this->t0->modify('-3 days'))
            ->verificar('Cédula.', $this->t0->modify('+1 day'));

        $resultado = $guardada->conLoQueCambiaDe($otra);

        self::assertSame(['s-1', 1, Solicitante::Persona, Motivo::Seguridad], [$resultado->id(), $resultado->personaId(), $resultado->solicitante(), $resultado->motivo()]);
        self::assertEquals($guardada->creadaEn(), $resultado->creadaEn(), 'La fecha de alta no cambia.');
        self::assertSame([Estado::Activa, 'Cédula.', null], [$resultado->estado(), $resultado->prueba(), $resultado->razon()]);
        self::assertEquals($otra->cambiadaEn(), $resultado->cambiadaEn());
    }
}
