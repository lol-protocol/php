<?php
declare(strict_types=1);

namespace ChatLibros\Texto;

/** Qué se le está diciendo al libro, según las frases del perfil del idioma: un saludo, pedir ayuda, preguntar el autor… */
final class Intenciones
{
    /** Sin signo de pregunta, desde cuántos términos lo que sigue a un saludo es una consulta (en chino y japonés, caracteres y pares). */
    private const TERMINOS = 3;
    private const TERMINOS_CJK = 9;

    /**
     * Qué se está preguntando, si es de las preguntas que se contestan con reglas: «saludo»,
     * «ayuda», «autor», «titulo» o «resumen»; null si hay que buscar en el libro.
     */
    public static function de(Idioma $idioma, string $pregunta): ?string
    {
        $resto = self::sinSaludo($idioma, $pregunta);
        if ($resto !== $pregunta) {
            if (self::esSoloSaludo($idioma, $resto)) {
                return 'saludo';
            }
            $pregunta = $resto; // «Hola, ¿quién es el autor?» pregunta por el autor
        }
        $texto = self::comparable($idioma, self::soloPalabras($idioma, $pregunta));
        $coincide = static fn (string $clave, bool $alInicio): bool => self::coincide($idioma, $clave, $texto, $alInicio);
        return match (true) {
            $coincide('intencion.ayuda.contiene', false) => 'ayuda',
            $coincide('intencion.autor.contiene', false) => 'autor',
            $coincide('intencion.titulo.contiene', false) => 'titulo',
            $coincide('intencion.resumen.inicio', true), $coincide('intencion.resumen.contiene', false) => 'resumen',
            default => null,
        };
    }

    /** La pregunta sin el saludo con que empieza («Hola, buenos días: ¿quién es Ana?» → «quién es Ana?»); igual si no saluda. */
    public static function sinSaludo(Idioma $idioma, string $pregunta): string
    {
        $frases = $idioma->frases('intencion.saludo.inicio');
        // La más larga primero: «buenas noches» antes que «buenas», para no dejar «noches» en la pregunta.
        usort($frases, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
        foreach ($frases as $frase) {
            // Tantas palabras del principio como tiene la frase; en chino y japonés, tantos caracteres.
            $patron = $idioma->esCjk()
                ? '/^[^\p{L}\p{N}]*(?:[\p{L}\p{N}]\p{M}*){' . mb_strlen($frase) . '}/u'
                : '/^[^\p{L}\p{N}]*(?:[\p{L}\p{M}\p{N}]+(?:[^\p{L}\p{M}\p{N}]+|$)){' . (substr_count($frase, ' ') + 1) . '}/Du';
            if (preg_match($patron, $pregunta, $m) === 1
                && self::comparable($idioma, self::soloPalabras($idioma, $m[0])) === self::comparable($idioma, $frase)) {
                return self::sinSaludo($idioma, substr($pregunta, strlen($m[0])));
            }
        }
        return $pregunta;
    }

    /** Si lo que sigue a un saludo no pregunta nada del libro: «Hola», «Hola, Ana», «Hola, ¿cómo estás?». */
    private static function esSoloSaludo(Idioma $idioma, string $resto): bool
    {
        $terminos = count($idioma->terminos($resto));
        $pregunta = preg_match('/[?¿？]/u', $resto) === 1;
        return $terminos < ($pregunta ? 1 : ($idioma->esCjk() ? self::TERMINOS_CJK : self::TERMINOS));
    }

    /**
     * Qué se pregunta, para presentar la respuesta: «por-que», «quien», «donde» o «defecto» (otra cosa). Compara con las frases
     * de intencion.por-que.contiene, intencion.quien.contiene e intencion.donde.contiene del perfil.
     */
    public static function tipo(Idioma $idioma, string $pregunta): string
    {
        $texto = self::comparable($idioma, self::soloPalabras($idioma, $pregunta));
        foreach (['por-que', 'quien', 'donde'] as $tipo) {
            if (self::coincide($idioma, "intencion.$tipo.contiene", $texto, false)) {
                return $tipo;
            }
        }
        return 'defecto';
    }

    /** Si el texto (ver comparable) empieza por alguna de las frases de la clave, o la contiene. */
    private static function coincide(Idioma $idioma, string $clave, string $texto, bool $alInicio): bool
    {
        foreach ($idioma->frases($clave) as $frase) {
            $buscada = self::comparable($idioma, $frase);
            if ($alInicio ? str_starts_with($texto, $buscada) : str_contains($texto, $buscada)) {
                return true;
            }
        }
        return false;
    }

    /** La pregunta normalizada, sin signos y con un solo espacio entre palabras. */
    private static function soloPalabras(Idioma $idioma, string $pregunta): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{M}\p{N}]+/u', ' ', $idioma->normalizar($pregunta)));
    }

    /** Con un espacio a cada lado, para no acertar a media palabra; en chino y japonés, sin espacios. */
    private static function comparable(Idioma $idioma, string $texto): string
    {
        return $idioma->esCjk() ? str_replace(' ', '', $texto) : " $texto ";
    }
}
