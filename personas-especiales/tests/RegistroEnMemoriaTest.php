<?php

declare(strict_types=1);

namespace Tests;

use DomainException;
use PersonasEspeciales\Estado;
use PersonasEspeciales\Exclusion;
use PersonasEspeciales\Motivo;
use PersonasEspeciales\RegistroEnMemoria;
use PHPUnit\Framework\TestCase;

/** El registro en memoria tiene que comportarse como el de PDO (insertar y actualizar con las mismas reglas). */
final class RegistroEnMemoriaTest extends TestCase
{
    use ConSolicitudes;


    public function testInsertarRechazaUnIdRepetido(): void
    {
        $registro = new RegistroEnMemoria();
        $registro->insertar($this->pendiente('s-1', 'p-1', Motivo::Seguridad));

        try {
            $registro->insertar($this->pendiente('s-1', 'p-OTRA'));
            self::fail('Debía fallar.');
        } catch (DomainException) {
            // esperado
        }

        self::assertSame('p-1', $registro->porId('s-1')?->personaId());
    }

    public function testActualizarFallaSiCambioElEstadoOSiNoExiste(): void
    {
        $registro = new RegistroEnMemoria();
        $pendiente = $this->pendiente();
        $registro->insertar($pendiente);
        $registro->actualizar($pendiente->verificar('Cédula.', $this->t0), Estado::Pendiente);

        try {
            $registro->actualizar($pendiente->rechazar('No corresponde.', $this->t0), Estado::Pendiente);
            self::fail('Debía fallar por el estado.');
        } catch (DomainException) {
            // esperado
        }

        $this->expectException(DomainException::class);
        $registro->actualizar(
            $this->pendiente('fantasma', 'p-9')->verificar('x', $this->t0),
            Estado::Pendiente,
        );
    }

    public function testActualizarSoloCambiaLoQueUnaTransicionCambia(): void
    {
        $registro = new RegistroEnMemoria();
        $registro->insertar($this->pendiente('s-1', 'p-1', Motivo::Seguridad));

        $registro->actualizar(
            Exclusion::desde('s-1', 'p-OTRA', 'apoderado', 'otro', 'Cédula.', 'activa', $this->t0->modify('-5 days'), $this->t0->modify('+1 day')),
            Estado::Pendiente,
        );

        $guardada = $registro->porId('s-1');
        self::assertSame('p-1', $guardada?->personaId());
        self::assertSame(Motivo::Seguridad, $guardada->motivo());
        self::assertEquals($this->t0, $guardada->creadaEn());
        self::assertSame(Estado::Activa, $guardada->estado());
    }

    public function testElRechazoGuardaLaRazonYNoLaPrueba(): void
    {
        $registro = new RegistroEnMemoria();
        $pendiente = $this->pendiente();
        $registro->insertar($pendiente);

        $registro->actualizar($pendiente->rechazar('No corresponde.', $this->t0), Estado::Pendiente);

        $guardada = $registro->porId('s-1');
        self::assertSame('No corresponde.', $guardada?->razon());
        self::assertNull($guardada->prueba());
    }
}
