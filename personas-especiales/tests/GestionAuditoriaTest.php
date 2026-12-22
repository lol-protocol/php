<?php

declare(strict_types=1);

namespace Tests;

use PDOException;
use PersonasEspeciales\Auditoria;
use PersonasEspeciales\AuditoriaPdo;
use PersonasEspeciales\Estado;
use PersonasEspeciales\Evento;
use PersonasEspeciales\Gestion;
use PersonasEspeciales\RegistroPdo;
use PersonasEspeciales\Motivo;
use PersonasEspeciales\Solicitante;
use PersonasEspeciales\TipoEvento;
use PHPUnit\Framework\TestCase;

/** La auditoría en PostgreSQL: queda en la base, va con el cambio y no se edita ni se borra. */
final class GestionAuditoriaTest extends TestCase
{
    use PostgresDePrueba;
    use ConSolicitudes;

    public function testConPostgresLaAuditoriaQuedaEnLaBase(): void
    {
        $pdo = $this->conectar();
        $auditoria = new AuditoriaPdo($pdo);
        $gestion = new Gestion(new RegistroPdo($pdo), $auditoria, $pdo);

        $gestion->solicitar('s-1', 1, Solicitante::FamiliarFallecido, Motivo::PrivacidadPersonal, 'solicitante-1', $this->t0);
        $gestion->verificar('s-1', 'Acta.', 'revisor-9', $this->t0->modify('+1 day'));

        $eventos = $auditoria->eventosDe('s-1');
        self::assertCount(2, $eventos);
        self::assertSame(TipoEvento::Verificada, $eventos[1]->tipo);
        self::assertEquals($this->t0->modify('+1 day'), $eventos[1]->ocurridoEn);
        self::assertSame(Estado::Activa, (new RegistroPdo($pdo))->porId('s-1')?->estado());
    }

    public function testSiFallaLaAuditoriaNoQuedaElCambio(): void
    {
        $pdo = $this->conectar();
        $gestion = new Gestion(new RegistroPdo($pdo), new AuditoriaPdo($pdo), $pdo);
        $gestion->solicitar('s-1', 1, Solicitante::Persona, Motivo::PrivacidadPersonal, 'a', $this->t0);

        $rota = new class implements Auditoria {
            public function registrar(Evento $evento): void
            {
                throw new \RuntimeException('auditoría caída');
            }

            public function eventosDe(string $exclusionId): array
            {
                return [];
            }
        };
        try {
            (new Gestion(new RegistroPdo($pdo), $rota, $pdo))->verificar('s-1', 'Cédula.', 'revisor-1', $this->t0);
            self::fail('Debía fallar.');
        } catch (\RuntimeException) {
            // esperado
        }

        // Sin evento no hay cambio: sigue pendiente, y la persona sigue visible.
        self::assertSame(Estado::Pendiente, (new RegistroPdo($pdo))->porId('s-1')?->estado());
        self::assertFalse($pdo->inTransaction());
    }

    /** @dataProvider modificaciones */
    public function testLaBaseNoDejaEditarNiBorrarLaAuditoria(string $sql): void
    {
        $pdo = $this->conectar();
        (new Gestion(new RegistroPdo($pdo), new AuditoriaPdo($pdo), $pdo))
            ->solicitar('s-1', 1, Solicitante::Persona, Motivo::PrivacidadPersonal, 'a', $this->t0);

        $this->expectException(PDOException::class);
        $this->expectExceptionMessage('solo admite INSERT');
        $pdo->exec($sql);
    }

    /** @return iterable<string, array{string}> */
    public static function modificaciones(): iterable
    {
        yield 'UPDATE' => ["UPDATE exclusion_evento SET actor = 'otro'"];
        yield 'DELETE' => ['DELETE FROM exclusion_evento'];
        yield 'TRUNCATE' => ['TRUNCATE exclusion_evento'];
    }

    public function testNoHayEventoDeUnaSolicitudQueNoExiste(): void
    {
        $pdo = $this->conectar();

        $this->expectException(PDOException::class);
        (new AuditoriaPdo($pdo))->registrar(new Evento('fantasma', TipoEvento::Solicitada, 'a', $this->t0));
    }
}
