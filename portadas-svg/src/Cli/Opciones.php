<?php

declare(strict_types=1);

namespace PortadasSvg\Cli;

use PortadasSvg\Apoyo\Rutas;

/** Lo que pidió la persona en la línea de comandos, ya leído y comprobado. Ver `Cli` para el uso. */
final class Opciones
{
    /**
     * @param list<string> $rutas archivos JSON de libros
     * @param list<string> $listas listas CSV
     */
    private function __construct(
        public readonly array $rutas,
        public readonly array $listas,
        public readonly string $carpeta,
        public readonly bool $ayuda,
        public readonly bool $comprobar,
        public readonly bool $omitirErrores,
        public readonly bool $trazos,
        public readonly bool $incremental,
        public readonly bool $manifiesto,
        public readonly bool $json,
        public readonly bool $indice,
        public readonly ?string $extra,
        public readonly ?string $interruptores,
    ) {
    }

    /**
     * @param list<string> $argumentos los argumentos, sin el nombre del script
     * @throws UsoIncorrecto si una opción no existe, le falta su valor o no se puede combinar con otra
     */
    public static function desdeArgumentos(array $argumentos, string $raiz): self
    {
        $rutas = [];
        $listas = [];
        $carpeta = Rutas::salidaPorDefecto($raiz);
        $extra = null;
        $interruptores = null;
        $marcas = ['--help' => false, '--comprobar' => false, '--omitir-errores' => false, '--trazos' => false, '--incremental' => false, '--manifiesto' => false, '--json' => false, '--indice' => false];
        foreach ($argumentos as $argumento) {
            if ($argumento === '--help' || $argumento === '-h') {
                // La ayuda manda sobre el resto: no hace falta que lo demás esté bien.
                $marcas['--help'] = true;
                break;
            }
            if (isset($marcas[$argumento])) {
                $marcas[$argumento] = true;
            } elseif (($valor = ValorDeOpcion::de($argumento, '--interruptores', 'una carpeta', '--interruptores=../interruptores')) !== null) {
                $interruptores = $valor;
            } elseif (($valor = ValorDeOpcion::de($argumento, '--extra', 'una carpeta', '--extra=carpeta')) !== null) {
                if (!is_dir($valor)) {
                    throw new UsoIncorrecto("--extra necesita una carpeta que exista: --extra=carpeta (recibí «{$valor}»).");
                }
                $extra = $valor;
            } elseif (($valor = ValorDeOpcion::de($argumento, '--salida', 'una carpeta', '--salida=carpeta')) !== null) {
                $carpeta = $valor;
            } elseif (($valor = ValorDeOpcion::de($argumento, '--lista', 'un archivo', '--lista=libros.csv')) !== null) {
                $listas[] = $valor;
            } elseif (str_starts_with($argumento, '-')) {
                throw new UsoIncorrecto("Opción desconocida: $argumento");
            } else {
                $rutas[] = $argumento;
            }
        }

        if (!$marcas['--help']) {
            CombinacionesDeOpciones::comprobar($marcas['--comprobar'], $rutas, $listas, $interruptores);
        }

        return new self(
            $rutas, $listas, $carpeta, $marcas['--help'], $marcas['--comprobar'], $marcas['--omitir-errores'], $marcas['--trazos'],
            $marcas['--incremental'], $marcas['--manifiesto'], $marcas['--json'], $marcas['--indice'], $extra, $interruptores,
        );
    }
}
