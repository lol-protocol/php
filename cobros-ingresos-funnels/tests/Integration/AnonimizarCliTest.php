<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Nucleo\Database;
use App\Repositories\Clientes\ClienteRepository;
use PHPUnit\Framework\TestCase;

/**
 * bin/anonimizar.php: los argumentos, lo que imprime y con que codigo termina. Se ejecuta de verdad en otro proceso, asi que el cliente
 * tiene que estar commiteado (no puede ser la transaccion de IntegracionTestCase): se crea uno de prueba y se borra al terminar, con su
 * auditoria. La salida nunca debe llevar nombre, email ni ciudad.
 */
final class AnonimizarCliTest extends TestCase
{
    private int $id;
    private string $email;

    protected function setUp(): void
    {
        $this->email = 'cli-anon-' . uniqid() . '@example.com';
        $this->id = (new ClienteRepository())->crear([
            'nombre' => 'Zulema Delacli', 'email' => $this->email, 'segmento' => 'general', 'fecha_alta' => date('Y-m-d'), 'pais_codigo' => 'AR',
            'ciudad' => 'Villa Delacli', 'idioma' => 'Espanol', 'genero' => 'No especifica', 'fecha_nacimiento' => date('Y-m-d', strtotime('-40 years')),
        ]);
    }

    protected function tearDown(): void
    {
        $db = Database::connection();
        $db->exec("DELETE FROM auditoria WHERE entidad = 'cliente' AND entidad_id = {$this->id}");
        $db->exec("DELETE FROM clientes WHERE id = {$this->id}");   // datos_anonimizados cae en cascada
    }

    /**
     * @param list<string> $argumentos
     * @return array{codigo: int, salida: string, errores: string}
     */
    private function ejecutar(array $argumentos): array
    {
        $raiz = dirname(__DIR__, 2);
        $proceso = proc_open([PHP_BINARY, $raiz . '/bin/anonimizar.php', ...$argumentos], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tuberias, $raiz, getenv());
        self::assertIsResource($proceso);
        $salida = (string) stream_get_contents($tuberias[1]);
        $errores = (string) stream_get_contents($tuberias[2]);
        fclose($tuberias[1]);
        fclose($tuberias[2]);

        return ['codigo' => proc_close($proceso), 'salida' => $salida, 'errores' => $errores];
    }

    private function nombreGuardado(): string
    {
        return (string) Database::connection()->query("SELECT nombre FROM clientes WHERE id = {$this->id}")->fetchColumn();
    }

    private static function sinDatosPersonales(string $texto): void
    {
        foreach (['Zulema', 'Delacli', '@example.com'] as $dato) {
            self::assertStringNotContainsString($dato, $texto, "la salida lleva «{$dato}»");
        }
    }

    public function testAnonimizaConElEmailYNoImprimeDatosPersonales(): void
    {
        $r = $this->ejecutar([(string) $this->id, '--confirmar=' . strtoupper($this->email)]);

        self::assertSame(0, $r['codigo'], $r['salida'] . $r['errores']);
        self::assertStringContainsString("Cliente #{$this->id}: anonimizado", $r['salida']);
        self::assertStringContainsString("--deshacer", $r['salida'], 'dice como volver atras');
        self::sinDatosPersonales($r['salida'] . $r['errores']);
        self::assertSame("Cliente anonimizado #{$this->id}", $this->nombreGuardado());

        $audit = (string) Database::connection()->query("SELECT string_agg(detalle, ' | ') FROM auditoria WHERE entidad = 'cliente' AND entidad_id = {$this->id}")->fetchColumn();
        self::assertStringContainsString('por la línea de comandos', $audit);
        self::sinDatosPersonales($audit);
    }

    public function testConUnEmailEquivocadoNoAnonimiza(): void
    {
        $r = $this->ejecutar([(string) $this->id, '--confirmar=otro@example.com']);

        self::assertSame(1, $r['codigo']);
        self::assertStringContainsString('no es el del cliente', $r['salida']);
        self::assertSame('Zulema Delacli', $this->nombreGuardado());
    }

