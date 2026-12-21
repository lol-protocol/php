<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Repositories\Genealogy\ExclusionRepository;
use App\Support\Datos\Database;
use App\Support\Datos\Migrator;
use PHPUnit\Framework\TestCase;

/**
 * /q/{id}/ end to end: anyone can ask for a persona not to be shown, and the page answers the same whoever the id is:
 * it says neither which persona exist nor which are excluded. Its own database, like ExclusionPanelTest.
 */
class ExclusionSolicitudTest extends TestCase
{
    private const HOST = 'tudominio.local';
    private const PERSONA = 1_000_000_001;
    private const OTRA = 1_000_000_002;
    private const NO_EXISTE = 1_999_999_999;

    private static string $dir;

    public static function setUpBeforeClass(): void
    {
        self::$dir = sys_get_temp_dir() . '/url-routing-solicitud-exclusion-' . getmypid();
        @mkdir(self::$dir, 0777, true);
        $db = new Database('sqlite:' . self::$dir . '/genealogy.sqlite');
        $migrator = Migrator::forSite($db, 'genealogy');
        $migrator->migrate();
        $migrator->seed();
        foreach ([self::PERSONA, self::OTRA] as $id) {
            $db->execute('INSERT INTO personas (id, nombres, apellidos) VALUES (?, ?, ?)', [$id, 'Rosa', 'Excluible']);
        }
    }

    public static function tearDownAfterClass(): void
    {
        exec('rm -rf ' . escapeshellarg(self::$dir));
    }

    protected function setUp(): void
    {
        $this->db()->execute('DELETE FROM exclusion_evento');
        $this->db()->execute('DELETE FROM exclusion');
    }

    /**
     * @param array<string, string> $post
     * @param array<string, string> $entorno
     * @return array{int, string, string, string} [status, body, sessionId, stderr]
     */
    private function pedir(string $uri, string $metodo = 'GET', array $post = [], ?string $sid = null, array $entorno = []): array
    {
        $cmd = [PHP_BINARY, '-d', 'display_errors=stderr', dirname(__DIR__, 2) . '/Support/request.php',
            self::HOST, $uri, $metodo, http_build_query($post), $sid ?? '', ''];
        $env = $entorno + [
            'DB_DSN_GENEALOGY' => 'sqlite:' . self::$dir . '/genealogy.sqlite',
            'LOG_FILE' => self::$dir . '/app.log',
            'OWNER_TOKEN' => 'token-del-propietario-0123456789',
            'TEST_REMOTE_ADDR' => '198.51.100.20-' . bin2hex(random_bytes(4)),
            'PATH' => (string)getenv('PATH'),
        ];
        $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
        $body = (string)stream_get_contents($pipes[1]);
        $stderr = (string)stream_get_contents($pipes[2]);
        proc_close($proc);

        $this->assertMatchesRegularExpression('/STATUS:\d{3}$/', $stderr, "No status for {$uri}; stderr: {$stderr}");
        $this->assertStringNotContainsString('Warning', $stderr, $stderr);
        preg_match('/^SESSION:(.*)$/m', $stderr, $ms);

        return [(int)substr($stderr, -3), $body, $ms[1] ?? '', $stderr];
    }

    /** @return array{string, string} [sessionId, csrfToken] from the form at $uri */
    private function formulario(string $uri): array
    {
        [$codigo, $body, $sid] = $this->pedir($uri);
        $this->assertSame(200, $codigo, $uri);
        preg_match('/name="csrf_token" value="([^"]+)"/', $body, $m);
        $this->assertNotEmpty($m, "no CSRF token on {$uri}");

        return [$sid, $m[1]];
    }

    /** @return array<string, string> */
    private function valido(string $token): array
    {
        return ['csrf_token' => $token, 'solicitante' => 'familiar_fallecido', 'motivo' => 'privacidad_personal'];
    }

    private function db(): Database
    {
        return new Database('sqlite:' . self::$dir . '/genealogy.sqlite');
    }

    private function repo(): ExclusionRepository
    {
        return new ExclusionRepository($this->db());
    }

    /** @return int how many requests there are */
    private function cuantas(): int
    {
        return (int)$this->db()->fetchValue('SELECT COUNT(*) FROM exclusion');
    }

