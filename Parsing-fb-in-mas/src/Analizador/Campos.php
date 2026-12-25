<?php

declare(strict_types=1);

namespace ParsingFbInMas\Analizador;

use ParsingFbInMas\Metadatos;

/**
 * Los campos del perfil que varias redes traen igual: en el título, en Open Graph o en schema.org.
 * Es parte de {@see \ParsingFbInMas\Analizador}.
 *
 * @phpstan-import-type Pagina from Metadatos
 */
trait Campos
{
    /**
     * El título de la página: el de `og:title` o, si no lo trae, el de la etiqueta `<title>`.
     *
     * @param Pagina $d
     */
    protected static function titulo(array $d): ?string
    {
        return $d['meta']['og:title'] ?? ($d['titulo'] ?? null);
    }

    /**
     * La descripción de `og:description`, o null.
     *
     * @param Pagina $d
     */
    protected static function descripcion(array $d): ?string
    {
        return $d['meta']['og:description'] ?? null;
    }

    /**
     * La descripción de `og:description` o, si la página no la trae, la de la persona de schema.org.
     *
     * @param Pagina $d
     */
    protected static function descripcionOPersona(array $d): ?string
    {
        return self::descripcion($d) ?? ($d['persona']['descripcion'] ?? null);
    }

    /**
     * Separa «Ana Ejemplo (@anaejemplo) / X» en nombre y usuario. Con `$arroba` en falso busca
     * «Ana Ejemplo (anaejemplo)», como Pinterest.
     *
     * @param string $usuario expresión del usuario, sin delimitadores
     * @return array{0: ?string, 1: ?string} nombre y usuario, o dos null si el título no tiene esa forma
     */
    protected static function nombreYUsuario(?string $titulo, string $usuario = '[\w.]{1,30}', bool $arroba = true): array
    {
        $patron = '/^(.*?)\s*\(' . ($arroba ? '@' : '') . '(' . $usuario . ')\)/u';
        if ($titulo !== null && preg_match($patron, $titulo, $m) === 1) {
            return [$m[1] !== '' ? $m[1] : null, $m[2]];
        }
        return [null, null];
    }

    /**
     * Lo que comparten las redes cuyo título dice «Ana Ejemplo (@ana) …»: nombre y usuario del título, el usuario de la
     * dirección si el título no lo trae, y la descripción tal cual.
     *
     * @param ?string $usuarioDeLaRuta el usuario que dice la dirección, para cuando el título no lo dice
     * @return array{usuario: ?string, nombre: ?string, descripcion: ?string}
     */
    protected static function perfilDeTitulo(?string $titulo, ?string $descripcion, ?string $usuarioDeLaRuta, string $patronUsuario = '[\w.]{1,30}', bool $arroba = true): array
    {
        [$nombre, $usuario] = self::nombreYUsuario($titulo, $patronUsuario, $arroba);
        return ['usuario' => $usuario ?? $usuarioDeLaRuta, 'nombre' => $nombre, 'descripcion' => $descripcion];
    }

    /**
     * Lo que comparten las páginas de personas fallecidas (Find a Grave, BillionGraves, WikiTree): los campos de
     * schema.org; el nombre del título si schema.org no lo trae; y como «usuario», el identificador que lleva la dirección.
     *
     * @param Pagina $d
     * @param string $patronId expresión de la dirección, con delimitadores y un solo grupo: el identificador
     * @param string $colaDelTitulo expresión (sin delimitadores) de lo que el título agrega tras el nombre
     * @return array{usuario: ?string, nombre: ?string, titular: ?string, lugar: ?string, descripcion: ?string, nacimiento: ?string, muerte: ?string, lugar_nacimiento: ?string, lugar_muerte: ?string}
     */
    protected static function personaConIdDeRuta(array $d, ?string $url, string $patronId, string $colaDelTitulo): array
    {
        $campos = self::camposDePersona($d['persona']);
        if ($campos['nombre'] === null && isset($d['meta']['og:title'])) {
            $campos['nombre'] = trim((string) preg_replace('/\s*(' . $colaDelTitulo . ')$/u', '', $d['meta']['og:title']));
        }
        return ['usuario' => self::deLaDireccion($url, $patronId)] + $campos;
    }

    /**
     * Los campos de una persona de schema.org (JSON-LD o microdatos) tal como los pide `extraer()`.
     * Agregar un campo a `Metadatos` pide cambiarlo aquí y en ningún otro sitio.
     *
     * @param ?array<string, string> $p
     * @return array{nombre: ?string, titular: ?string, lugar: ?string, descripcion: ?string, nacimiento: ?string, muerte: ?string, lugar_nacimiento: ?string, lugar_muerte: ?string}
     */
    protected static function camposDePersona(?array $p): array
    {
        return [
            'nombre' => $p['nombre'] ?? null,
            'titular' => $p['titular'] ?? null,
            'lugar' => $p['lugar'] ?? null,
            'descripcion' => $p['descripcion'] ?? null,
            'nacimiento' => $p['nacimiento'] ?? null,
            'muerte' => $p['muerte'] ?? null,
            'lugar_nacimiento' => $p['lugar_nacimiento'] ?? null,
            'lugar_muerte' => $p['lugar_muerte'] ?? null,
        ];
    }
}
