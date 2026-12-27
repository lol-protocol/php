<?php
declare(strict_types=1);

namespace ChatLibros\Texto;

/** Qué se le está diciendo al libro, según las frases del perfil del idioma: un saludo, pedir ayuda, preguntar el autor… */
final class Intenciones
{
    /** Desde cuántos términos una pregunta dice por sí sola qué buscar (en chino y japonés se cuentan caracteres y pares). */
    private const TERMINOS = 3;
    private const TERMINOS_CJK = 9;

    /**
     * Qué se está preguntando, si es de las preguntas que se contestan con reglas: «saludo», «gracias», «despedida»,
     * «ayuda», «autor», «titulo» o «resumen»; null si hay que buscar en el libro.
     *
     * @param string $nombres el título y el autor del libro: «resumen del Quijote» pide el del libro entero
     */
    public static function de(Idioma $idioma, string $pregunta, string $nombres = ''): ?string
    {
        $sinHola = self::sinComienzo($idioma, $pregunta, 'intencion.saludo.inicio');
        [$cortesia, $resto] = self::cortesia($idioma, $sinHola);
        if ($cortesia !== null && self::soloPalabras($idioma, $resto) === '') {
            return $cortesia; // antes que lo demás: «gracias por la ayuda» no pide ayuda
        }
        // «Hola, ¿quién es el autor?» pregunta por el autor, y «¿Y un resumen?», por el resumen
        return self::deReglas($idioma, $resto, $nombres)
            ?? self::deReglas($idioma, self::sinSeguimiento($idioma, $resto), $nombres)
            ?? ($cortesia !== null && !self::esPregunta($resto) && self::esCorta($idioma, count($idioma->terminos($resto)) + 1) ? $cortesia : null) // «Gracias, Ana»
            ?? ($sinHola !== $pregunta && self::esSoloSaludo($idioma, $resto) ? 'saludo' : null);
    }

    /** Como «de», con la pregunta ya sin saludo. */
    private static function deReglas(Idioma $idioma, string $pregunta, string $nombres): ?string
    {
        $texto = self::comparable($idioma, self::soloPalabras($idioma, $pregunta));
        $pide = static fn (string $clave): bool => self::pide($idioma, $clave, $texto, $nombres);
        return match (true) {
            $pide('ayuda') => 'ayuda',
            $pide('autor') => 'autor',
            $pide('titulo') => 'titulo',
            self::pideResumenDelLibro($idioma, $pregunta, $nombres), self::contiene($idioma, 'intencion.resumen.contiene', $texto) => 'resumen',
            default => null,
        };
    }

    /** La pregunta sin el saludo con que empieza («Hola, buenos días: ¿quién es Ana?» → «quién es Ana?»); igual si no saluda. Tampoco lleva las gracias («Gracias. ¿Quién es Ana?»). */
    public static function sinSaludo(Idioma $idioma, string $pregunta): string
    {
        return self::cortesia($idioma, self::sinComienzo($idioma, $pregunta, 'intencion.saludo.inicio'))[1];
    }

    /**
     * Si un mensaje da las gracias o se despide, y lo que dice además. Tras la cortesía tiene que acabarse o venir un signo:
     * «Gracias, ¿quién es Ana?» las da; «Gracias a la carta» y «Adiós a las armas» son algo que buscar.
     *
     * @return array{string|null, string} «gracias», «despedida» (gana si están las dos) o null, y el resto del mensaje
     */
    private static function cortesia(Idioma $idioma, string $mensaje): array
    {
        $clave = null;
        $resto = $mensaje;
        do {
            $antes = $resto;
            foreach (['despedida', 'gracias', 'cortesia'] as $tipo) {
                $sin = self::sinComienzo($idioma, $resto, "intencion.$tipo.inicio");
                if ($sin !== $resto && $tipo !== 'cortesia') {
                    $clave = $clave === 'despedida' ? $clave : $tipo;
                }
                $resto = $sin;
            }
        } while ($resto !== $antes);
        $dicho = substr($mensaje, 0, strlen($mensaje) - strlen($resto));
        // En chino y japonés el signo queda al comienzo del resto; en las demás lenguas, al final de lo dicho.
        $corta = self::soloPalabras($idioma, $resto) === ''
            || preg_match('/[^\s\p{L}\p{M}\p{N}]\s*$/Du', $dicho) === 1 || preg_match('/^\s*[^\s\p{L}\p{M}\p{N}]/u', $resto) === 1;
        return $clave !== null && $corta ? [$clave, $resto] : [null, $mensaje];
    }

