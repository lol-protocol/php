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
            } elseif (($valor = self::valorDe($argumento, '--interruptores', 'una carpeta', '--interruptores=../interruptores')) !== null) {
                $interruptores = $valor;
            } elseif (($valor = self::valorDe($argumento, '--extra', 'una carpeta', '--extra=carpeta')) !== null) {
                if (!is_dir($valor)) {
                    throw new UsoIncorrecto("--extra necesita una carpeta que exista: --extra=carpeta (recibí «{$valor}»).");
                }
                $extra = $valor;
            } elseif (($valor = self::valorDe($argumento, '--salida', 'una carpeta', '--salida=carpeta')) !== null) {
                $carpeta = $valor;
            } elseif (($valor = self::valorDe($argumento, '--lista', 'un archivo', '--lista=libros.csv')) !== null) {
                $listas[] = $valor;
            } elseif (str_starts_with($argumento, '-')) {
                throw new UsoIncorrecto("Opción desconocida: $argumento");
            } else {
                $rutas[] = $argumento;
            }
        }

        if (!$marcas['--help']) {
            if ($marcas['--comprobar'] && ($rutas !== [] || $listas !== [])) {
                throw new UsoIncorrecto('--comprobar no admite archivos de libros ni listas.');
            }
            if ($marcas['--comprobar'] && $interruptores !== null) {
                throw new UsoIncorrecto('--comprobar no admite --interruptores: compara la salida guardada, que no depende del estado.');
            }
            if (!$marcas['--comprobar'] && $rutas === [] && $listas === []) {
                throw new UsoIncorrecto('Falta el archivo JSON del libro o una lista con --lista=.');
            }
        }

        return new self(
            $rutas, $listas, $carpeta, $marcas['--help'], $marcas['--comprobar'], $marcas['--omitir-errores'], $marcas['--trazos'],
            $marcas['--incremental'], $marcas['--manifiesto'], $marcas['--json'], $marcas['--indice'], $extra, $interruptores,
        );
    }

    /**
     * El valor de una opción con valor (`--salida=carpeta`), o null si el argumento es otro. Una opción sin su valor
     * (vacía, o sin el «=») no es una desconocida: es una que existe y se escribió mal.
     *
     * @param string $que qué espera la opción («una carpeta»), para el mensaje
     * @param string $ejemplo cómo se escribe bien, para el mensaje
     * @throws UsoIncorrecto
     */
    private static function valorDe(string $argumento, string $opcion, string $que, string $ejemplo): ?string
    {
        if ($argumento === $opcion) {
            throw new UsoIncorrecto("$opcion necesita su valor pegado con «=»: $opcion=…");
        }
        if (!str_starts_with($argumento, "$opcion=")) {
            return null;
        }
        $valor = substr($argumento, strlen($opcion) + 1);
        if ($valor === '') {
            throw new UsoIncorrecto("$opcion necesita $que: $ejemplo");
        }

        return $valor;
    }
}
