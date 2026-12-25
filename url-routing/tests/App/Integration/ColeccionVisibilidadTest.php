<?php

declare(strict_types=1);

namespace Tests\App\Integration;

use PHPUnit\Framework\TestCase;
use Tests\Support\ConPeticiones;

/** /{colección}/2/ de extremo a extremo: solo el propietario publica un árbol o lo hace privado, y con él a su gente. */
final class ColeccionVisibilidadTest extends TestCase
{
    use ConPeticiones;

    protected const PREFIJO_DE_LA_BASE = 'url-routing-visibilidad';
    protected const HOST = 'tudominio.local';
    private const TOKEN = 'token-de-prueba-0123456789';
    private const PUBLICA = '/1048293/';
    private const PRIVADA = '/1048294/';
    private const JOSE = '/6128473101/';

    protected function entornoBase(): array
    {
        return ['OWNER_TOKEN' => self::TOKEN];
    }

    private function publicas(): int
    {
        return (int)$this->db()->fetchValue('SELECT COUNT(*) FROM colecciones WHERE publica');
    }

    public function testTheOwnerMakesATreePrivateAndPublishesItAgain(): void
    {
        $this->assertStringContainsString('José García Álvarez', $this->pedir(self::JOSE)[1]);
        [$sid, $token] = $this->formulario(self::PUBLICA . '2/', self::TOKEN);
        $enviar = fn(string $valor): int => $this->pedir(self::PUBLICA . '2/', 'POST', ['csrf_token' => $token, 'publica' => $valor], $sid, self::TOKEN)[0];
        $pagina = fn(): string => $this->pedir(self::PUBLICA . '2/', secreto: self::TOKEN)[1];
        $this->assertStringContainsString('4 de sus 9 personas', $pagina());
        $this->assertStringContainsString('Hacerla privada', $pagina());

        $this->assertSame(303, $enviar('no'));
        $this->assertSame(404, $this->pedir(self::PUBLICA)[0]);
        $this->assertStringNotContainsString('José', $this->pedir(self::JOSE)[1], 'the people only it holds go with it');
        $this->assertStringContainsString('0 de sus 9 personas', $pagina());
        $this->assertStringContainsString('Publicar la colección', $pagina());

        $this->assertSame(303, $enviar('si'));
        $this->assertSame(200, $this->pedir(self::PUBLICA)[0]);
        $this->assertStringContainsString('José García Álvarez', $this->pedir(self::JOSE)[1]);
        $this->assertNull($this->db()->fetchValue('SELECT actualizado_en FROM colecciones WHERE id = 1048293'), 'who sees it is not a change of content');
        $this->assertStringNotContainsString('Familia', $this->registro(), 'the log never names the tree');
    }

    public function testNobodyElsePublishesNorLearnsThatAPrivateTreeExists(): void
    {
        $antes = $this->publicas();
        $this->assertSame(404, $this->pedir(self::PRIVADA . '2/', 'POST', ['publica' => 'si'])[0]);
        $this->assertSame($this->pedir('/1048200/2/', 'POST', ['publica' => 'si'])[0], $this->pedir(self::PRIVADA . '2/', 'POST', ['publica' => 'si'])[0], 'like one that does not exist');
        $this->assertSame(401, $this->pedir(self::PUBLICA . '2/', 'POST', ['publica' => 'no'])[0]);
        $this->assertSame(405, $this->pedir(self::PRIVADA . '2/', 'PUT', secreto: self::TOKEN)[0]);

        [$sid, $token] = $this->formulario(self::PRIVADA . '2/', self::TOKEN);
        $enviar = fn(array $datos): int => $this->pedir(self::PRIVADA . '2/', 'POST', $datos, $sid, self::TOKEN)[0];
        $this->assertSame(403, $enviar(['publica' => 'si']), 'no token');
        $this->assertSame(400, $enviar(['csrf_token' => $token, 'publica' => 'quizas']));
        $this->assertSame(400, $enviar(['csrf_token' => $token]));
        $this->assertSame($antes, $this->publicas(), 'none of them changed anything');
    }
}
