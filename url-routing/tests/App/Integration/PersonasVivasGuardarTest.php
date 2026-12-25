<?php

declare(strict_types=1);

namespace Tests\App\Integration;

/** Guardar quién vive: marcar a una persona como fallecida y volver a lo deducido, con su token CSRF. */
final class PersonasVivasGuardarTest extends PruebaDePersonasOcultas
{

    public function testTheOwnerCanMarkAPersonaAsDeceasedAndBackToDeduced(): void
    {
        try {
            $conectar = fn(string $metodo, string $cuerpo, ?string $sid) => $this->get(
                self::GENEALOGIA, self::PRIVACIDAD_CARLOS, $metodo, $cuerpo, $sid, self::TOKEN, self::basic(self::TOKEN)
            );
            [, $pagina, $sid] = $conectar('GET', '', null);
            preg_match('/name="csrf_token" value="([0-9a-f]+)"/', $pagina, $m);
            $token = $m[1];

            // Falleció: he is no longer said to be alive, but nothing says when he died, so he is still not shown.
            $this->assertSame(303, $conectar('POST', http_build_query(['csrf_token' => $token, 'viva' => 'no']), $sid)[0]);
            $this->assertEquals(0, $this->marcaVivaDeCarlos());
            $this->assertNotNull($this->marcaVivaDeCarlos());
            [$codigo, $visto] = $this->get(self::GENEALOGIA, self::CARLOS);
            $this->assertSame(200, $codigo);
            $this->assertStringContainsString('Persona privada', $visto);
            $this->assertStringNotContainsString('Carlos', $visto);
            $this->assertStringContainsString('Marcada como fallecida', $conectar('GET', '', $sid)[1]);

            // Vive: hidden again, whatever the dates say.
            $this->assertSame(303, $conectar('POST', http_build_query(['csrf_token' => $token, 'viva' => 'si']), $sid)[0]);
            $this->assertEquals(1, $this->marcaVivaDeCarlos());
            $this->assertStringNotContainsString('Carlos', $this->get(self::GENEALOGIA, self::CARLOS)[1]);

            // Deducir: the flag is cleared.
            $this->assertSame(303, $conectar('POST', http_build_query(['csrf_token' => $token, 'viva' => 'deducir']), $sid)[0]);
            $this->assertNull($this->marcaVivaDeCarlos());
        } finally {
            $this->restaurarMarcaDeCarlos();
        }
    }

    public function testSavingNeedsTheCsrfTokenAndAKnownValue(): void
    {
        try {
            $conectar = fn(string $cuerpo, ?string $sid) => $this->get(
                self::GENEALOGIA, self::PRIVACIDAD_CARLOS, 'POST', $cuerpo, $sid, self::TOKEN, self::basic(self::TOKEN)
            );
            [, $pagina, $sid] = $this->getConSesionDePropietario(self::PRIVACIDAD_CARLOS);
            preg_match('/name="csrf_token" value="([0-9a-f]+)"/', $pagina, $m);

            $this->assertSame(403, $conectar('viva=no', $sid)[0], 'no token');
            $this->assertSame(403, $conectar('csrf_token=incorrecto&viva=no', $sid)[0], 'wrong token');
            $this->assertSame(403, $conectar('csrf_token[]=x&viva=no', $sid)[0], 'token sent as an array');
            $this->assertSame(400, $conectar(http_build_query(['csrf_token' => $m[1], 'viva' => 'quizas']), $sid)[0], 'unknown value');
            $this->assertSame(400, $conectar(http_build_query(['csrf_token' => $m[1]]), $sid)[0], 'no value');
            $this->assertSame(400, $conectar('csrf_token=' . $m[1] . '&viva[]=no', $sid)[0], 'value sent as an array');
            $this->assertNull($this->marcaVivaDeCarlos(), 'none of them changed anything');
        } finally {
            $this->restaurarMarcaDeCarlos();
        }
    }

    public function testThePageToMarkWhoLivesAnswers404ForAPersonaThatDoesNotExist(): void
    {
        $this->assertSame(404, $this->getComoPropietario(self::GENEALOGIA, '/6128479999/5/')[0]);
    }

    /** @return array{int, string, string} [status, body, session id] of an owner's GET that starts a session. */
    private function getConSesionDePropietario(string $uri): array
    {
        return $this->get(self::GENEALOGIA, $uri, tokenConfigurado: self::TOKEN, autorizacion: self::basic(self::TOKEN));
    }
}