    public function testSimularNoCambiaNada(): void
    {
        $r = $this->ejecutar([(string) $this->id, '--simular']);

        self::assertSame(0, $r['codigo']);
        self::assertStringContainsString('se puede anonimizar', $r['salida']);
        self::sinDatosPersonales($r['salida']);
        self::assertSame('Zulema Delacli', $this->nombreGuardado());
    }

    public function testDeshacerDevuelveLosDatosYUnSegundoDeshacerDiceQueNoHayNada(): void
    {
        $this->ejecutar([(string) $this->id, '--confirmar=' . $this->email]);

        $r = $this->ejecutar([(string) $this->id, '--deshacer']);
        self::assertSame(0, $r['codigo'], $r['salida']);
        self::assertSame('Zulema Delacli', $this->nombreGuardado());

        $audit = (string) Database::connection()->query("SELECT string_agg(detalle, ' | ') FROM auditoria WHERE entidad = 'cliente' AND entidad_id = {$this->id} AND accion = 'deshacer'")->fetchColumn();
        self::assertSame("Cliente #{$this->id}: se deshizo la anonimización, por la línea de comandos.", $audit);

        $otra = $this->ejecutar([(string) $this->id, '--deshacer']);
        self::assertSame(1, $otra['codigo']);
        self::assertStringContainsString('no tiene una anonimización que deshacer', $otra['salida']);
    }

    public function testAnonimizarDosVecesDiceQueYaEstaYNoPisaLosOriginales(): void
    {
        $this->ejecutar([(string) $this->id, '--confirmar=' . $this->email]);

        $r = $this->ejecutar([(string) $this->id, '--confirmar=' . $this->email]);
        self::assertSame(1, $r['codigo']);
        self::assertStringContainsString('ya está anonimizado', $r['salida']);

        $this->ejecutar([(string) $this->id, '--deshacer']);
        self::assertSame('Zulema Delacli', $this->nombreGuardado(), 'los originales siguen siendo los verdaderos');
    }

    public function testConElPlazoVencidoNoSeDeshace(): void
    {
        $this->ejecutar([(string) $this->id, '--confirmar=' . $this->email]);
        Database::connection()->exec("UPDATE datos_anonimizados SET vence_en = now() - interval '1 minute' WHERE cliente_id = {$this->id}");

        $r = $this->ejecutar([(string) $this->id, '--deshacer']);

        self::assertSame(1, $r['codigo']);
        self::assertStringContainsString('el plazo de 7 días ya venció', $r['salida']);
        self::assertSame("Cliente anonimizado #{$this->id}", $this->nombreGuardado());
    }

    public function testUnClienteQueNoExisteTerminaConUno(): void
    {
        foreach (['--simular', '--deshacer', '--confirmar=a@b.com'] as $accion) {
            $r = $this->ejecutar(['2147483000', $accion]);
            self::assertSame(1, $r['codigo'], $accion);
            self::assertStringContainsString('no existe', $r['salida']);
        }
    }

    public function testLosArgumentosMalosTerminanConDos(): void
    {
        $casos = [
            [], ['--simular'], [(string) $this->id], ['abc', '--simular'], ['0', '--simular'], ['-5', '--simular'], ['2147483648', '--simular'],
            [(string) $this->id, '--simular', '--deshacer'], [(string) $this->id, '--simular', '--confirmar=a@b.com'],
            [(string) $this->id, '--confirmar='], [(string) $this->id, '--simular', '--simular'], [(string) $this->id, '7', '--simular'],
            [(string) $this->id, '--que-no-existe'],
        ];
        foreach ($casos as $argumentos) {
            $r = $this->ejecutar($argumentos);
            self::assertSame(2, $r['codigo'], implode(' ', $argumentos) . ': ' . $r['salida'] . $r['errores']);
            self::assertStringContainsString('Uso:', $r['errores']);
        }
        self::assertSame('Zulema Delacli', $this->nombreGuardado(), 'ningun argumento malo cambio nada');
    }

    public function testAyudaSaleConCeroEnLaSalidaNormal(): void
    {
        $r = $this->ejecutar(['--ayuda']);

        self::assertSame(0, $r['codigo']);
        self::assertStringContainsString('--confirmar=EMAIL', $r['salida']);
    }
}
