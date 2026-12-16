<?php

namespace Tests\PhoneDirectory;

use PHPUnit\Framework\TestCase;

/**
 * La conexión de bin/phonedir puede venir del entorno (PHONEDIR_DSN, PHONEDIR_USER y PHONEDIR_PASSWORD),
 * y una opción de la línea de comandos manda sobre él.
 */
class CliEntornoTest extends TestCase
{
	/** @var list<string> Archivos que crea la prueba, para borrarlos al terminar */
	private array $_archivos = [];

	protected function tearDown(): void
	{
		foreach ($this->_archivos as $ruta) {
			if (is_dir($ruta)) {
				array_map('unlink', glob($ruta . '/*') ?: []);
				rmdir($ruta);
			} else {
				@unlink($ruta);
			}
		}
	}

	/** Una ruta libre en la carpeta temporal (tempnam() crea el archivo y aquí solo se quiere el nombre). */
	private function _rutaLibre(string $sufijo): string
	{
		$base = tempnam(sys_get_temp_dir(), 'phonedir_env_');
		unlink($base);

		return $this->_archivos[] = $base . $sufijo;
	}

	/**
	 * Corre `php bin/phonedir …` con ese entorno (sin ninguna PHONEDIR_* heredada) y devuelve [código, salida].
	 *
	 * @param list<string> $argumentos
	 * @param array<string, string> $entorno
	 * @return array{0: int, 1: string}
	 */
	private function _ejecutar(array $argumentos, array $entorno, ?string $carpeta = null): array
	{
		$heredado = array_filter(getenv(), fn($clave) => !str_starts_with($clave, 'PHONEDIR_'), ARRAY_FILTER_USE_KEY);
		$binario = dirname(__DIR__, 2) . '/bin/phonedir';
		$proceso = proc_open(['php', $binario, ...$argumentos], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tuberias, $carpeta, $entorno + $heredado);
		$this->assertIsResource($proceso);

		$salida = stream_get_contents($tuberias[1]) . stream_get_contents($tuberias[2]);
		fclose($tuberias[1]);
		fclose($tuberias[2]);

		return [proc_close($proceso), $salida];
	}

	public function testElDsnPuedeVenirDelEntorno(): void
	{
		$ruta = $this->_rutaLibre('.sqlite');

		[$codigo, $salida] = $this->_ejecutar(['stats'], ['PHONEDIR_DSN' => 'sqlite:' . $ruta]);

		$this->assertSame(0, $codigo, $salida);
		$this->assertFileExists($ruta, 'la base se creó donde dice el entorno');
	}

	public function testLaOpcionMandaSobreElEntorno(): void
	{
		$delEntorno = $this->_rutaLibre('.sqlite');
		$delArgumento = $this->_rutaLibre('.sqlite');

		[$codigo, $salida] = $this->_ejecutar(['stats', '--dsn=sqlite:' . $delArgumento], ['PHONEDIR_DSN' => 'sqlite:' . $delEntorno]);

		$this->assertSame(0, $codigo, $salida);
		$this->assertFileExists($delArgumento);
		$this->assertFileDoesNotExist($delEntorno);
	}

	public function testUnaOpcionDeConexionSinValorSeTomaPorAusenteYUsaElEntorno(): void
	{
		$delEntorno = $this->_rutaLibre('.sqlite');

		[$codigo, $salida] = $this->_ejecutar(['stats', '--dsn'], ['PHONEDIR_DSN' => 'sqlite:' . $delEntorno]);

		$this->assertSame(0, $codigo, $salida);
		$this->assertFileExists($delEntorno, '«--dsn» sin valor no tapa lo que dice el entorno');
	}

	public function testSinEntornoNiOpcionUsaElArchivoPorOmisionEnLaCarpetaActual(): void
	{
		$carpeta = $this->_rutaLibre('_cwd');
		mkdir($carpeta);

		[$codigo, $salida] = $this->_ejecutar(['stats'], [], $carpeta);

		$this->assertSame(0, $codigo, $salida);
		$this->assertFileExists($carpeta . '/phonedirectory.sqlite');
	}
}
