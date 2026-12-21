<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Repositories\Genealogy\ExclusionRepository;
use App\Support\Datos\Database;
use PHPUnit\Framework\TestCase;
use Tests\Support\ConPeticiones;

/**
 * /x/ end to end: the reviewer (REVISOR_TOKEN) and the owner verify, reject and revoke the requests to be excluded;
 * nobody else sees the queue; the reviewer is not the owner and enters nothing that is the owner's alone. Its own
 * database, like SolicitudesPanelTest.
 */
class ExclusionPanelTest extends TestCase
{
    use ConPeticiones;

    private const PREFIJO_DE_LA_BASE = 'url-routing-panel-exclusion';
    private const OWNER = 'token-del-propietario-0123456789';
    private const REVISOR = 'token-del-revisor-0123456789ab';
    private const PANEL = '/x/';
    private const PERSONA = 1_000_000_001;

    protected static function sembrar(Database $db): void
    {
        $db->execute('INSERT INTO personas (id, nombres, apellidos) VALUES (?, ?, ?)', [self::PERSONA, 'Rosa', 'Excluible']);
        $db->execute("INSERT INTO sucesos (id, tipo, fecha) VALUES (?, 'nacimiento', '1850-05-05')", [self::PERSONA - 900_000_000]);
        $db->execute("INSERT INTO suceso_participantes (suceso_id, persona_id, rol) VALUES (?, ?, 'principal')", [self::PERSONA - 900_000_000, self::PERSONA]);
    }

    /** Each test starts with an empty queue: the index of migration 018 allows one open request per persona, and they all use the same one. */
    protected function entornoBase(): array
    {
        return ['OWNER_TOKEN' => self::OWNER, 'REVISOR_TOKEN' => self::REVISOR];
    }

    protected function setUp(): void
    {
        $this->db()->execute('DELETE FROM exclusion_evento');
        $this->db()->execute('DELETE FROM exclusion');
    }

    private function repo(): ExclusionRepository
    {
        return new ExclusionRepository($this->db());
    }

    private function pedirUna(string $id, int $persona = self::PERSONA): void
    {
        $this->repo()->solicitar($id, $persona, 'familiar_fallecido', 'asociacion_con_familiar', 'quien-pide');
    }

    /** What a visitor reads on the persona's page: the name, or the mask the site puts when it hides her. */
    private function paginaDeLaPersona(): string
    {
        [$codigo, $body] = $this->pedir('/' . self::PERSONA . '/');
        $this->assertSame(200, $codigo);

        return $body;
    }

    public function testNobodyWithoutTheRightSecretSeesTheQueueNorActsOnIt(): void
    {
        $this->pedirUna('s-privada');

        foreach ([null, 'otro-secreto-0123456789abcdef', substr(self::REVISOR, 0, -1)] as $secreto) {
            $this->assertSame(401, $this->pedir(self::PANEL, secreto: $secreto)[0], (string)$secreto);
            $this->assertSame(401, $this->pedir(self::PANEL, 'POST', ['accion' => 'revocar', 'exclusion' => 's-privada'], null, secreto: $secreto)[0], (string)$secreto);
        }
        $this->assertSame('pendiente', $this->repo()->find('s-privada')['estado']);
        $this->assertSame(405, $this->pedir(self::PANEL, 'PUT', secreto: self::REVISOR)[0]);
    }

    public function testWithNoSecretSetAtAllThePageDoesNotExist(): void
    {
        $this->assertSame(404, $this->pedir(self::PANEL, env: ['OWNER_TOKEN' => '', 'REVISOR_TOKEN' => ''])[0]);
        $this->assertSame(404, $this->pedir(self::PANEL, secreto: self::REVISOR, env: ['OWNER_TOKEN' => '', 'REVISOR_TOKEN' => 'corto'])[0]);
    }

    public function testWithoutAReviewerTokenOnlyTheOwnerReviews(): void
    {
        $env = ['REVISOR_TOKEN' => ''];

        $this->assertSame(401, $this->pedir(self::PANEL, secreto: self::REVISOR, env: $env)[0]);
        $this->assertSame(200, $this->pedir(self::PANEL, secreto: self::OWNER, env: $env)[0]);
    }

