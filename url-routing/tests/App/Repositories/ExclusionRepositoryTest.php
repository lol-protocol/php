<?php

declare(strict_types=1);

namespace Tests\App\Repositories;

use App\Repositories\Genealogy\ExclusionRepository;
use App\Repositories\Genealogy\PersonaRepository;
use App\Support\Datos\Database;
use App\Support\Privacidad;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabases;

/**
 * Asking for, verifying, rejecting and revoking an exclusion: what each step writes (the row and its event, together),
 * who can move it (only from the right state, and only one of two at the same time), what it does to the visibility of
 * the person (only 'activa' hides), what it refuses to store, and that the history is only ever appended to.
 */
class ExclusionRepositoryTest extends TestCase
{
    private const PERSONA = 1_000_000_001;
    private const T0 = 1_768_000_000; // 2026-01-09

    public static function drivers(): array
    {
        return TestDatabases::drivers();
    }

    private function sitio(string $driver): Database
    {
        $db = TestDatabases::fresh($driver, 'genealogy');
        $db->execute('INSERT INTO personas (id, nombres, apellidos) VALUES (?, ?, ?)', [self::PERSONA, 'Rosa', 'Excluible']);
        $db->execute("INSERT INTO sucesos (id, tipo, fecha) VALUES (?, 'nacimiento', '1850-05-05')", [self::PERSONA - 900_000_000]);
        $db->execute("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, 'principal')", [self::PERSONA - 900_000_000, self::PERSONA]);

        return $db;
    }

    private function nombreVisible(Database $db): string
    {
        $persona = (new PersonaRepository($db, Privacidad::publica(new \DateTimeImmutable('2026-10-09'))))->find(self::PERSONA);
        $this->assertNotNull($persona);

        return (string)$persona['nombres'];
    }

    private function pedir(ExclusionRepository $repo, string $id = 's-1'): void
    {
        $repo->solicitar($id, self::PERSONA, 'familiar_fallecido', 'asociacion_con_familiar', 'quien-pide', self::T0);
    }

    #[DataProvider('drivers')]
    public function testSolicitarGuardaLaFilaPendienteYSuEventoYNoOcultaANadie(string $driver): void
    {
        $db = $this->sitio($driver);
        $repo = new ExclusionRepository($db);

        $this->pedir($repo);

        $fila = $repo->find('s-1');
        $this->assertNotNull($fila);
        $this->assertSame(
            ['pendiente', 'familiar_fallecido', 'asociacion_con_familiar', null, null, self::PERSONA],
            [$fila['estado'], $fila['solicitante'], $fila['motivo'], $fila['prueba'], $fila['razon'], (int)$fila['persona_id']]
        );
        $this->assertSame([['orden' => 1, 'tipo' => 'solicitada', 'actor' => 'quien-pide']], array_map(
            static fn(array $e): array => ['orden' => (int)$e['orden'], 'tipo' => $e['tipo'], 'actor' => $e['actor']],
            $repo->eventos('s-1')
        ));
        $this->assertSame('Rosa', $this->nombreVisible($db), 'una pendiente no oculta');
        $this->assertSame(['s-1'], array_column($repo->pendientes(), 'id'));
    }

    #[DataProvider('drivers')]
    public function testVerificarOcultaALaPersonaYRevocarLaVuelveAMostrar(string $driver): void
    {
        $db = $this->sitio($driver);
        $repo = new ExclusionRepository($db);
        $this->pedir($repo);

        $this->assertTrue($repo->verificar('s-1', "Cédula vista,\ncon el apellido que dice.", 'revisor-1', self::T0 + 60));
        $this->assertSame(Privacidad::NOMBRE_PRIVADO, $this->nombreVisible($db), 'una activa oculta');
        $this->assertSame([], $repo->pendientes());

        $this->assertTrue($repo->revocar('s-1', 'propietario', self::T0 + 120));
        $this->assertSame('Rosa', $this->nombreVisible($db), 'una revocada ya no oculta');

        $fila = $repo->find('s-1');
        $this->assertSame('revocada', $fila['estado']);
        $this->assertSame("Cédula vista,\ncon el apellido que dice.", $fila['prueba'], 'la prueba se conserva');
        $this->assertSame(
            [[1, 'solicitada', 'quien-pide'], [2, 'verificada', 'revisor-1'], [3, 'revocada', 'propietario']],
            array_map(static fn(array $e): array => [(int)$e['orden'], $e['tipo'], $e['actor']], $repo->eventos('s-1'))
        );
    }

