<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/** Una comprobación de coherencia sobre los documentos. */
interface Comprobacion
{
    /** Nombre corto, el que sale en la lista del comprobador. */
    public function nombre(): string;

    public function ejecutar(Documentos $docs): Resultado;
}