    public function testTheReviewerSeesTheQueueButNotWhoThePersonIsNorTheProof(): void
    {
        $this->pedirUna('s-cola');

        [$codigo, $body] = $this->pedir(self::PANEL, secreto: self::REVISOR);

        $this->assertSame(200, $codigo);
        $this->assertStringContainsString('s-cola', $body, 'the form carries the id of the request');
        $this->assertStringContainsString('href="/' . self::PERSONA . '/"', $body, 'the persona only as an id and the visitor\'s page');
        $this->assertStringNotContainsString('Rosa', $body);
        $this->assertStringNotContainsString('Excluible', $body);
        $this->assertStringContainsString('Un familiar directo', $body);
        $this->assertStringContainsString('quien-pide', $body, 'the history says who did what');
        $this->assertSame(1, preg_match_all('/name="accion" value="verificar"/', $body) ? 1 : 0);
    }

    public function testTheReviewerIsNotTheOwnerAndEntersNothingThatIsTheOwnersAlone(): void
    {
        foreach (['/0/', '/0/3/', '/0/4/', '/0/1/'] as $privada) {
            $this->assertSame(401, $this->pedir($privada, secreto: self::REVISOR)[0], $privada);
        }
        $this->assertSame(200, $this->pedir('/0/3/', secreto: self::OWNER)[0], 'the owner does');
    }

