<?php

declare(strict_types=1);

namespace Tests;

use DomainException;
use PersonasEspeciales\Estado;
use PersonasEspeciales\Exclusion;
use PersonasEspeciales\Motivo;
use PersonasEspeciales\RazonRechazo;
use PersonasEspeciales\RegistroEnMemoria;
use PersonasEspeciales\RegistroExclusiones;
use PHPUnit\Framework\TestCase;

/** El registro en memoria tiene que comportarse como el de PDO (insertar y actualizar con las mismas reglas). */
final class RegistroEnMemoriaTest extends TestCase
{
    use ConSolicitudes;
    use ConUnaAbiertaPorPersona;

    private function registroParaUnaAbierta(): RegistroExclusiones
    {
        return new RegistroEnMemoria();
    }


    public function testInsertarRechazaUnIdRepetido(): void
    {
        $registro = new RegistroEnMemoria();
        $registro->insertar($this->pendiente('s-1', 1, Motivo::Seguridad));

        try {
            $registro->insertar($this->pendiente('s-1', 99));
            self::fail('Debía fallar.');
        } catch (DomainException) {
            // esperado
        }

        self::assertSame(1, $registro->porId('s-1')?->personaId());
    }

    public function testActualizarFallaSiCambioElEstadoOSiNoExiste(): void
    {
        $registro = new RegistroEnMemoria();
        $pendiente = $this->pendiente();
        $registro->insertar($pendiente);
        $registro->actualizar($pendiente->verificar('Cédula.', $this->t0), Estado::Pendiente);

        try {
            $registro->actualizar($pendiente->rechazar(RazonRechazo::NoCorresponde, $this->t0), Estado::Pendiente);
            self::fail('Debía fallar por el estado.');
        } catch (DomainException) {
            // esperado
        }

        $this->expectException(DomainException::class);
        $registro->actualizar(
            $this->pendiente('fantasma', 9)->verificar('x', $this->t0),
            Estado::Pendiente,
        );
    }

    public function testActualizarSoloCambiaLoQueUnaTransicionCambia(): void
    {
        $registro = new RegistroEnMemoria();
        $registro->insertar($this->pendiente('s-1', 1, Motivo::Seguridad));

        $registro->actualizar(
            Exclusion::desde('s-1', 99, 'apoderado', 'otro', 'Cédula.', 'activa', $this->t0->modify('-5 days'), $this->t0->modify('+1 day')),
            Estado::Pendiente,
        );

        $guardada = $registro->porId('s-1');
        self::assertSame(1, $guardada?->personaId());
        self::assertSame(Motivo::Seguridad, $guardada->motivo());
        self::assertEquals($this->t0, $guardada->creadaEn());
        self::assertSame(Estado::Activa, $guardada->estado());
    }

    public function testElRechazoGuardaLaRazonYNoLaPrueba(): void
    {
        $registro = new RegistroEnMemoria();
        $pendiente = $this->pendiente();
        $registro->insertar($pendiente);

        $registro->actualizar($pendiente->rechazar(RazonRechazo::NoCorresponde, $this->t0), Estado::Pendiente);

        $guardada = $registro->porId('s-1');
        self::assertSame(RazonRechazo::NoCorresponde, $guardada?->razon());
        self::assertNull($guardada->prueba());
    }
}
