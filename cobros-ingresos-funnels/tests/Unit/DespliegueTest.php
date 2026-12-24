<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * deploy/desplegar-vps.sh, con rsync y tar de verdad contra carpetas temporales. El script saca su origen de donde
 * esta, asi que se lo copia a un proyecto falso: no toca el proyecto real. Se omite si el sistema no trae rsync.
 */
final class DespliegueTest extends TestCase
{
    private string $raiz;
    private string $origen;
    private string $destino;
    private string $respaldos;

    protected function setUp(): void
    {
        if (trim((string) shell_exec('command -v rsync')) === '') {
            self::markTestSkipped('Hace falta rsync.');
        }

        $this->raiz = sys_get_temp_dir() . '/despliegue-' . bin2hex(random_bytes(4));
        $this->origen = $this->raiz . '/origen';
        $this->destino = $this->raiz . '/destino';
        $this->respaldos = $this->raiz . '/respaldos';

        mkdir($this->origen . '/deploy', 0755, true);
        mkdir($this->origen . '/public', 0755, true);
        mkdir($this->origen . '/vendor', 0755, true);
        mkdir($this->origen . '/datos/dinamicos/respaldos', 0755, true);
        copy(dirname(__DIR__, 2) . '/deploy/desplegar-vps.sh', $this->origen . '/deploy/desplegar-vps.sh');
        file_put_contents($this->origen . '/public/index.php', '<?php // version nueva, mas larga');
        file_put_contents($this->origen . '/vendor/autoload.php', 'del desarrollo');
        file_put_contents($this->origen . '/.env', 'CLAVE_DE_DESARROLLO');
        file_put_contents($this->origen . '/datos/dinamicos/respaldos/base-20260101-000000.dump', 'volcado local');
    }

    protected function tearDown(): void
    {
        if (isset($this->raiz) && is_dir($this->raiz)) {
            shell_exec('rm -rf ' . escapeshellarg($this->raiz));
        }
    }

    /** @return array{codigo: int, salida: string} */
    private function desplegar(string ...$argumentos): array
    {
        $comando = 'umask 022; bash ' . escapeshellarg($this->origen . '/deploy/desplegar-vps.sh') . ' '
            . implode(' ', array_map('escapeshellarg', $argumentos)) . ' 2>&1';
        $salida = [];
        exec($comando, $salida, $codigo);

        return ['codigo' => $codigo, 'salida' => implode("\n", $salida)];
    }

    /** Un destino que ya tiene una version vieja, su .env, un archivo ajeno y los respaldos de la base. */
    private function destinoConLoQueYaHabia(): void
    {
        mkdir($this->destino . '/public', 0755, true);
        mkdir($this->destino . '/vendor', 0755, true);
        mkdir($this->destino . '/datos/dinamicos/respaldos', 0755, true);
        file_put_contents($this->destino . '/public/index.php', '<?php // viejo');
        file_put_contents($this->destino . '/ajeno.txt', 'no es del proyecto');
        file_put_contents($this->destino . '/.env', 'CLAVE_DEL_SERVIDOR');
        file_put_contents($this->destino . '/vendor/del-servidor.php', 'x');
        file_put_contents($this->destino . '/datos/dinamicos/respaldos/base-20251201-030000.dump', 'datos personales');
    }

    /** @return list<string> */
    private function contenidoDelRespaldo(): array
    {
        $archivos = glob($this->respaldos . '/*.tar.gz') ?: [];
        self::assertCount(1, $archivos, 'tenia que quedar un respaldo del destino');

        return array_values(array_filter(explode("\n", (string) shell_exec('tar -tzf ' . escapeshellarg($archivos[0])))));
    }

    public function testSinAplicarSoloSimulaYNoCreaNada(): void
    {
        $r = $this->desplegar('--destino=' . $this->destino);

        self::assertSame(0, $r['codigo'], $r['salida']);
        self::assertStringContainsString('SIMULACIÓN', $r['salida']);
        self::assertDirectoryDoesNotExist($this->destino);
        self::assertDirectoryDoesNotExist($this->respaldos);
    }

    public function testAplicarSinDestinoSeNiega(): void
    {
        $r = $this->desplegar('--aplicar');

        self::assertSame(1, $r['codigo']);
        self::assertStringContainsString('--destino', $r['salida']);
    }

    public function testElRespaldoPrevioEsPrivadoYNoTraeLosVolcadosNiVendor(): void
    {
        $this->destinoConLoQueYaHabia();

        $r = $this->desplegar('--destino=' . $this->destino, '--respaldos=' . $this->respaldos, '--aplicar');

        self::assertSame(0, $r['codigo'], $r['salida']);
        $tar = (glob($this->respaldos . '/*.tar.gz') ?: [''])[0];
        self::assertSame('700', substr(sprintf('%o', fileperms($this->respaldos)), -3), 'la carpeta de respaldos es solo de quien despliega');
        self::assertSame('600', substr(sprintf('%o', fileperms($tar)), -3), 'el respaldo trae el .env: solo lo lee quien despliega');

        $contenido = $this->contenidoDelRespaldo();
        self::assertContains('./.env', $contenido, 'sirve para volver atras: trae el .env que habia');
        self::assertContains('./ajeno.txt', $contenido);
        self::assertSame([], array_values(preg_grep('/\.dump$|\/vendor\//', $contenido) ?: []), 'ni los volcados de la base ni vendor/');
    }