    /** Lo que hay que buscar: la pregunta sin saludo ni «resumen de…», que no son palabras del libro. */
    public static function loQueSeBusca(Idioma $idioma, string $pregunta): string
    {
        $pregunta = self::sinSaludo($idioma, $pregunta);
        $peticion = self::sinSeguimiento($idioma, $pregunta); // «¿Y un resumen de la carta?»
        $tema = self::sinComienzo($idioma, $peticion, 'intencion.resumen.inicio');
        return $tema === $peticion || $idioma->terminos($tema) === [] ? $pregunta : $tema;
    }

    /** Si empieza como quien sigue con lo anterior: «¿Y la hermana?», «And the letter?» (intencion.seguimiento.inicio). */
    public static function sigueLaAnterior(Idioma $idioma, string $pregunta): bool
    {
        return self::sinSeguimiento($idioma, $pregunta) !== $pregunta;
    }

    /** La pregunta sin el «y», «entonces»… con que sigue a la anterior; igual si no empieza así. */
    public static function sinSeguimiento(Idioma $idioma, string $pregunta): string
    {
        return self::sinComienzo($idioma, $pregunta, 'intencion.seguimiento.inicio');
    }

    /**
     * «Resumen», «¿De qué trata esta novela?» o «Resumen de <título>»; pero no «resumen de la carta», que pide algo de dentro del
     * libro: tras la frase solo pueden quedar palabras que hablan del libro entero (intencion.resumen.libro) o de su título o autor.
     */
    private static function pideResumenDelLibro(Idioma $idioma, string $pregunta, string $nombres): bool
    {
        $tema = self::sinComienzo($idioma, $pregunta, 'intencion.resumen.inicio');
        if ($tema === $pregunta) {
            return false;
        }
        return self::soloHablaDelLibro($idioma, self::comparable($idioma, self::soloPalabras($idioma, $tema)), $nombres);
    }

    /**
     * Si se pide la ayuda, el autor o el título del libro: «¿Quién escribió esta novela?», pero no «¿Quién escribió la carta?» ni
     * «¿Cómo se llama el relojero?». Tras una frase de «contiene» (en chino y japonés, también antes) solo puede hablarse del libro
     * entero; con una de «sola» («autor», «ayuda»), en todo el mensaje.
     *
     * @param string $texto ver comparable
     */
    private static function pide(Idioma $idioma, string $clave, string $texto, string $nombres): bool
    {
        foreach (self::deMayorAMenor($idioma->frases("intencion.$clave.contiene")) as $frase) {
            $frase = self::comparable($idioma, $frase);
            $donde = strpos($texto, $frase);
            if ($donde !== false && self::soloHablaDelLibro($idioma, $idioma->esCjk() ? $texto : substr($texto, $donde + strlen($frase) - 1), $nombres)) {
                return true;
            }
        }
        // «¿Quién ayuda a Tomás?» no pide ayuda, aunque Tomás esté en el título.
        return self::contiene($idioma, "intencion.$clave.sola", $texto) && self::soloHablaDelLibro($idioma, $texto, $clave === 'ayuda' ? '' : $nombres);
    }

