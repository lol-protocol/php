<?php

declare(strict_types=1);

namespace ParsingFbInMas;

/** Lectura segura de JSON decodificado: un dato ausente o de otro tipo da null, nunca un error. */
final class Json
{
    /**
     * `Json::en($e, 'claims', 'P31')` es `$e['claims']['P31']`, o null si algún paso falta o no es un arreglo.
     */
    public static function en(mixed $valor, string ...$ruta): mixed
    {
        foreach ($ruta as $clave) {
            if (!is_array($valor) || !array_key_exists($clave, $valor)) {
                return null;
            }
            $valor = $valor[$clave];
        }
        return $valor;
    }

    /**
     * `Json::lista($p, 'parientes')` es `$p['parientes']` si es un arreglo, y `[]` si falta o es de otro tipo: se puede
     * recorrer sin comprobar nada.
     *
     * @return array<mixed>
     */
    public static function lista(mixed $valor, string ...$ruta): array
    {
        $v = self::en($valor, ...$ruta);
        return is_array($v) ? $v : [];
    }

    /**
     * Una línea de JSONL como perfil: el objeto con solo sus claves de texto (las numéricas no son de un perfil), o null
     * si la línea no es JSON o es otra cosa (un número, una lista, texto). Un `{}` cuenta como objeto vacío.
     * La marca BOM no estorba: con ella, la primera persona del archivo sería ilegible y una purga no la quitaría.
     *
     * @return ?array<string, mixed>
     */
    public static function objeto(string $linea): ?array
    {
        $datos = json_decode(Lote::sinBom($linea), true);
        if (!is_array($datos) || ($datos !== [] && array_is_list($datos))) {
            return null;
        }
        return array_filter($datos, 'is_string', ARRAY_FILTER_USE_KEY);
    }

    public static function texto(mixed $valor, string ...$ruta): ?string
    {
        $v = self::en($valor, ...$ruta);
        return is_string($v) ? $v : null;
    }
}
