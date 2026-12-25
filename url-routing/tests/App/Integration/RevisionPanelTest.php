<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use App\Repositories\Genealogy\RevisionRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\ConPeticiones;

/** /0/5/ de extremo a extremo: solo el propietario lee los textos sin revisar, y decide cuáles ve un visitante. */
final class RevisionPanelTest extends TestCase
{
    use ConPeticiones;

    protected const PREFIJO_DE_LA_BASE = 'url-routing-revision';
    protected const HOST = 'tudominio.local';
    private const TOKEN = 'token-de-prueba-0123456789';
    private const PANEL = '/0/5/';
    private const LLEGADA = 'suceso:412000005';
    private const VIAJE = 'suceso:412000016';

    protected function entornoBase(): array
    {
        return ['OWNER_TOKEN' => self::TOKEN];
    }

    /** @return array<string, string> «tipo:id» => huella, as the form sends them */
    private function enEspera(string ...$claves): array
    {
        foreach ($claves as $clave) {
            [$tipo, $id] = explode(':', $clave);
            (new RevisionRepository($this->db()))->reabrir($tipo, (int)$id);
        }
        $huellas = [];
        foreach ((new RevisionRepository($this->db()))->pendientes() as $t) {
            $huellas["{$t['tipo']}:{$t['id']}"] = $t['huella'];
        }

        return $huellas;
    }

    public function testNobodyButTheOwnerReadsOrDecides(): void
    {
        $huellas = $this->enEspera(self::LLEGADA);

        [$codigo, $cuerpo] = $this->pedir(self::PANEL);
        $this->assertSame(401, $codigo);
        $this->assertStringNotContainsString('Llega a Guadalajara', $cuerpo);
        $this->assertSame(401, $this->pedir(self::PANEL, 'POST', ['huella' => $huellas, 'resto' => 'publicar'])[0]);
        [$sid] = $this->formulario(self::PANEL, self::TOKEN);
        $this->assertSame(403, $this->pedir(self::PANEL, 'POST', ['huella' => $huellas, 'resto' => 'publicar', 'csrf_token' => 'x'], $sid, self::TOKEN)[0]);
        $this->assertStringNotContainsString('Llega a Guadalajara', $this->pedir('/412000005/')[1], 'nothing was published');
    }

    public function testTheOwnerPublishesOneAndLeavesTheOtherWaiting(): void
    {
        $huellas = $this->enEspera(self::LLEGADA, self::VIAJE);
        [$sid, $token] = $this->formulario(self::PANEL, self::TOKEN);
        $pagina = $this->pedir(self::PANEL, secreto: self::TOKEN)[1];
        $this->assertStringContainsString('Esperan 2.', $pagina);
        $this->assertStringContainsString('Llega a Guadalajara desde Oviedo.', $pagina);

        $enviar = fn(array $datos): int => $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token] + $datos, $sid, self::TOKEN)[0];
        $this->assertSame(303, $enviar(['huella' => $huellas, 'decision' => [self::LLEGADA => 'publicar', self::VIAJE => '']]));
        $this->assertStringContainsString('Llega a Guadalajara', $this->pedir('/412000005/')[1]);
        $this->assertSame([self::VIAJE], array_keys($this->enEspera()));

        $this->assertSame(303, $enviar(['huella' => $huellas, 'resto' => 'publicar']), 'the rest of the page at once');
        $this->assertSame([], $this->enEspera());

        $this->assertSame(303, $enviar(['reabrir' => self::LLEGADA]));
        $this->assertStringNotContainsString('Llega a Guadalajara', $this->pedir('/412000005/')[1]);
        $this->assertStringNotContainsString('Guadalajara', $this->registro(), 'the log never quotes a text');
    }

    public function testItRefusesWhatTheFormDoesNotSend(): void
    {
        $huellas = $this->enEspera(self::LLEGADA);
        [$sid, $token] = $this->formulario(self::PANEL, self::TOKEN);
        foreach ([
            'unknown decision' => ['huella' => $huellas, 'decision' => [self::LLEGADA => 'borrar']],
            'decision as an array' => ['huella' => $huellas, 'decision' => [self::LLEGADA => ['publicar']]],
            'unknown type' => ['huella' => ['persona:6128473101' => 'x'], 'resto' => 'publicar'],
            'not an id' => ['huella' => ['suceso:1 OR 1=1' => 'x'], 'resto' => 'publicar'],
            'reopening nothing' => ['reabrir' => 'suceso:1'],
            'reopening another table' => ['reabrir' => 'usuario:1'],
        ] as $caso => $datos) {
            $this->assertSame(400, $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token] + $datos, $sid, self::TOKEN)[0], $caso);
        }
        $this->assertSame(303, $this->pedir(self::PANEL, 'POST', ['csrf_token' => $token, 'huella' => [self::LLEGADA => 'otra'], 'resto' => 'publicar'], $sid, self::TOKEN)[0]);
        $this->assertSame([self::LLEGADA], array_keys($this->enEspera()), 'a text that is not the one on the page is not published');
    }
}
