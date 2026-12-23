<?php

declare(strict_types=1);

use ParsingFbInMas\Exclusiones;

/** La lista de exclusión: no puede dejar pasar a la misma persona. */
return [
    'entradas de la lista' => static function (): void {
        $lista = Exclusiones::desdeTexto("# retiros decididos\n\nhttps://www.Facebook.com/ana.ejemplo/\ntwitter:DanaEjemplo\n  wikidata:Q1  \n");
        igual('exclusiones: cuenta las entradas, sin comentarios ni líneas vacías', 3, $lista->cantidad());
        igual('exclusiones: la misma página aunque cambie mayúscula, www, http y barra', true, $lista->contiene(['url' => 'http://facebook.com/ana.ejemplo', 'red' => 'facebook', 'usuario' => 'otro']));
        igual('exclusiones: por red y usuario, sin importar mayúsculas', true, $lista->contiene(['url' => 'https://x.com/danaejemplo', 'red' => 'twitter', 'usuario' => 'danaejemplo']));
        igual('exclusiones: por identificador de Wikidata', true, $lista->contiene(['url' => 'https://www.wikidata.org/wiki/Q1', 'red' => 'wikidata', 'usuario' => 'Q1']));
        igual('exclusiones: otra persona no queda excluida', false, $lista->contiene(['url' => 'https://x.com/otra', 'red' => 'twitter', 'usuario' => 'otra']));
        igual('exclusiones: la misma cuenta en otra red no queda excluida', false, $lista->contiene(['url' => 'https://www.instagram.com/danaejemplo', 'red' => 'instagram', 'usuario' => 'danaejemplo']));
        igual('exclusiones: una lista vacía no excluye a nadie', false, Exclusiones::vacia()->contiene(['url' => 'https://x.com/uno', 'red' => 'twitter', 'usuario' => 'uno']));
        $f = $lista->filtrar([['url' => 'https://x.com/danaejemplo', 'red' => 'twitter', 'usuario' => 'danaejemplo'], ['url' => 'https://x.com/otra', 'red' => 'twitter', 'usuario' => 'otra']]);
        igual('exclusiones: filtrar deja a la otra y cuenta uno', [1, 1], [count($f['perfiles']), $f['excluidos']]);
        try {
            Exclusiones::desdeTexto("https://x.com/a\nesto no es una entrada");
            igual('exclusiones: una línea mala lanza', true, false);
        } catch (RuntimeException $e) {
            igual('exclusiones: una línea mala lanza y dice cuál', true, str_contains($e->getMessage(), 'línea 2'));
        }
    },

    'nombres cortos de la red, y espacio tras los dos puntos' => static function (): void {
        $apodos = Exclusiones::desdeTexto("x: ana\nfb:juan.soto\nIG:@ana.p\nyt:@canalx\nbsky:ana.bsky.social\n");
        foreach ([['twitter', 'ana'], ['facebook', 'Juan.Soto'], ['instagram', 'ana.p'], ['youtube', '@CanalX'], ['bluesky', 'ana.bsky.social']] as [$red, $usuario]) {
            igual("exclusiones: «{$red}» por su nombre corto", true, $apodos->contiene(['red' => $red, 'usuario' => $usuario, 'url' => null]));
        }
        igual('exclusiones: un alias no excluye otra red', false, $apodos->contiene(['red' => 'tiktok', 'usuario' => 'ana', 'url' => null]));
    },

    'la misma página con otra forma' => static function (): void {
        $mismaPagina = [
            'con barra final' => 'https://www.facebook.com/ana.ejemplo/',
            'sin www' => 'https://facebook.com/ana.ejemplo',
            'versión móvil' => 'https://m.facebook.com/ana.ejemplo',
            'con mobile.' => 'https://mobile.facebook.com/ana.ejemplo',
            'con parámetro ref' => 'https://www.facebook.com/ana.ejemplo?ref=bookmarks',
            'con fbclid' => 'https://www.facebook.com/ana.ejemplo/?fbclid=ABC123',
            'con utm_*' => 'https://www.facebook.com/ana.ejemplo?utm_source=x&utm_medium=y',
            'con fragmento' => 'https://www.facebook.com/ana.ejemplo#about',
            'con mayúsculas' => 'https://www.facebook.com/Ana.Ejemplo',
            'con http' => 'http://www.facebook.com/ana.ejemplo',
        ];
        $listaFb = Exclusiones::desdeTexto("https://www.facebook.com/ana.ejemplo\n");
        foreach ($mismaPagina as $que => $url) {
            igual("exclusión: la misma página $que", true, $listaFb->contiene(['url' => $url, 'red' => 'otra', 'usuario' => 'otro']));
        }
        $exLocal = Exclusiones::desdeTexto("https://www.facebook.com/Juan.Soto/\n");
        igual('exclusiones: una copia en es-la.facebook.com también se excluye', true, $exLocal->contiene(['red' => 'facebook', 'usuario' => null, 'url' => 'https://es-la.facebook.com/juan.soto']));
    },

    'la misma cuenta con otra forma' => static function (): void {
        $cuentas = ['twitter:danaejemplo', 'twitter:@danaejemplo', 'Twitter:@DanaEjemplo', "twitter:@danaejemplo\r\n"];
        foreach ($cuentas as $entrada) {
            igual('exclusión: «' . trim($entrada) . '» excluye a la cuenta', true,
                Exclusiones::desdeTexto($entrada . "\n")->contiene(['url' => 'https://x.com/danaejemplo', 'red' => 'twitter', 'usuario' => 'danaejemplo']));
        }
        $exCuentas = Exclusiones::desdeTexto("https://twitter.com/ana\nyoutube:@canalx\n");
        igual('exclusiones: x.com excluido por la URL de twitter.com', true, $exCuentas->contiene(['red' => 'twitter', 'usuario' => 'ana', 'url' => 'https://x.com/ana']));
        igual('exclusiones: «youtube:@canalx» alcanza al perfil cuyo usuario trae la arroba', true, $exCuentas->contiene(['red' => 'youtube', 'usuario' => '@CanalX', 'url' => null]));
        igual('exclusiones: un usuario con arroba de otra persona no se excluye', false, $exCuentas->contiene(['red' => 'youtube', 'usuario' => '@otro', 'url' => null]));
    },

    'ignora mayúsculas: excluir de más antes que de menos' => static function (): void {
        igual('exclusión: sigue ignorando mayúsculas (excluir de más antes que de menos)', true, Exclusiones::desdeTexto("https://youtube.com/watch?v=abcdefghijk\n")->contiene(['url' => 'https://youtube.com/watch?v=ABCDEFGHIJK', 'red' => 'a', 'usuario' => 'b']));
    },

    'archivos con BOM, o solo con comentarios' => static function (): void {
        $conBom = Exclusiones::desdeTexto("\xEF\xBB\xBFhttps://www.facebook.com/ana.ejemplo\r\ntwitter:@dana\r\n");
        igual('exclusión: un archivo con BOM y fin de línea de Windows se lee entero', [2, true], [$conBom->cantidad(), $conBom->contiene(['url' => 'https://facebook.com/ana.ejemplo', 'red' => 'x', 'usuario' => 'y'])]);
        igual('exclusión: una lista solo con comentarios está vacía', [true, false], [Exclusiones::desdeTexto("# nada\n\n")->estaVacia(), $conBom->estaVacia()]);
    },

    '«twitter:@» sin usuario falla en voz alta' => static function (): void {
        foreach (['twitter:@', 'twitter:@@', "x:@\n"] as $mala) {
            try {
                Exclusiones::desdeTexto($mala);
                igual("exclusión: «" . trim($mala) . "» lanza", true, false);
            } catch (RuntimeException $e) {
                igual("exclusión: «" . trim($mala) . "» lanza y dice que falta el usuario", true, str_contains($e->getMessage(), 'falta el usuario'));
            }
        }
    },
];
