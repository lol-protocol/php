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
        return Patron::unicos('/^- `([a-z_]+)\(/m', $this->docs->seccion(Rutas::D02, '3.'));
    }

    /**
     * Las tablas con plazo de conservación: primera columna de docs/01, §10 (una fila puede traer dos).
     * @return list<string>
     */
    public function tablasConPlazo(): array
    {
        return Tabla::nombres(implode(' ', Tabla::primerasCeldasConCodigo($this->docs->seccion(Rutas::D01, '10.'))));
    }

    /**
     * Las tablas que nombra el registro de lo que se trata: docs/06, §1.
     * @return list<string>
     */
    public function tablasEnRegistro(): array
    {
        return Tabla::nombres($this->docs->seccion(Rutas::D06, '1.'));
    }
}
