<?php
declare(strict_types=1);

namespace ChatLibros\Libros;

use ChatLibros\Busqueda\CarpetaDeCopias;
use ChatLibros\Rutas;

/**
 * Lee un libro en PDF con «pdftotext», un programa aparte y gratuito (paquete poppler-utils): PHP no sabe leer un PDF por sí solo.
 * Un PDF no dice qué es un párrafo ni un capítulo, solo dónde va cada palabra; eso lo deduce ParrafosDePdf, y puede equivocarse.
 *
 * El programa se llama sin pasar por la consola, con un tope de tiempo y otro de tamaño. El texto que sale se guarda en una carpeta
 * temporal de esta persona, para no rehacerlo en cada pregunta de la web. Solo PHP.
 */
final class Pdf
{
    /** Segundos que se espera al programa. */
    private const MAX_SEGUNDOS = 60;

    /** Bytes que se aceptan de su salida: unos 60 por palabra, más que un libro de 5.000 páginas. */
    private const MAX_SALIDA = 400 * 1024 * 1024;

    private const MAX_COPIAS = 12;

    /** Lo que decide el texto que sale de un PDF: si cambia, las copias de antes ya no valen. */
    private const FUENTES = [
        'Pdf.php', 'PaginasDePdf.php', 'AdornosDePagina.php', 'ParrafosDePdf.php', 'DocumentoATexto.php', 'EtiquetasDeLibro.php', '../Texto/Lineas.php',
    ];

    /** @throws \RuntimeException si falta el programa o no se puede leer (tiene contraseña, es una foto de las páginas…) */
    public static function desdeArchivo(string $ruta): Libro
    {
        $copias = new CarpetaDeCopias(CarpetaDeCopias::temporal('chat-con-libros-pdf', Rutas::raiz()), self::MAX_COPIAS);
        $clave = self::clave($ruta);
        $texto = $copias->leer($clave);
        if ($texto === null) {
            $texto = self::convertir($ruta);
            $copias->guardar($clave, $texto);
        }
        return TextoPlano::leer($texto);
    }

    /** El programa que se usa: el de la variable PDFTOTEXT o, si no está, el «pdftotext» del sistema. */
    private static function programa(): string
    {
        $propio = getenv('PDFTOTEXT');
        return is_string($propio) && trim($propio) !== '' ? trim($propio) : 'pdftotext';
    }

    /** El nombre también cuenta: es el título de un PDF que no dice otro. */
    private static function clave(string $ruta): string
    {
        $h = hash_init('xxh128');
        foreach (self::FUENTES as $fuente) {
            hash_update_file($h, __DIR__ . "/$fuente");
        }
        hash_update($h, basename($ruta) . "\0");
        if (!is_file($ruta) || !@hash_update_file($h, $ruta)) {
            throw new \RuntimeException("No se pudo leer el libro: $ruta");
        }
        return hash_final($h);
    }

    /** El PDF como lo espera TextoPlano. */
    private static function convertir(string $ruta): string
    {
        $salida = tempnam(sys_get_temp_dir(), 'pdf');
        if ($salida === false) {
            throw new \RuntimeException('No pude crear un archivo temporal para leer el PDF.');
        }
        try {
            self::correr($ruta, $salida);
            $paginas = PaginasDePdf::leer($salida);
        } finally {
            @unlink($salida);
        }
        $parrafos = ParrafosDePdf::armar($paginas->paginas);
        if ($parrafos === []) {
            throw new \RuntimeException(basename($ruta) . ' no trae texto: parece un PDF escaneado, con fotos de las páginas. Pásalo antes por un programa de reconocimiento de texto (OCR).');
        }
        return DocumentoATexto::armar($parrafos, $paginas->titulo, $paginas->autor, basename($ruta));
    }

    /** @throws \RuntimeException con el motivo, si el programa no pudo */
    private static function correr(string $ruta, string $salida): void
    {
        $nombre = basename($ruta);
        // La ruta completa: así un archivo que se llame «-algo.pdf» no se toma por una opción.
        $orden = [self::programa(), '-q', '-enc', 'UTF-8', '-bbox-layout', (string) realpath($ruta), $salida];
        $nada = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $proceso = @proc_open($orden, [['file', $nada, 'r'], ['file', $nada, 'w'], ['file', $nada, 'w']], $tuberias);
        if ($proceso === false) {
            throw new \RuntimeException(self::faltaElPrograma());
        }
        $limite = microtime(true) + self::MAX_SEGUNDOS;
        while (($estado = proc_get_status($proceso))['running']) {
            clearstatcache(true, $salida);
            if (microtime(true) > $limite || (int) @filesize($salida) > self::MAX_SALIDA) {
                proc_terminate($proceso, 9);
                proc_close($proceso);
                throw new \RuntimeException("$nombre es demasiado grande o tarda demasiado en leerse.");
            }
            usleep(5000);
        }
        proc_close($proceso);
        match ($estado['exitcode']) {
            0 => null,
            1 => throw new \RuntimeException("No se pudo abrir $nombre: tiene contraseña o no es un PDF válido."),
            3 => throw new \RuntimeException("$nombre no permite copiar su texto."),
            127 => throw new \RuntimeException(self::faltaElPrograma()), // así lo dice PHP 8.1 y 8.2 en Linux
            default => throw new \RuntimeException("pdftotext no pudo leer $nombre (código {$estado['exitcode']})."),
        };
    }

    private static function faltaElPrograma(): string
    {
        return 'Para leer un PDF hace falta el programa pdftotext. En Ubuntu: sudo apt install poppler-utils. En otro sistema, instala Poppler y, si no lo encuentra, pon su ruta en la variable PDFTOTEXT.';
    }
}
