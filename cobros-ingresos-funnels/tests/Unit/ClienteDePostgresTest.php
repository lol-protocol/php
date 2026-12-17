<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Respaldo\ClienteDePostgres;
use App\Respaldo\RespaldoFallido;
use PHPUnit\Framework\TestCase;

/**
 * El cliente de PostgreSQL de un respaldo, con programas falsos (scripts de shell) para no depender de pg_dump:
 * lo que importa aqui es que la clave llega por el entorno y que nunca sale en un mensaje, aunque el programa la repita.
 */
final class ClienteDePostgresTest extends TestCase
{
    private const CLAVE = 'clave-secreta-de-prueba-4711';

    private string $carpeta;

    protected function setUp(): void
    {
        $this->carpeta = sys_get_temp_dir() . '/cliente-pg-' . bin2hex(random_bytes(4));
        mkdir($this->carpeta, 0700);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->carpeta . '/*') ?: [] as $archivo) {
            unlink($archivo);
        }
        rmdir($this->carpeta);
    }

    private function programa(string $nombre, string $cuerpo): string
    {
        $ruta = $this->carpeta . '/' . $nombre;
        file_put_contents($ruta, "#!/bin/sh\n" . $cuerpo . "\n");
        chmod($ruta, 0700);

        return $ruta;
    }

    private function cliente(string $pgDump, string $pgRestore = 'pg_restore'): ClienteDePostgres
    {
        return new ClienteDePostgres(
            ['host' => '127.0.0.1', 'port' => '5432', 'nombre' => 'base', 'usuario' => 'u', 'clave' => self::CLAVE],
            $pgDump,
            $pgRestore
        );
    }

    public function testSiElProgramaRepiteLaClaveNoSaleEnElMensaje(): void
    {
        $pgDump = $this->programa('pg_dump', 'echo "fallo con la clave $PGPASSWORD en la conexion" >&2; exit 3');

        try {
            $this->cliente($pgDump)->volcar($this->carpeta . '/destino');
            self::fail('pg_dump terminó con 3: tenía que fallar');
        } catch (RespaldoFallido $e) {
            self::assertStringContainsString('pg_dump terminó con el código 3', $e->getMessage());
            self::assertStringContainsString('fallo con la clave', $e->getMessage(), 'el detalle del programa sí se muestra');
            self::assertStringNotContainsString(self::CLAVE, $e->getMessage());
            self::assertStringContainsString('********', $e->getMessage());
        }
    }

    public function testLaClaveLlegaPorElEntornoYNoPorLaLineaDeComandos(): void
    {
        $pgDump = $this->programa('pg_dump', 'printf "%s" "$PGPASSWORD" > "' . $this->carpeta . '/clave-vista"; printf "%s" "$*" > "' . $this->carpeta . '/argumentos"');

        $this->cliente($pgDump)->volcar($this->carpeta . '/destino');

        self::assertSame(self::CLAVE, file_get_contents($this->carpeta . '/clave-vista'), 'la clave viaja en PGPASSWORD');
        self::assertStringNotContainsString(self::CLAVE, (string) file_get_contents($this->carpeta . '/argumentos'), 'y no en los argumentos (se verian con ps)');
        self::assertStringContainsString('--file=' . $this->carpeta . '/destino', (string) file_get_contents($this->carpeta . '/argumentos'));
    }

    public function testUnProgramaQueNoExisteSeExplica(): void
    {
        $this->expectException(RespaldoFallido::class);
        $this->expectExceptionMessage('No se pudo ejecutar');
        $this->cliente($this->carpeta . '/no-existe')->volcar($this->carpeta . '/destino');
    }

    public function testUnRespaldoSinDatosDeTablasNoPasaLaComprobacion(): void
    {
        $archivo = $this->carpeta . '/r.dump';
        file_put_contents($archivo, 'algo');
        $pgRestore = $this->programa('pg_restore', 'echo "; solo el indice, sin datos"');

        $this->expectException(RespaldoFallido::class);
        $this->expectExceptionMessage('no trae los datos de ninguna tabla');
        $this->cliente('pg_dump', $pgRestore)->comprobar($archivo);
    }

    public function testUnRespaldoConDatosDeTablasPasaLaComprobacion(): void
    {
        $archivo = $this->carpeta . '/r.dump';
        file_put_contents($archivo, 'algo');
        $pgRestore = $this->programa('pg_restore', 'echo "123; 0 456 TABLE DATA public clientes u"');

        $this->cliente('pg_dump', $pgRestore)->comprobar($archivo);
        self::addToAssertionCount(1);
    }

    public function testUnArchivoVacioNoPasaLaComprobacion(): void
    {
        $archivo = $this->carpeta . '/vacio.dump';
        file_put_contents($archivo, '');

        $this->expectException(RespaldoFallido::class);
        $this->expectExceptionMessage('ningún archivo, o lo dejó vacío');
        $this->cliente('pg_dump')->comprobar($archivo);
    }
}