    public function testTheFormIsThereForAnyPersonaShapedIdAndAsksForNothingAboutPeople(): void
    {
        foreach ([self::PERSONA, self::NO_EXISTE] as $id) {
            [$codigo, $body] = $this->pedir("/q/{$id}/");
            $this->assertSame(200, $codigo, (string)$id);
            $this->assertStringContainsString('<meta name="robots" content="noindex">', $body);
            $this->assertStringNotContainsString('Rosa', $body, 'it never names the persona');
            foreach (['name="solicitante"', 'name="motivo"', 'name="csrf_token"'] as $campo) {
                $this->assertStringContainsString($campo, $body);
            }
            foreach (['type="email"', 'name="contacto"', 'name="nombre"', '<textarea', 'type="file"', 'name="prueba"'] as $no) {
                $this->assertStringNotContainsString($no, $body, 'nothing about the person, no contact, no proof: ' . $no);
            }
        }
        foreach (['/q/', '/q/abc/', '/q/123/', '/q/1000000001/1/', '/q/0000000001/', '/q/01000000001/'] as $uri) {
            $this->assertSame(404, $this->pedir($uri)[0], $uri);
        }
        $this->assertSame(405, $this->pedir('/q/' . self::PERSONA . '/', 'PUT')[0]);
    }

    public function testASentRequestWaitsForTheReviewerAndHidesNothing(): void
    {
        $uri = '/q/' . self::PERSONA . '/';
        [$sid, $token] = $this->formulario($uri);

        $this->assertSame(403, $this->pedir($uri, 'POST', ['csrf_token' => 'x'] + $this->valido($token), $sid)[0], 'wrong token');
        foreach (['solicitante' => 'el_vecino', 'motivo' => 'cualquiera'] as $campo => $malo) {
            [$codigo, $body] = $this->pedir($uri, 'POST', [$campo => $malo] + $this->valido($token), $sid);
            $this->assertSame(422, $codigo, $campo);
            $this->assertStringContainsString('role="alert"', $body, $campo);
        }
        $this->assertSame(422, $this->pedir($uri, 'POST', ['motivo' => ''] + $this->valido($token), $sid)[0]);
        $this->assertSame(0, $this->cuantas(), 'none of them was stored');

        $this->assertSame(303, $this->pedir($uri, 'POST', $this->valido($token), $sid)[0]);
        $fila = $this->db()->fetchOne('SELECT * FROM exclusion');
        $this->assertSame([self::PERSONA, 'familiar_fallecido', 'privacidad_personal', 'pendiente', null],
            [(int)$fila['persona_id'], $fila['solicitante'], $fila['motivo'], $fila['estado'], $fila['prueba']]);
        $this->assertSame([['solicitada', 'formulario']], array_map(
            static fn(array $e): array => [$e['tipo'], $e['actor']],
            $this->repo()->eventos($fila['id'])
        ));
        $this->assertSame(200, $this->pedir('/' . self::PERSONA . '/')[0]);
        $this->assertStringContainsString('Rosa', $this->pedir('/' . self::PERSONA . '/')[1], 'receiving it hides nothing by itself');
        $this->assertStringNotContainsString(self::PERSONA . '', (string)@file_get_contents(self::$dir . '/app.log'), 'the log never names the persona');
    }

    public function testItAnswersTheSameWhateverTheIdIs(): void
    {
        $this->repo()->solicitar('s-ya-abierta', self::OTRA, 'persona', 'seguridad', 'quien-pide');
        $respuestas = [];
        foreach ([self::PERSONA => 1, self::OTRA => 0, self::NO_EXISTE => 0] as $id => $guarda) {
            $uri = "/q/{$id}/";
            [$sid, $token] = $this->formulario($uri);
            $antes = $this->cuantas();
            [$codigo, $respuesta] = $this->pedir($uri, 'POST', $this->valido($token), $sid);
            $this->assertSame($antes + $guarda, $this->cuantas(), "stored for {$id}");
            [, $body] = $this->pedir($uri, sid: $sid);
            $this->assertStringContainsString('Recibimos la solicitud', $body, "the notice for {$id}");
            $normal = static fn(string $t): string => (string)preg_replace(['/\d{10}/', '/name="csrf_token" value="[^"]+"/'], ['ID', 'CSRF'], $t);
            $respuestas[] = [$codigo, $respuesta, $normal($body)];
        }
        $this->assertCount(1, array_unique(array_map('serialize', $respuestas)), 'the same status and redirect for an id that exists, one with a request open and one that does not');
        $this->assertSame(2, $this->cuantas(), 'one old and one new, none for the persona that does not exist');
    }

