<?php
declare(strict_types=1);

namespace ChatLibros\Texto;

/**
 * Grupos de sinónimos para ampliar la pregunta: quien pregunta por «el mensaje» encuentra
 * «la carta» aunque el libro nunca diga «mensaje».
 *
 * Formato (datos/estaticos/sinonimos/<código>.tsv): una línea por grupo, palabras separadas por comas; las
 * líneas que empiezan con «#» son comentarios. Las palabras pasan por Normalizador::terminos,
 * así que valen con o sin acento y en singular o plural.
 *
 * Las palabras que agrega son las de los demás miembros del grupo, después de las que
 * escribió la persona, y al ordenar los pasajes cuentan
 * como la misma palabra (ver TerminosDeLaPregunta::ideas). Java hace lo mismo (Sinonimos.java).
 */
final class Sinonimos
{
    /** @var array<string,list<string>> raíz → raíces de los demás miembros de sus grupos */
    private array $companeros = [];

    /** @param Idioma|null $idioma el idioma de las palabras de los grupos y de la pregunta; sin decirlo, español */
    public function __construct(private readonly ?Idioma $idioma = null)
    {
    }

    public static function desdeTexto(string $texto, ?Idioma $idioma = null): self
    {
        $sinonimos = new self($idioma);
        $sinonimos->agregarTexto($texto);
        return $sinonimos;
    }

    /** @param string|list<string> $rutas uno o varios archivos; los que no existan se saltan */
    public static function desdeArchivos(string|array $rutas, ?Idioma $idioma = null): self
    {
        $sinonimos = new self($idioma);
        foreach ((array) $rutas as $ruta) {
            $sinonimos->agregarTexto(Normalizador::leer($ruta) ?? '');
        }
        return $sinonimos;
    }

    public function agregarTexto(string $texto): void
    {
        foreach (Lineas::utiles($texto) as $linea) {
            $grupo = [];
            foreach (preg_split('/[,，、]/u', $linea) ?: [] as $palabra) {
                foreach (Normalizador::terminos($palabra, $this->idioma) as $t) {
                    if (!in_array($t, $grupo, true)) {
                        $grupo[] = $t;
                    }
                }
            }
            foreach ($grupo as $t) {
                foreach ($grupo as $otro) {
                    if ($otro !== $t && !in_array($otro, $this->companeros[$t] ?? [], true)) {
                        $this->companeros[$t][] = $otro;
                    }
                }
            }
        }
    }

    /**
     * Los mismos términos más los de sus grupos, sin repetir los que ya estaban.
     *
     * @param list<string> $terminos
     * @return list<string>
     */
    public function expandir(array $terminos): array
    {
        $resultado = $terminos;
        $presentes = array_fill_keys($terminos, true);
        foreach ($terminos as $t) {
            foreach ($this->companeros[$t] ?? [] as $otro) {
                if (!isset($presentes[$otro])) {
                    $presentes[$otro] = true;
                    $resultado[] = $otro;
                }
            }
        }
        return $resultado;
    }
}
