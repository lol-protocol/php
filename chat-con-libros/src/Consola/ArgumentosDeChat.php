<?php
declare(strict_types=1);

namespace ChatLibros\Consola;

use ChatLibros\Estilo\Parafraseador;

/** Lo que se pidió en la línea de comandos de bin/chat.php: el libro, si se usa la IA y el estilo. */
final class ArgumentosDeChat
{
    public const USO = <<<'TXT'
Uso: php bin/chat.php [opciones] [libro.txt | libro.epub | libro.docx | libro.pdf | carpeta]

Sin argumento usa datos/estaticos/ejemplos/muestra.txt. Una carpeta con varios libros se consulta como uno solo.

Opciones:
  --ia                 además redacta la respuesta con Claude (ver «Modo con IA» en el README)
  --estilo=moderno     libros con <libro>.modernizar.json: lo cuenta en lenguaje actual (por defecto)
  --estilo=original    libros con <libro>.modernizar.json: el texto tal como está en el libro
  --ayuda, -h          muestra esto
  --                   lo que sigue es la ruta del libro, aunque empiece con «-»

En la conversación: «salir» (o Ctrl+D) termina; /original y /moderno cambian el estilo.

TXT;

    private function __construct(
        public readonly ?string $ruta = null,
        public readonly bool $conIa = false,
        public readonly string $estilo = Parafraseador::MODERNO,
        public readonly bool $pideAyuda = false,
    ) {
    }

    /**
     * @param list<string> $argumentos sin el nombre del script
     * @throws \UnexpectedValueException si algo no se entiende, con lo que hay que decirle a la persona
     */
    public static function leer(array $argumentos): self
    {
        $ruta = null;
        $conIa = false;
        $estilo = Parafraseador::MODERNO;
        $soloRutas = false;
        foreach ($argumentos as $argumento) {
            if ($soloRutas || !str_starts_with($argumento, '-')) {
                if ($ruta !== null) {
                    throw new \UnexpectedValueException("Solo se acepta un libro o una carpeta de libros (llegó también: $argumento).");
                }
                $ruta = $argumento;
            } elseif ($argumento === '--') {
                $soloRutas = true;
            } elseif (in_array($argumento, ['-h', '--help', '--ayuda'], true)) {
                return new self(pideAyuda: true);
            } elseif ($argumento === '--ia') {
                $conIa = true;
            } elseif (str_starts_with("$argumento=", '--estilo=')) {
                $estilo = self::estilo(substr($argumento, strlen('--estilo=')));
            } else {
                throw new \UnexpectedValueException("Opción desconocida: $argumento\n\n" . self::USO);
            }
        }
        return new self($ruta, $conIa, $estilo);
    }

    private static function estilo(string $valor): string
    {
        return match (true) {
            $valor === '' => throw new \UnexpectedValueException('--estilo necesita un valor: --estilo=moderno o --estilo=original.'),
            !Parafraseador::esEstilo($valor) => throw new \UnexpectedValueException('--estilo debe ser «moderno» o «original».'),
            default => $valor,
        };
    }
}
