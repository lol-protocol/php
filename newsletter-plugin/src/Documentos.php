<?php

declare(strict_types=1);

namespace LolProtocol\NewsletterPlugin\Docs;

use RuntimeException;

/**
 * Los .md de la carpeta, por ruta relativa a `newsletter-plugin/` ("docs/01-politicas.md").
 * Se arma desde disco con `desdeCarpeta()` o desde un arreglo (las pruebas).
 */
final class Documentos
{
    /** @param array<string,string> $textos ruta relativa => contenido */
    public function __construct(private readonly array $textos)
    {
    }

    public static function desdeCarpeta(string $raiz): self
    {
        $raiz = rtrim($raiz, '/');
        $textos = [];
        foreach (glob($raiz . '/{,docs/,docs/*/}*.md', GLOB_BRACE) ?: [] as $archivo) {
            $textos[substr($archivo, strlen($raiz) + 1)] = self::leer($archivo);
        }
        ksort($textos);
        return new self($textos);
    }

    private static function leer(string $ruta): string
    {
        $texto = @file_get_contents($ruta);
        if ($texto === false) {
            throw new RuntimeException("No se pudo leer $ruta");
        }
        return $texto;
    }

    /** «ruta:línea» de una posición de byte, para encabezar un mensaje de error. */
    public static function ubicacion(string $ruta, string $texto, int $posicion): string
    {
        return self::enLinea($ruta, Markdown::lineaDe($texto, $posicion));
    }

    /** «ruta:línea» cuando ya se sabe la línea. */
    public static function enLinea(string $ruta, int $linea): string
    {
        return $ruta . ':' . $linea;
    }

    /**
     * @deprecated desde dic-2026: nada la usa; `todos()` ya da las rutas como claves.
     * @return list<string>
     */
    public function rutas(): array
    {
        return array_keys($this->textos);
    }

    public function existe(string $ruta): bool
    {
        return isset($this->textos[$ruta]);
    }

    public function texto(string $ruta): string
    {
        return $this->textos[$ruta] ?? throw new RuntimeException("No hay un documento $ruta");
    }

    /** La sección `## <prefijo>…` de un documento, o cadena vacía si no existe. */
    public function seccion(string $ruta, string $prefijo): string
    {
        return Markdown::seccion($this->texto($ruta), $prefijo);
    }

    /**
     * Cada documento con su texto, para recorrerlos todos.
     * @return array<string,string> ruta => texto
     */
    public function todos(): array
    {
        return $this->textos;
    }
}
