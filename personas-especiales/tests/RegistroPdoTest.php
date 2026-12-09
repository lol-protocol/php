<?php

declare(strict_types=1);

namespace Tests;

use DomainException;
use PDO;
use PersonasEspeciales\Estado;
use PersonasEspeciales\Exclusion;
use PersonasEspeciales\RegistroPdo;
use PersonasEspeciales\Motivo;
use PersonasEspeciales\RazonRechazo;
use PersonasEspeciales\Solicitante;
use PersonasEspeciales\Visibilidad;
use PHPUnit\Framework\TestCase;

/** Corre contra PostgreSQL de verdad (ver PostgresDePrueba). */
final class RegistroPdoTest extends TestCase
{
    use ConBaseLimpia;
    use ConSolicitudes;

    private RegistroPdo $registro;

    protected function setUp(): void
    {
        $this->registro = new RegistroPdo($this->pdo);
    }

    public function testInsertarRechazaUnIdRepetidoYNoTocaLaOriginal(): void
    {
        $this->registro->insertar($this->pendiente('s-1', 1, Motivo::Seguridad));

        try {
            $this->registro->insertar($this->pendiente('s-1', 99, Motivo::Otro, Solicitante::Apoderado));
            self::fail('Debía fallar.');
        } catch (DomainException) {
            // esperado
        }

        $original = $this->registro->porId('s-1');
        self::assertSame(1, $original?->personaId());
        self::assertSame(Motivo::Seguridad, $original->motivo());
    }

    public function testActualizarFallaSiOtroCambioElEstado(): void
    {
        $pendiente = $this->pendiente();
        $this->registro->insertar($pendiente);
        $this->registro->actualizar($pendiente->verificar('Cédula.', $this->t0), Estado::Pendiente);

        // Alguien más rechazaría la misma solicitud leída como pendiente: ya no lo está.
        $this->expectException(DomainException::class);
        $this->registro->actualizar($pendiente->rechazar(RazonRechazo::NoCorresponde, $this->t0), Estado::Pendiente);
    }

    public function testActualizarFallaSiLaSolicitudNoExiste(): void
    {
        $fantasma = $this->pendiente('fantasma', 1);

        $this->expectException(DomainException::class);
        $this->registro->actualizar($fantasma->verificar('Cédula.', $this->t0), Estado::Pendiente);
    }

    public function testActualizarSoloCambiaLoQueUnaTransicionCambia(): void
    {
        $this->registro->insertar($this->pendiente('s-1', 1, Motivo::Seguridad));

        // Un objeto con el mismo id pero otra persona, otro motivo y otra fecha de alta: solo debe
        // entrar lo que una transición cambia (estado, prueba, fecha del cambio).
        $distinto = Exclusion::desde(
            's-1', 99, 'apoderado', 'otro', 'Cédula.', 'activa',
            $this->t0->modify('-5 days'), $this->t0->modify('+1 day'),
        );
        $this->registro->actualizar($distinto, Estado::Pendiente);

        $guardada = $this->registro->porId('s-1');
        self::assertSame(1, $guardada?->personaId());
        self::assertSame(Solicitante::Persona, $guardada->solicitante());
        self::assertSame(Motivo::Seguridad, $guardada->motivo());
        self::assertEquals($this->t0, $guardada->creadaEn());
        self::assertSame(Estado::Activa, $guardada->estado());
        self::assertSame('Cédula.', $guardada->prueba());
    }

    public function testDosRevisoresALaVezSoloUnoGana(): void
    {
        $revisorA = new RegistroPdo($this->pdo);
        $revisorB = new RegistroPdo($this->abrir()); // otra conexión: otro revisor
        $revisorA->insertar($this->pendiente());

        // Los dos leen la solicitud como pendiente...
        $vistaA = $revisorA->porId('s-1');
        $vistaB = $revisorB->porId('s-1');
        self::assertNotNull($vistaA);
        self::assertNotNull($vistaB);

        // ...A la verifica, y B, que decidió con la vista vieja, ya no puede rechazarla.
        $revisorA->actualizar($vistaA->verificar('Cédula.', $this->t0), Estado::Pendiente);
        try {
            $revisorB->actualizar($vistaB->rechazar(RazonRechazo::NoCorresponde, $this->t0), Estado::Pendiente);
            self::fail('B pisó el cambio de A.');
        } catch (DomainException) {
            // esperado
        }

        self::assertSame(Estado::Activa, $revisorA->porId('s-1')?->estado());
    }

    public function testLaBaseRechazaUnMotivoDeTextoLibre(): void
    {
        // La lista cerrada vale también en la base: aunque otro código escriba directo, no entra texto libre.
        $insertar = $this->pdo->prepare(
            "INSERT INTO exclusion (id, persona_id, solicitante, motivo, prueba, estado, creada_en, cambiada_en)
             VALUES ('x', 5, 'persona', :motivo, NULL, 'pendiente', now(), now())"
        );

        try {
            $insertar->execute(['motivo' => 'es judío']);
            self::fail('La base aceptó un motivo de texto libre.');
        } catch (\PDOException $e) {
            self::assertStringContainsString('motivo', $e->getMessage());
        }
        $insertar->execute(['motivo' => 'seguridad']); // uno de la lista sí entra
        $this->addToAssertionCount(1);
    }

