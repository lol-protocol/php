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
        foreach (['CLAUDE.md', 'README.md'] as $archivo) {
            $textos[$archivo] = self::leer($raiz . '/' . $archivo);
        }
        $iterador = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($raiz . '/docs', \FilesystemIterator::SKIP_DOTS));
        foreach ($iterador as $archivo) {
            if ($archivo->isFile() && $archivo->getExtension() === 'md') {
                $relativa = substr($archivo->getPathname(), strlen($raiz) + 1);
                $textos[$relativa] = self::leer($archivo->getPathname());
            }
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
    public function ubicacion(string $ruta, string $texto, int $posicion): string
    {
        return self::enLinea($ruta, Markdown::lineaDe($texto, $posicion));
    }

    /** «ruta:línea» cuando ya se sabe la línea. */
    public static function enLinea(string $ruta, int $linea): string
    {
        return $ruta . ':' . $linea;
    }

    /** @return list<string> */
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

    /** Cada documento con su texto, para recorrerlos todos. @return array<string,string> */
    public function todos(): array
    {
        return $this->textos;
    }
}