    public function testCopiaElCodigoPeroNoPisaNiBorraLoDelServidor(): void
    {
        $this->destinoConLoQueYaHabia();

        $r = $this->desplegar('--destino=' . $this->destino, '--respaldos=' . $this->respaldos, '--aplicar');

        self::assertSame(0, $r['codigo'], $r['salida']);
        self::assertSame('<?php // version nueva, mas larga', file_get_contents($this->destino . '/public/index.php'));
        self::assertSame('CLAVE_DEL_SERVIDOR', file_get_contents($this->destino . '/.env'), 'el .env del servidor no se toca');
        self::assertSame('no es del proyecto', file_get_contents($this->destino . '/ajeno.txt'), 'nunca borra');
        self::assertFileDoesNotExist($this->destino . '/vendor/autoload.php', 'el vendor/ del desarrollo no se sube');
        self::assertFileExists($this->destino . '/vendor/del-servidor.php');
        self::assertFileExists($this->destino . '/datos/dinamicos/respaldos/base-20251201-030000.dump');
        self::assertFileDoesNotExist($this->destino . '/datos/dinamicos/respaldos/base-20260101-000000.dump', 'los volcados locales no se copian al servidor');
    }

    /** Carpetas que se pisan entre si: copiar el proyecto dentro de si mismo, o dejar el respaldo (que trae el .env) en la carpeta desplegada. */
    public function testSeNiegaSiLasCarpetasEstanUnaDentroDeOtra(): void
    {
        $this->destinoConLoQueYaHabia();
        $casos = [
            'destino dentro del origen' => ["--destino={$this->origen}/copia", "--respaldos={$this->respaldos}"],
            'destino igual al origen' => ["--destino={$this->origen}/", "--respaldos={$this->respaldos}"],
            'respaldos dentro del destino' => ["--destino={$this->destino}", "--respaldos={$this->destino}/public/copias"],
            'respaldos igual al destino' => ["--destino={$this->destino}", "--respaldos={$this->destino}"],
            'respaldos dentro del origen' => ["--destino={$this->destino}", "--respaldos={$this->origen}/copias"],
        ];
        foreach ($casos as $caso => $argumentos) {
            $resultado = $this->desplegar('--aplicar', ...$argumentos);

            self::assertSame(1, $resultado['codigo'], "{$caso}: {$resultado['salida']}");
            self::assertStringContainsString('dentro', $resultado['salida'], $caso);
        }
        self::assertDirectoryDoesNotExist($this->origen . '/copia');
        self::assertDirectoryDoesNotExist($this->destino . '/public/copias');
        self::assertStringEqualsFile($this->destino . '/public/index.php', '<?php // viejo', 'no se copio nada');
    }

    public function testUnDuenoQueNoExisteSeNiegaSinCopiar(): void
    {
        $r = $this->desplegar('--aplicar', "--destino={$this->destino}", "--respaldos={$this->respaldos}", '--dueno=no-existe-este-usuario');

        self::assertSame(1, $r['codigo'], $r['salida']);
        self::assertStringContainsString('No existe el usuario', $r['salida']);
        self::assertDirectoryDoesNotExist($this->destino);
    }

    /** Con sudo todo queda a nombre del usuario de la app, tambien en una carpeta que ya existia; sin sudo se niega antes de copiar. */
    public function testConDuenoLoCopiadoQuedaANombreDeLaApp(): void
    {
        $this->destinoConLoQueYaHabia();

        $r = $this->desplegar('--aplicar', "--destino={$this->destino}", "--respaldos={$this->respaldos}", '--dueno=nobody');

        if (fileowner($this->raiz) !== 0) {
            self::assertSame(1, $r['codigo'], $r['salida']);
            self::assertStringContainsString('necesita sudo', $r['salida']);
            self::assertStringEqualsFile($this->destino . '/public/index.php', '<?php // viejo', 'no se copio nada');

            return;
        }
        self::assertSame(0, $r['codigo'], $r['salida']);
        $uid = (int) shell_exec('id -u nobody');
        foreach (['', '/public', '/public/index.php', '/deploy/desplegar-vps.sh'] as $ruta) {
            self::assertSame($uid, fileowner($this->destino . $ruta), $ruta);
        }
        self::assertSame(0, fileowner($this->destino . '/.env'), 'lo que no se copia no cambia de dueño');
    }

    /** Un nombre que solo empieza igual ("destino-respaldos") no esta dentro de "destino". */
    public function testUnaCarpetaHermanaConNombreParecidoSeAcepta(): void
    {
        $this->destinoConLoQueYaHabia();

        $resultado = $this->desplegar('--aplicar', "--destino={$this->destino}", "--respaldos={$this->destino}-respaldos");

        self::assertSame(0, $resultado['codigo'], $resultado['salida']);
    }
}
