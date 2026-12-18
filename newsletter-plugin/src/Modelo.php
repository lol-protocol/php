<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/** Las tablas del modelo de datos tal como las nombran docs/02, docs/01 y docs/06. */
final class Modelo
{
    public function __construct(private readonly Documentos $docs)
    {
    }

    /**
     * Las tablas del modelo de datos: docs/02, §3.
     * @return list<string>
     */
    public function tablasDelModelo(): array
    {
        preg_match_all('/^- `([a-z_]+)\(/m', Markdown::seccion($this->docs->texto(Indice::D02), '3.'), $m);
        return array_values(array_unique($m[1]));
    }

    /**
     * Las tablas con plazo de conservación: primera columna de docs/01, §10 (una fila puede traer dos).
     * @return list<string>
     */
    public function tablasConPlazo(): array
    {
        $nombres = [];
        foreach (explode("\n", Markdown::seccion($this->docs->texto(Indice::D01), '10.')) as $linea) {
            if (str_starts_with($linea, '| `')) {
                array_push($nombres, ...Markdown::nombresDeTabla(Markdown::celdas($linea)[0]));
            }
        }
        return array_values(array_unique($nombres));
    }

    /**
     * Las tablas que nombra el registro de lo que se trata: docs/06, §1.
     * @return list<string>
     */
    public function tablasEnRegistro(): array
    {
        return Markdown::nombresDeTabla(Markdown::seccion($this->docs->texto(Indice::D06), '1.'));
    }
}