    /** Si un texto (ver comparable), quitado lo que habla del libro entero y las demás frases de reglas, solo trae palabras vacías o del título y el autor. */
    private static function soloHablaDelLibro(Idioma $idioma, string $texto, string $nombres): bool
    {
        $frases = $idioma->frases('intencion.resumen.libro');
        foreach (['ayuda', 'autor', 'titulo'] as $clave) {
            array_push($frases, ...$idioma->frases("intencion.$clave.contiene"), ...$idioma->frases("intencion.$clave.sola"));
        }
        foreach (self::deMayorAMenor($frases) as $frase) {
            $texto = str_replace(self::comparable($idioma, $frase), $idioma->esCjk() ? '' : ' ', $texto);
        }
        return array_diff($idioma->terminos($texto), $idioma->terminos($nombres)) === [];
    }

    /** La pregunta sin las frases de la clave con que empieza. */
    private static function sinComienzo(Idioma $idioma, string $pregunta, string $clave): string
    {
        foreach (self::deMayorAMenor($idioma->frases($clave)) as $frase) {
            // Tantas palabras del principio como tiene la frase; en chino y japonés, tantos caracteres.
            $patron = $idioma->esCjk()
                ? '/^[^\p{L}\p{N}]*(?:[\p{L}\p{N}]\p{M}*){' . mb_strlen($frase) . '}/u'
                : '/^[^\p{L}\p{N}]*(?:[\p{L}\p{M}\p{N}]+(?:[^\p{L}\p{M}\p{N}]+|$)){' . (substr_count($frase, ' ') + 1) . '}/Du';
            if (preg_match($patron, $pregunta, $m) === 1
                && self::comparable($idioma, self::soloPalabras($idioma, $m[0])) === self::comparable($idioma, $frase)) {
                return self::sinComienzo($idioma, substr($pregunta, strlen($m[0])), $clave);
            }
        }
        return $pregunta;
    }

    /**
     * La más larga primero: «buenas noches» antes que «buenas», para no dejar «noches» en la pregunta.
     *
     * @param list<string> $frases
     * @return list<string>
     */
    private static function deMayorAMenor(array $frases): array
    {
        usort($frases, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));
        return $frases;
    }

    /** Si lo que sigue a un saludo no pregunta nada del libro: «Hola», «Hola, Ana», «Hola, ¿cómo estás?». */
    private static function esSoloSaludo(Idioma $idioma, string $resto): bool
    {
        $terminos = count($idioma->terminos($resto));
        return self::esPregunta($resto) ? $terminos === 0 : self::esCorta($idioma, $terminos);
    }

    /** Si esa cantidad de términos es tan poca que sola puede no alcanzar para encontrar nada. */
    public static function esCorta(Idioma $idioma, int $terminos): bool
    {
        return $terminos < ($idioma->esCjk() ? self::TERMINOS_CJK : self::TERMINOS);
    }

    /** Si el texto trae un signo de pregunta. */
    public static function esPregunta(string $texto): bool
    {
        return preg_match('/[?¿？]/u', $texto) === 1;
    }

    /**
     * Qué se pregunta, para presentar la respuesta: «por-que», «quien», «donde» o «defecto» (otra cosa). Compara con las frases
     * de intencion.por-que.contiene, intencion.quien.contiene e intencion.donde.contiene del perfil.
     */
    public static function tipo(Idioma $idioma, string $pregunta): string
    {
        $texto = self::comparable($idioma, self::soloPalabras($idioma, $pregunta));
        foreach (['por-que', 'quien', 'donde'] as $tipo) {
            if (self::contiene($idioma, "intencion.$tipo.contiene", $texto)) {
                return $tipo;
            }
        }
        return 'defecto';
    }

    /** Si el texto (ver comparable) contiene alguna de las frases de la clave. */
    private static function contiene(Idioma $idioma, string $clave, string $texto): bool
    {
        foreach ($idioma->frases($clave) as $frase) {
            if (str_contains($texto, self::comparable($idioma, $frase))) {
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