    #[DataProvider('drivers')]
    public function testRechazarGuardaLaRazonDeLaListaYNoOcultaANadie(string $driver): void
    {
        $db = $this->sitio($driver);
        $repo = new ExclusionRepository($db);
        $this->pedir($repo);

        $this->assertTrue($repo->rechazar('s-1', 'sin_prueba_suficiente', 'revisor-1', self::T0 + 60));

        $fila = $repo->find('s-1');
        $this->assertSame(['rechazada', 'sin_prueba_suficiente', null], [$fila['estado'], $fila['razon'], $fila['prueba']]);
        $this->assertSame('Rosa', $this->nombreVisible($db));
        $this->assertSame(['solicitada', 'rechazada'], array_column($repo->eventos('s-1'), 'tipo'));
    }

    /** @return array<string, array{list<string>, string}> pasos previos, y el paso que debe fallar */
    public static function pasosQueNoCorresponden(): array
    {
        return [
            'verificar una ya verificada' => [['verificar'], 'verificar'],
            'verificar una rechazada' => [['rechazar'], 'verificar'],
            'verificar una revocada' => [['verificar', 'revocar'], 'verificar'],
            'rechazar una activa' => [['verificar'], 'rechazar'],
            'rechazar una ya rechazada' => [['rechazar'], 'rechazar'],
            'revocar una pendiente' => [[], 'revocar'],
            'revocar una rechazada' => [['rechazar'], 'revocar'],
            'revocar una ya revocada' => [['verificar', 'revocar'], 'revocar'],
        ];
    }

    /** @param list<string> $antes */
    #[DataProvider('pasosQueNoCorresponden')]
    public function testUnPasoDesdeUnEstadoQueNoLeCorrespondeDaFalseYNoEscribeNada(array $antes, string $paso): void
    {
        foreach (self::drivers() as [$driver]) {
            $db = $this->sitio($driver);
            $repo = new ExclusionRepository($db);
            $this->pedir($repo);
            foreach ($antes as $previo) {
                $this->dar($repo, $previo);
            }
            $antesFila = $repo->find('s-1');
            $antesEventos = $repo->eventos('s-1');

            $this->assertFalse($this->dar($repo, $paso), $driver);

            $this->assertSame($antesFila, $repo->find('s-1'), $driver);
            $this->assertSame($antesEventos, $repo->eventos('s-1'), $driver);
        }
    }

    private function dar(ExclusionRepository $repo, string $paso): bool
    {
        return match ($paso) {
            'verificar' => $repo->verificar('s-1', 'Cédula.', 'revisor-1', self::T0 + 60),
            'rechazar' => $repo->rechazar('s-1', 'otra', 'revisor-1', self::T0 + 60),
            'revocar' => $repo->revocar('s-1', 'propietario', self::T0 + 60),
        };
    }

    #[DataProvider('drivers')]
    public function testUnaSolicitudQueNoExisteDaFalse(string $driver): void
    {
        $repo = new ExclusionRepository($this->sitio($driver));

        $this->assertFalse($repo->verificar('no-existe', 'Cédula.', 'revisor-1'));
        $this->assertFalse($repo->rechazar('no-existe', 'otra', 'revisor-1'));
        $this->assertFalse($repo->revocar('no-existe', 'propietario'));
        $this->assertNull($repo->find('no-existe'));
        $this->assertSame([], $repo->eventos('no-existe'));
    }

    #[DataProvider('drivers')]
    public function testSiElEventoNoSePuedeEscribirElCambioDeEstadoSeDeshace(string $driver): void
    {
        $db = $this->sitio($driver);
        $repo = new ExclusionRepository($db);
        $this->pedir($repo);
        $db->execute('DROP TABLE exclusion_evento');

        try {
            $repo->verificar('s-1', 'Cédula.', 'revisor-1', self::T0 + 60);
            $this->fail('Debía fallar: no hay dónde escribir el evento.');
        } catch (\PDOException) {
            $this->assertSame('pendiente', $repo->find('s-1')['estado'], 'un estado sin su evento dejaría el registro sin explicación');
            $this->assertSame('Rosa', $this->nombreVisible($db));
        }
    }