    public function testPorIdDevuelveLaSolicitudEnCualquierEstado(): void
    {
        $this->registro->insertar($this->pendiente('s-7', 7, Motivo::PrivacidadPersonal));

        self::assertSame(7, $this->registro->porId('s-7')?->personaId());
        self::assertNull($this->registro->porId('no-existe'));
    }

    public function testConExclusionActivaConsultaPorLotes(): void
    {
        // 1.200 personas (más que un lote de 500); excluidas: una de cada lote y una repetida.
        $ids = range(1, 1200);
        foreach ([10, 600, 1199] as $n => $persona) {
            $this->registro->insertar(
                $this->activa("s-{$n}", $persona, Motivo::PrivacidadPersonal)
            );
        }
        $this->registro->insertar($this->pendiente('s-pend', 20, Motivo::PrivacidadPersonal));

        $excluidas = $this->registro->conExclusionActiva([...$ids, 10]);
        sort($excluidas);

        self::assertSame([10, 600, 1199], $excluidas);
        self::assertSame([], $this->registro->conExclusionActiva([]));
    }

    public function testFiltrarConservaElOrdenEnVariosLotes(): void
    {
        $this->registro->insertar(
            $this->activa('s-1', 3, Motivo::PrivacidadPersonal)
        );
        $ids = range(1, 700);

        $visibles = (new Visibilidad($this->registro))->filtrar($ids);

        self::assertCount(699, $visibles);
        self::assertSame([1, 2, 4], array_slice($visibles, 0, 3));
    }

    public function testInsertarYLeerUnaActiva(): void
    {
        $activa = $this->pendiente('s-1', 1, Motivo::PrivacidadPersonal, Solicitante::FamiliarFallecido)
            ->verificar('Acta de defunción.', $this->t0->modify('+1 day'));
        $this->registro->insertar($activa);

        $leidas = $this->registro->activasDe(1);

        self::assertCount(1, $leidas);
        self::assertSame('s-1', $leidas[0]->id());
        self::assertSame(Solicitante::FamiliarFallecido, $leidas[0]->solicitante());
        self::assertSame('Acta de defunción.', $leidas[0]->prueba());
        self::assertEquals($this->t0->modify('+1 day'), $leidas[0]->cambiadaEn());
    }

    public function testPendienteNoSeLeeComoActiva(): void
    {
        $this->registro->insertar($this->pendiente('s-2', 2, Motivo::PrivacidadPersonal));

        self::assertSame([], $this->registro->activasDe(2));
    }

    public function testActualizarCambiaLaMismaSolicitudSinDuplicarla(): void
    {
        $pendiente = $this->pendiente('s-3', 3, Motivo::PrivacidadPersonal, Solicitante::Apoderado);
        $this->registro->insertar($pendiente);
        $this->registro->actualizar($pendiente->verificar('Poder notarial.', $this->t0->modify('+1 day')), Estado::Pendiente);

        self::assertCount(1, $this->registro->activasDe(3));
        $total = (int) $this->pdo->query('SELECT count(*) FROM exclusion')->fetchColumn();
        self::assertSame(1, $total);
    }

    public function testRevocarLaSacaDeLaPolitica(): void
    {
        $activa = $this->activa('s-4', 4, Motivo::PrivacidadPersonal);
        $this->registro->insertar($activa);

        $visibilidad = new Visibilidad($this->registro);
        self::assertFalse($visibilidad->esVisible(4));

        $this->registro->actualizar($activa->revocar($this->t0->modify('+2 days')), Estado::Activa);
        self::assertTrue($visibilidad->esVisible(4));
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
        $insertar = $this->pdo->prepare(
            "INSERT INTO exclusion (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)
             VALUES ('x', 5, 'persona', 'otro', NULL, :razon, 'rechazada', now(), now())"
        );

        try {
            $insertar->execute(['razon' => 'No es de esa religión.']);
            self::fail('La base aceptó una razón de texto libre.');
        } catch (\PDOException $e) {
            self::assertStringContainsString('exclusion_razon_cerrada', $e->getMessage());
        }
        $insertar->execute(['razon' => 'otra']); // una de la lista sí entra
        $this->addToAssertionCount(1);
    }

    /** @dataProvider filasIncoherentes */
    public function testLaBaseRechazaUnEstadoSinLoQueLeCorresponde(string $estado, ?string $prueba, ?string $razon): void
    {
        $insertar = $this->pdo->prepare(
            "INSERT INTO exclusion (id, persona_id, solicitante, motivo, prueba, razon, estado, creada_en, cambiada_en)
             VALUES ('x', 5, 'persona', 'otro', :prueba, :razon, :estado, now(), now())"
        );

        try {
            $insertar->execute(['prueba' => $prueba, 'razon' => $razon, 'estado' => $estado]);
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
