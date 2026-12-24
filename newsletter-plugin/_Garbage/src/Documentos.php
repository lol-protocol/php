<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

/** Un método de Documentos. */
trait RetiradoDeDocumentos
{
    /**
     * @deprecated desde dic-2026: nada la usa; `todos()` ya da las rutas como claves.
     * @return list<string>
     */
    public function rutas(): array
    {
        return array_keys($this->textos);
    }
}