    #[DataProvider('drivers')]
    public function testUnIdRepetidoNoEscribeNada(string $driver): void
    {
        $repo = new ExclusionRepository($this->sitio($driver));
        $this->pedir($repo);

        try {
            $this->pedir($repo);
            $this->fail('Debía fallar: el id ya existe.');
        } catch (\PDOException) {
            $this->assertCount(1, $repo->eventos('s-1'));
        }
    }

    /** @return array<string, array{callable(ExclusionRepository): mixed}> */
    public static function entradasInvalidas(): array
    {
        $ok = ['s-2', self::PERSONA, 'persona', 'otro', 'a-1'];

        return [
            'persona cero' => [static fn(ExclusionRepository $r) => $r->solicitar('s-2', 0, 'persona', 'otro', 'a-1')],
            'persona negativa' => [static fn(ExclusionRepository $r) => $r->solicitar('s-2', -5, 'persona', 'otro', 'a-1')],
            'solicitante fuera de la lista' => [static fn(ExclusionRepository $r) => $r->solicitar('s-2', self::PERSONA, 'es judío', 'otro', 'a-1')],
            'motivo de texto libre' => [static fn(ExclusionRepository $r) => $r->solicitar('s-2', self::PERSONA, 'persona', 'porque es masón', 'a-1')],
            'id vacío' => [static fn(ExclusionRepository $r) => $r->solicitar('  ', self::PERSONA, 'persona', 'otro', 'a-1')],
            'id con salto de línea' => [static fn(ExclusionRepository $r) => $r->solicitar("a\nb", self::PERSONA, 'persona', 'otro', 'a-1')],
            'id de 65 caracteres' => [static fn(ExclusionRepository $r) => $r->solicitar(str_repeat('x', 65), self::PERSONA, 'persona', 'otro', 'a-1')],
            'actor vacío' => [static fn(ExclusionRepository $r) => $r->solicitar('s-2', self::PERSONA, 'persona', 'otro', '')],
            'actor con NUL' => [static fn(ExclusionRepository $r) => $r->solicitar('s-2', self::PERSONA, 'persona', 'otro', "a\0")],
            'UTF-8 inválido' => [static fn(ExclusionRepository $r) => $r->solicitar('s-2', self::PERSONA, 'persona', 'otro', "\xC3\x28")],
            'prueba vacía' => [static fn(ExclusionRepository $r) => $r->verificar('s-1', "  \n ", 'revisor-1')],
            'prueba de 1001 caracteres' => [static fn(ExclusionRepository $r) => $r->verificar('s-1', str_repeat('x', 1001), 'revisor-1')],
            'prueba con carácter de control' => [static fn(ExclusionRepository $r) => $r->verificar('s-1', "Cédula\x07", 'revisor-1')],
            'razón de texto libre' => [static fn(ExclusionRepository $r) => $r->rechazar('s-1', 'No es de esa religión.', 'revisor-1')],
            'razón vacía' => [static fn(ExclusionRepository $r) => $r->rechazar('s-1', '', 'revisor-1')],
            'actor vacío al verificar' => [static fn(ExclusionRepository $r) => $r->verificar('s-1', 'Cédula.', '')],
            'actor vacío al revocar' => [static fn(ExclusionRepository $r) => $r->revocar('s-1', '')],
        ];
    }

    /** @param callable(ExclusionRepository): mixed $paso */
    #[DataProvider('entradasInvalidas')]
    public function testLoQueNoEsValidoSeRechazaAntesDeEscribirNada(callable $paso): void
    {
        foreach (self::drivers() as [$driver]) {
            $repo = new ExclusionRepository($this->sitio($driver));
            $this->pedir($repo);
            $antes = [$repo->find('s-1'), $repo->eventos('s-1'), $repo->find('s-2')];

            try {
                $paso($repo);
                $this->fail("{$driver}: debía rechazarse.");
            } catch (\InvalidArgumentException) {
                $this->assertSame($antes, [$repo->find('s-1'), $repo->eventos('s-1'), $repo->find('s-2')], $driver);
            }
        }
    }

