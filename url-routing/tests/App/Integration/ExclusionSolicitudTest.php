<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use Tests\Support\PruebaDelFormularioDeExclusion;

/**
 * /q/{id}/ end to end: anyone can ask for a persona not to be shown, and the page answers the same whoever the id is:
 * it says neither which persona exist nor which are excluded. Its own database, like ExclusionPanelTest.
 */
final class ExclusionSolicitudTest extends PruebaDelFormularioDeExclusion
{
    public function testTheFormIsThereForAnyPersonaShapedIdAndAsksOnlyForAnEmailBesidesTheTwoLists(): void
    {
        foreach ([self::PERSONA, self::NO_EXISTE] as $id) {
            [$codigo, $body] = $this->pedir("/q/{$id}/");
            $this->assertSame(200, $codigo, (string)$id);
            $this->assertStringContainsString('<meta name="robots" content="noindex">', $body);
            $this->assertStringNotContainsString('Rosa', $body, 'it never names the persona');
            foreach (['name="solicitante"', 'name="motivo"', 'type="email" name="contacto"', 'heredero', 'name="csrf_token"'] as $campo) {
                $this->assertStringContainsString($campo, $body);
            }
            foreach (['name="nombre"', '<textarea', 'type="file"', 'name="prueba"'] as $no) {
                $this->assertStringNotContainsString($no, $body, 'nothing about the person, no proof: ' . $no);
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
        foreach (['solicitante' => 'el_vecino', 'motivo' => 'cualquiera', 'contacto' => 'no-es-un-correo'] as $campo => $malo) {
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
        $this->assertSame(self::CORREO, $this->repo()->contactoDe($fila['id']));
        $this->assertNull($this->repo()->bloqueoDe($fila['id']), 'the box was not ticked');
        $this->assertStringNotContainsString(self::CORREO, serialize([$fila, $this->repo()->eventos($fila['id'])]), 'the e-mail is apart: not in the request nor in its history');
        $this->assertSame([['solicitada', 'formulario']], array_map(
            static fn(array $e): array => [$e['tipo'], $e['actor']],
            $this->repo()->eventos($fila['id'])
        ));
        $this->assertSame(200, $this->pedir('/' . self::PERSONA . '/')[0]);
        $this->assertStringContainsString('Rosa', $this->pedir('/' . self::PERSONA . '/')[1], 'receiving it hides nothing by itself');
        $this->assertStringNotContainsString(self::PERSONA . '', $this->registro(), 'the log never names the persona');
        $this->assertStringNotContainsString(self::CORREO, $this->registro(), 'nor who asked');
    }

    public function testTickingTheBlockTellsTheReviewerAndHidesNothingYet(): void
    {
        $uri = '/q/' . self::PERSONA . '/';
        [$sid, $token] = $this->formulario($uri);
        $this->assertStringContainsString('name="bloqueo" value="1" checked', $this->pedir($uri, 'POST', ['motivo' => '', 'bloqueo' => '1'] + $this->valido($token), $sid)[1], 'a form with errors keeps it');
        $this->assertSame(303, $this->pedir($uri, 'POST', ['bloqueo' => '1'] + $this->valido($token), $sid)[0]);

        $bloqueo = $this->repo()->bloqueoDe($this->db()->fetchValue('SELECT id FROM exclusion'));
        $this->assertNotNull($bloqueo);
        $this->assertNull($bloqueo['aplicado_en']);
        $this->assertStringContainsString('Rosa', $this->pedir('/' . self::PERSONA . '/')[1], 'anyone could tick it');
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
            $this->assertStringNotContainsString(self::CORREO, $body, 'it does not repeat the e-mail');
            $normal = static fn(string $t): string => (string)preg_replace(['/\d{10}/', '/name="csrf_token" value="[^"]+"/'], ['ID', 'CSRF'], $t);
            $respuestas[] = [$codigo, $respuesta, $normal($body)];
        }
        $this->assertCount(1, array_unique(array_map('serialize', $respuestas)), 'the same status and redirect for an id that exists, one with a request open and one that does not');
        $this->assertSame(2, $this->cuantas(), 'one old and one new, none for the persona that does not exist');
        $this->assertSame(1, (int)$this->db()->fetchValue('SELECT COUNT(*) FROM exclusion_contacto'), 'an e-mail is kept only with its request');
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
}