    public function testAnOpenRequestIsNotAddedTwiceButARejectedOneMayBeAskedAgain(): void
    {
        $uri = '/q/' . self::PERSONA . '/';
        $enviar = function () use ($uri): int {
            [$sid, $token] = $this->formulario($uri);
            return $this->pedir($uri, 'POST', $this->valido($token), $sid)[0];
        };
        $this->assertSame(303, $enviar());
        $this->assertSame(303, $enviar());
        $this->assertSame(1, $this->cuantas(), 'already waiting');

        $id = $this->db()->fetchValue('SELECT id FROM exclusion');
        $this->repo()->rechazar($id, 'sin_prueba_suficiente', 'revisor');
        $this->assertSame(303, $enviar());
        $this->assertSame(2, $this->cuantas(), 'a rejected request does not stop a new one');
    }

    public function testABotThatFillsTheDecoyFieldGetsTheSameAnswerAndStoresNothing(): void
    {
        $uri = '/q/' . self::PERSONA . '/';
        [$sid, $token] = $this->formulario($uri);

        $this->assertSame(303, $this->pedir($uri, 'POST', ['sitio_web' => 'http://spam'] + $this->valido($token), $sid)[0]);
        $this->assertSame(0, $this->cuantas());
    }

    public function testAVisitorCanOnlySendSomeRequestsPerHour(): void
    {
        $entorno = ['TEST_REMOTE_ADDR' => '198.51.100.21-' . bin2hex(random_bytes(4)), 'EXCLUSION_MAX_POR_HORA' => '2'];
        $enviar = function (int $id) use ($entorno): int {
            [$sid, $token] = $this->formulario("/q/{$id}/");
            return $this->pedir("/q/{$id}/", 'POST', $this->valido($token), $sid, $entorno)[0];
        };
        $this->assertSame(303, $enviar(self::PERSONA));
        $this->assertSame(303, $enviar(self::OTRA));
        $this->assertSame(429, $enviar(self::NO_EXISTE), 'the third in the hour, for any id');
        $this->assertSame(2, $this->cuantas());
    }

    public function testTheQueueHasALimitAndItDoesNotDependOnThePersona(): void
    {
        $this->repo()->solicitar('s-una', self::OTRA, 'persona', 'seguridad', 'quien-pide');
        foreach ([self::PERSONA, self::NO_EXISTE] as $id) {
            [$sid, $token] = $this->formulario("/q/{$id}/");
            $this->assertSame(429, $this->pedir("/q/{$id}/", 'POST', $this->valido($token), $sid, ['EXCLUSION_MAX_PENDIENTES' => '1'])[0], (string)$id);
        }
        [$sid, $token] = $this->formulario('/q/' . self::PERSONA . '/');
        $this->assertSame(303, $this->pedir('/q/' . self::PERSONA . '/', 'POST', $this->valido($token), $sid, ['EXCLUSION_MAX_PENDIENTES' => '2'])[0], 'under the limit');
    }

    public function testTheReviewerFindsTheRequestInTheQueueAndVerifyingItHidesThePersona(): void
    {
        $uri = '/q/' . self::PERSONA . '/';
        [$sid, $token] = $this->formulario($uri);
        $this->assertSame(303, $this->pedir($uri, 'POST', $this->valido($token), $sid)[0]);
        $id = $this->db()->fetchValue('SELECT id FROM exclusion');

        $this->assertSame('pendiente', $this->repo()->find($id)['estado']);
        $this->assertTrue($this->repo()->verificar($id, 'acta vista', 'revisor'));
        $this->assertStringNotContainsString('Rosa', $this->pedir('/' . self::PERSONA . '/')[1], 'now it is hidden');
    }

    public function testWhenTheQueueIsFullTheLogSaysSoWithoutNamingAnyone(): void
    {
        $linea = 'Formulario de exclusión cerrado';
        $log = static fn(): string => (string)@file_get_contents(self::$dir . '/app.log');
        $antes = substr_count($log(), $linea);
        $this->repo()->solicitar('s-una', self::OTRA, 'persona', 'seguridad', 'quien-pide');
        [$sid, $token] = $this->formulario('/q/' . self::PERSONA . '/');

        $this->assertSame(303, $this->pedir('/q/' . self::PERSONA . '/', 'POST', $this->valido($token), $sid, ['EXCLUSION_MAX_PENDIENTES' => '5'])[0]);
        $this->assertSame($antes, substr_count($log(), $linea), 'not while there is room');
        $this->assertSame(429, $this->pedir('/q/' . self::NO_EXISTE . '/', 'POST', $this->valido($token), $sid, ['EXCLUSION_MAX_PENDIENTES' => '1'])[0]);
        $this->assertSame($antes + 1, substr_count($log(), $linea));
        $this->assertStringNotContainsString((string)self::NO_EXISTE, $log());
    }
}