    #[DataProvider('drivers')]
    public function testUnaPruebaDeMilCaracteresYUnActorDeSesentaYCuatroSeGuardan(string $driver): void
    {
        $repo = new ExclusionRepository($this->sitio($driver));
        $repo->solicitar(str_repeat('i', 64), self::PERSONA, 'persona', 'otro', str_repeat('a', 64), self::T0);

        $this->assertTrue($repo->verificar(str_repeat('i', 64), str_repeat('ñ', 1000), str_repeat('r', 64), self::T0 + 1));
        $this->assertSame(1000, mb_strlen((string)$repo->find(str_repeat('i', 64))['prueba']));
    }

    /**
     * Las listas del repositorio son exactamente lo que cada motor deja pasar en cada columna cerrada: leídas del
     * catálogo, no probadas valor por valor (un valor de más en la lista de la base no está entre los candidatos).
     */
    #[DataProvider('drivers')]
    public function testLasListasSonExactamenteLasDeLosCHECKDeLaBase(string $driver): void
    {
        $db = $this->sitio($driver);
        $casos = [
            ['exclusion', 'solicitante', ExclusionRepository::SOLICITANTES],
            ['exclusion', 'motivo', ExclusionRepository::MOTIVOS],
            ['exclusion', 'razon', ExclusionRepository::RAZONES],
            ['exclusion_evento', 'tipo', ExclusionRepository::EVENTOS],
        ];
        foreach ($casos as [$tabla, $columna, $lista]) {
            $esperados = $lista;
            sort($esperados);
            $this->assertSame($esperados, $this->permitidos($db, $driver, $tabla, $columna), "{$tabla}.{$columna}");
        }
    }

    /** @return list<string> */
    private function permitidos(Database $db, string $driver, string $tabla, string $columna): array
    {
        $definiciones = $driver === 'sqlite'
            // El CHECK de una columna está en el SQL de la tabla, en la línea de esa columna.
            ? array_filter(
                explode("\n", (string)$db->fetchValue('SELECT sql FROM sqlite_master WHERE name = ?', [$tabla])),
                static fn(string $linea): bool => preg_match('/^\s*' . $columna . '\s+TEXT.*CHECK/', $linea) === 1
            )
            : array_column($db->fetchAll(
                "SELECT pg_get_constraintdef(c.oid) AS def FROM pg_constraint c
                   JOIN pg_attribute a ON a.attrelid = c.conrelid AND a.attnum = c.conkey[1]
                  WHERE c.conrelid = ?::regclass AND c.contype = 'c' AND array_length(c.conkey, 1) = 1 AND a.attname = ?",
                [$tabla, $columna]
            ), 'def');

        preg_match_all("/'([a-z_]+)'/", implode(' ', $definiciones), $m);
        $valores = array_values(array_unique($m[1]));
        sort($valores);

        return $valores;
    }

    /**
     * El historial solo se agrega. No hay trigger que lo garantice (el Migrator no admite cuerpos procedurales), así
     * que la garantía es que el repositorio no tiene ni un UPDATE, DELETE o TRUNCATE sobre exclusion_evento, y que
     * nada más del sitio los tiene.
     */
    public function testNadaDelSitioEditaNiBorraElHistorial(): void
    {
        $raiz = dirname(__DIR__, 3);
        $encontrados = [];
        $archivos = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($raiz, \FilesystemIterator::SKIP_DOTS));
        foreach ($archivos as $archivo) {
            $ruta = substr($archivo->getPathname(), strlen($raiz) + 1);
            if (!in_array($archivo->getExtension(), ['php', 'sql'], true) || preg_match('#^(vendor|tests|var)/#', $ruta) === 1) {
                continue;
            }
            if (preg_match('/(UPDATE\s+exclusion_evento|DELETE\s+FROM\s+exclusion_evento|TRUNCATE\s+(TABLE\s+)?exclusion_evento|DROP\s+TABLE\s+exclusion_evento)/i', (string)file_get_contents($archivo->getPathname())) === 1) {
                $encontrados[] = $ruta;
            }
        }

        $this->assertSame([], $encontrados, 'exclusion_evento solo admite INSERT');
        $this->assertGreaterThan(0, preg_match_all('/INSERT INTO exclusion_evento/', (string)file_get_contents($raiz . '/src/Repositories/Genealogy/Exclusion/Decisiones.php')), 'la prueba mira el archivo que es');
    }
}