    public function testVerifyingHidesThePersonAndRevokingShowsHerAgainAndTheHistoryNamesWhoActed(): void
    {
        $this->pedirUna('s-ciclo');
        $this->assertStringContainsString('Rosa', $this->paginaDeLaPersona());
        [$sid, $token] = $this->formulario(self::PANEL, self::REVISOR);

        $this->pedirUna('s-vigor', self::PERSONA + 1); // another persona: only one request may be open for each
        $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'verificar', 'exclusion' => 's-vigor', 'prueba' => 'Cédula.'], $sid, secreto: self::REVISOR);
        $enVigor = $this->pedir(self::PANEL, secreto: self::REVISOR)[1];
        $this->assertStringContainsString('<h2>En vigor (1)</h2>', $enVigor);
        $this->assertSame(1, substr_count($enVigor, 'name="accion" value="revocar"'), 'one revoke form for the one in force');
        $this->assertSame(1, substr_count($enVigor, 'value="s-vigor"'));
        $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'revocar', 'exclusion' => 's-vigor'], $sid, secreto: self::REVISOR);

        $verificar = $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'verificar', 'exclusion' => 's-ciclo', 'prueba' => "Cédula vista.\nCoincide."], $sid, secreto: self::REVISOR);
        $this->assertSame(303, $verificar[0]);
        $this->assertSame('activa', $this->repo()->find('s-ciclo')['estado']);
        $this->assertStringNotContainsString('Rosa', $this->paginaDeLaPersona(), 'verified: a visitor no longer reads her name');

        $revocar = $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'revocar', 'exclusion' => 's-ciclo'], $sid, secreto: self::OWNER);
        $this->assertSame(303, $revocar[0]);
        $this->assertStringContainsString('Rosa', $this->paginaDeLaPersona(), 'revoked: she shows again');

        // Once verified it is in the «En vigor» list, with its revoke form; once revoked it is on no list.
        $this->assertStringNotContainsString('s-ciclo', $this->pedir(self::PANEL, secreto: self::REVISOR)[1]);
        $this->assertSame(
            [['solicitada', 'quien-pide'], ['verificada', 'revisor'], ['revocada', 'propietario']],
            array_map(static fn(array $e): array => [$e['tipo'], $e['actor']], $this->repo()->eventos('s-ciclo'))
        );
    }

    public function testRejectingKeepsTheReasonOfTheListAndHidesNobody(): void
    {
        $this->pedirUna('s-rechazo');
        [$sid, $token] = $this->formulario(self::PANEL, self::REVISOR);

        $r = $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'rechazar', 'exclusion' => 's-rechazo', 'razon' => 'sin_prueba_suficiente'], $sid, secreto: self::REVISOR);

        $this->assertSame(303, $r[0]);
        $fila = $this->repo()->find('s-rechazo');
        $this->assertSame(['rechazada', 'sin_prueba_suficiente'], [$fila['estado'], $fila['razon']]);
    }

    public function testWhatIsNotValidOrNotInTheRightStateChangesNothing(): void
    {
        $this->pedirUna('s-mal');
        [$sid, $token] = $this->formulario(self::PANEL, self::REVISOR);
        $antes = [$this->repo()->find('s-mal'), $this->repo()->eventos('s-mal')];

        $this->assertSame(403, $this->pedir(self::PANEL, 'POST', ['csrf_token' => 'x', 'accion' => 'verificar', 'exclusion' => 's-mal', 'prueba' => 'ok'], $sid, secreto: self::REVISOR)[0], 'wrong CSRF token');
        $this->assertSame(403, $this->pedir(self::PANEL, 'POST', ['accion' => 'verificar', 'exclusion' => 's-mal', 'prueba' => 'ok'], $sid, secreto: self::REVISOR)[0], 'no CSRF token');
        foreach ([
            ['accion' => 'borrar_todo', 'exclusion' => 's-mal'],
            ['accion' => '', 'exclusion' => 's-mal'],
            ['accion' => 'verificar', 'exclusion' => ''],
            ['accion' => 'verificar', 'exclusion' => str_repeat('x', 65), 'prueba' => 'ok'],
            ['accion' => 'verificar', 'exclusion' => 's-mal', 'prueba' => '   '],
            ['accion' => 'verificar', 'exclusion' => 's-mal', 'prueba' => str_repeat('x', 1001)],
            ['accion' => 'rechazar', 'exclusion' => 's-mal', 'razon' => 'No es de esa religión'],
            ['accion' => 'rechazar', 'exclusion' => 's-mal', 'razon' => ''],
        ] as $mal) {
            $this->assertSame(400, $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token] + $mal, $sid, secreto: self::REVISOR)[0], json_encode($mal, JSON_THROW_ON_ERROR));
        }
        $this->assertSame(404, $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'verificar', 'exclusion' => 'no-existe', 'prueba' => 'ok'], $sid, secreto: self::REVISOR)[0]);
        $this->assertSame(404, $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'revocar', 'exclusion' => 's-mal'], $sid, secreto: self::REVISOR)[0], 'revoking one that is not in force');

        $this->assertSame($antes, [$this->repo()->find('s-mal'), $this->repo()->eventos('s-mal')], 'none of the above changed it');
    }

    public function testTheLogNamesTheActionAndTheActorButNeverTheProofNorThePerson(): void
    {
        $this->pedirUna('s-log');
        [$sid, $token] = $this->formulario(self::PANEL, self::REVISOR);
        $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'accion' => 'verificar', 'exclusion' => 's-log', 'prueba' => 'Cédula 12345678 de Rosa Excluible'], $sid, secreto: self::REVISOR);

        $log = $this->registro();

        $this->assertStringContainsString('exclusión resuelta', $log);
        $this->assertStringNotContainsString('12345678', $log);
        $this->assertStringNotContainsString('Excluible', $log);
        $this->assertStringNotContainsString((string)self::PERSONA, $log);
    }

    public function testTheReviewersSessionKeepsThemInAndIsNotTheOwners(): void
    {
        $this->pedirUna('s-sesion');
        [$sid] = $this->formulario(self::PANEL, self::REVISOR);

        // With the session and no header: still the reviewer.
        $this->assertSame(200, $this->pedir(self::PANEL, sid: $sid)[0]);
        // But the session never opens what is the owner's.
        $this->assertSame(401, $this->pedir('/0/3/', sid: $sid)[0]);
        // And rotating the reviewer's secret closes it.
        $this->assertSame(401, $this->pedir(self::PANEL, sid: $sid, env: ['REVISOR_TOKEN' => 'otro-token-del-revisor-0123456789'])[0]);
    }

    public function testAWrongCredentialLeavesALineButNeverTheCredentialAndAskingWithoutOneDoesNot(): void
    {
        $log = fn(): string => $this->registro();
        $linea = 'Credencial rechazada en una página privada';
        $antes = substr_count($log(), $linea);

        $this->assertSame(401, $this->pedir(self::PANEL)[0], 'the first ask of a browser, with no credential');
        $this->assertSame($antes, substr_count($log(), $linea), 'it is not a failed attempt');

        $mala = 'intento-fallido-con-este-texto-0123';
        $this->assertSame(401, $this->pedir(self::PANEL, secreto: $mala)[0]);
        $this->assertSame($antes + 1, substr_count($log(), $linea));
        $this->assertStringNotContainsString($mala, $log(), 'never the credential');

        $this->assertSame(401, $this->pedir('/0/3/', secreto: $mala)[0], 'the owner\'s pages too');
        $this->assertSame($antes + 2, substr_count($log(), $linea));
        $this->assertSame(200, $this->pedir(self::PANEL, secreto: self::REVISOR)[0]);
        $this->assertSame($antes + 2, substr_count($log(), $linea), 'a right one leaves nothing');
    }
}
