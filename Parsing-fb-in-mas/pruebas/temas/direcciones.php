<?php

declare(strict_types=1);

use ParsingFbInMas\Lote;

/** Lote: cuándo dos direcciones son la misma página. */
return [
    'claveUrl: un subdominio de idioma y una pestaña juntos, y la barra antes de «?tab=»' => static function (): void {
        foreach ([
            ['https://es-la.facebook.com/ana/about', 'facebook.com/ana'],
            ['https://es-la.facebook.com/ana/photos?ref=a&id=5', 'facebook.com/ana?id=5'],
            ['https://es.findagrave.com/memorial/123/ana-perez', 'findagrave.com/memorial/123'],
            ['https://cl.linkedin.com/in/ana/es', 'linkedin.com/in/ana'],
            ['https://github.com/Ana.Ej/?tab=repositories', 'github.com/ana.ej'],
            ['https://github.com/Ana.Ej?tab=repositories', 'github.com/ana.ej'],
            ['https://github.com/ana?tab=repositories&x=1', 'github.com/ana?tab=repositories&x=1'],
        ] as [$entrada, $clave]) {
            igual("claveUrl: {$entrada}", $clave, Lote::claveUrl($entrada));
        }
    },

    'claveUrl: los parámetros de «desde dónde» de YouTube y Threads no cambian la página' => static function (): void {
        foreach ([
            ['https://www.youtube.com/watch?v=AbC123&t=5s', 'https://youtube.com/watch?v=AbC123'],
            ['https://www.youtube.com/watch?v=AbC123&feature=share&pp=x&ab_channel=Ana', 'https://youtube.com/watch?v=AbC123'],
            ['https://youtu.be/AbC123?t=30&si=x', 'https://youtu.be/AbC123'],
            ['https://www.threads.net/@ana?xmt=AQ&slof=1', 'https://threads.com/@ana'],
            ['https://www.youtube.com/watch?v=AbC123&list=PL1', 'https://youtube.com/watch?v=AbC123&list=PL1'],
        ] as [$con, $sin]) {
            igual("claveUrl: {$con}", Lote::claveUrl($sin), Lote::claveUrl($con));
        }
        igual('claveUrl: otro video sigue siendo otro', true, Lote::claveUrl('https://youtube.com/watch?v=AAA') !== Lote::claveUrl('https://youtube.com/watch?v=BBB'));
    },

    'claveUrl: la clave de una clave es la misma (una exclusión no depende de cuántas veces se normalice)' => static function (): void {
        $sitios = ['facebook.com', 'es-la.facebook.com', 'x.com', 'cl.linkedin.com', 'es.findagrave.com', 'github.com', 'wikidata.org', 'youtube.com', 'example.com'];
        $rutas = ['', '/', '/Ana.Ej/', '/ana/about', '/in/ana/es', '/memorial/123/ana', '/wiki/Special:EntityData/Q42.json', '/@ana', '/ana/photos'];
        $consultas = ['', '?utm_source=a', '?id=5&ref=x', '?tab=repositories', '?uselang=es&x=1', '?s=20'];
        $malas = [];
        foreach ($sitios as $sitio) {
            foreach ($rutas as $ruta) {
                foreach ($consultas as $consulta) {
                    foreach ([false, true] as $mayusculas) {
                        $clave = Lote::claveUrl("https://$sitio$ruta$consulta", $mayusculas);
                        if (Lote::claveUrl("https://$clave", $mayusculas) !== $clave) {
                            $malas[] = "$sitio$ruta$consulta";
                        }
                    }
                }
            }
        }
        igual('claveUrl: ninguna dirección cambia al normalizar su clave', [], $malas);
    },

    'esUrl' => static function (): void {
        igual('esUrl: https', true, Lote::esUrl('https://www.facebook.com/ana'));
        igual('esUrl: ftp', true, Lote::esUrl('ftp://x/y'));
        igual('esUrl: una ruta', false, Lote::esUrl('muestras/facebook.html'));
        igual('esUrl: una ruta de Windows', false, Lote::esUrl('C:\\datos\\a.html'));
    },

    'subdominios de idioma o país' => static function (): void {
        // Subdominios de idioma o país: el mismo perfil, y la exclusión debe alcanzarlo
        foreach (['https://es-la.facebook.com/juan.soto', 'https://pt-br.facebook.com/Juan.Soto/', 'https://cl.linkedin.com/in/juan-soto'] as $copia) {
            $esperada = str_contains($copia, 'linkedin') ? 'linkedin.com/in/juan-soto' : 'facebook.com/juan.soto';
            igual("claveUrl: {$copia} es el mismo perfil que sin subdominio", $esperada, Lote::claveUrl($copia));
        }
        igual('claveUrl: un subdominio corto de otro sitio no se toca', 'ca.mastodon.social/@ana', Lote::claveUrl('https://ca.mastodon.social/@ana'));
        igual('claveUrl: «mi.facebook.com.evil.example» no se confunde con Facebook', 'mi.facebook.com.evil.example/x', Lote::claveUrl('https://mi.facebook.com.evil.example/x'));
    },

    'el mismo perfil con otra forma' => static function (): void {
        foreach ([
            'https://x.com/Ana?s=20' => 'twitter.com/ana',
            'https://fb.com/profile.php?id=123&ref=x' => 'facebook.com/profile.php?id=123',
            'https://www.linkedin.com/in/Juan-Soto/?trk=public_profile' => 'linkedin.com/in/juan-soto',
            'https://cl.linkedin.com/in/juan-soto/es' => 'linkedin.com/in/juan-soto',
            'https://www.instagram.com/ana.p/?hl=es&igsh=abc' => 'instagram.com/ana.p',
            'https://fb.me/ana.ejemplo' => 'facebook.com/ana.ejemplo',
            'https://fb.me/ana.ejemplo/about' => 'facebook.com/ana.ejemplo',
            'https://instagr.am/ana_ejemplo?igsh=abc' => 'instagram.com/ana_ejemplo',
        ] as $entrada => $clave) {
            igual("claveUrl: {$entrada}", $clave, Lote::claveUrl($entrada));
        }
    },

    'Find a Grave, Pinterest y Threads: la misma página con otra dirección' => static function (): void {
        foreach ([
            'https://www.findagrave.com/memorial/123/ana-soto' => 'findagrave.com/memorial/123',
            'https://es.findagrave.com/memorial/123' => 'findagrave.com/memorial/123',
            'https://www.findagrave.com/memorial/123/ana-soto?page=2' => 'findagrave.com/memorial/123?page=2',
            'https://es.pinterest.com/ana/' => 'pinterest.com/ana',
            'https://www.threads.net/@ana' => 'threads.com/@ana',
            'https://www.threads.com/@ana' => 'threads.com/@ana',
            'https://www.findagrave.com/memorial/123/photo' => 'findagrave.com/memorial/123',
        ] as $entrada => $clave) {
            igual("claveUrl: {$entrada}", $clave, Lote::claveUrl($entrada));
        }
        igual('claveUrl: el memorial 12 no es el 123', 'findagrave.com/memorial/12', Lote::claveUrl('https://www.findagrave.com/memorial/12/x'));
        igual('claveUrl: en repetidas, «/photo» no se confunde con el memorial', 'findagrave.com/memorial/123/photo', Lote::claveUrl('https://www.findagrave.com/memorial/123/photo', true));
    },

    'Wikidata: las tres formas de la misma entidad y el parámetro de idioma' => static function (): void {
        foreach (['https://www.wikidata.org/entity/Q42', 'http://www.wikidata.org/wiki/Special:EntityData/Q42', 'https://www.wikidata.org/wiki/Special:EntityData/Q42.json', 'https://m.wikidata.org/wiki/Q42?uselang=es'] as $forma) {
            igual("claveUrl: {$forma} es Q42", 'wikidata.org/wiki/q42', Lote::claveUrl($forma));
        }
        igual('claveUrl: Q4 no es Q42', 'wikidata.org/wiki/q4', Lote::claveUrl('https://www.wikidata.org/entity/Q4'));
    },

    'pestañas y parámetros de idioma: valen para excluir, no para detectar repetidas' => static function (): void {
        foreach ([
            'https://www.facebook.com/juan.soto/about' => 'facebook.com/juan.soto',
            'https://www.facebook.com/Juan.Soto/photos/?locale=es_LA' => 'facebook.com/juan.soto',
            'https://twitter.com/ana/with_replies' => 'twitter.com/ana',
            'https://www.tiktok.com/@ana?lang=es' => 'tiktok.com/@ana',
            'https://github.com/ana?tab=repositories' => 'github.com/ana',
            'https://www.facebook.com/groups/about' => 'facebook.com/groups/about',
            'https://twitter.com/ana/status/1' => 'twitter.com/ana/status/1',
        ] as $entrada => $clave) {
            igual("claveUrl: {$entrada}", $clave, Lote::claveUrl($entrada));
        }
        igual('claveUrl: en repetidas, la pestaña «/about» no se confunde con el perfil', 'facebook.com/juan.soto/about', Lote::claveUrl('https://www.facebook.com/juan.soto/about', true));
        igual('claveUrl: «/in/juan-soto/details» (otra página) no se confunde con el perfil', 'linkedin.com/in/juan-soto/details', Lote::claveUrl('https://www.linkedin.com/in/juan-soto/details'));
    },

    'páginas y personas distintas no se confunden' => static function (): void {
        igual('claveUrl: profile.php?id=1 y ?id=2 son personas distintas', true, Lote::claveUrl('https://www.facebook.com/profile.php?id=1') !== Lote::claveUrl('https://www.facebook.com/profile.php?id=2'));
        igual('claveUrl: el id de profile.php se conserva aunque haya rastreo', Lote::claveUrl('https://facebook.com/profile.php?id=7'), Lote::claveUrl('https://m.facebook.com/profile.php?utm_source=x&id=7&fbclid=Z'));
        igual('claveUrl: dos páginas distintas no se confunden', true, Lote::claveUrl('https://x.com/ana') !== Lote::claveUrl('https://x.com/ana2'));
    },

    'enlaces antiguos con #!/: cada perfil con su clave' => static function (): void {
        igual('claveUrl: dos perfiles con #!/ no se confunden con el dominio', true, Lote::claveUrl('https://twitter.com/#!/ana') !== Lote::claveUrl('https://twitter.com/#!/beto') && Lote::claveUrl('https://twitter.com/#!/ana') !== 'twitter.com');
        igual('claveUrl: un fragmento normal sigue ignorándose', Lote::claveUrl('https://x.com/ana'), Lote::claveUrl('https://x.com/ana#about'));
        $vistosHash = [];
        igual('repetida: dos perfiles con #!/ distintos no son repetidos', [false, false, true], [Lote::repetida('https://twitter.com/#!/ana', $vistosHash), Lote::repetida('https://twitter.com/#!/beto', $vistosHash), Lote::repetida('https://twitter.com/#!/ana', $vistosHash)]);
    },

    'los parámetros de rastreo se descartan solo donde lo son' => static function (): void {
        igual('claveUrl: ?t= o ?s= en otro sitio elige la página: no se descarta', true, Lote::claveUrl('https://example.org/perfil?t=ana') !== Lote::claveUrl('https://example.org/perfil?t=beto'));
        igual('claveUrl: en X, ?s= y ?t= sí son de rastreo', Lote::claveUrl('https://x.com/ana'), Lote::claveUrl('https://x.com/ana?s=20&t=AbCdEf'));
        igual('claveUrl: en Facebook, ?ref= es de rastreo; en otro sitio no', [true, false], [
            Lote::claveUrl('https://www.facebook.com/ana?ref=bookmarks') === Lote::claveUrl('https://facebook.com/ana'),
            Lote::claveUrl('https://example.org/ana?ref=1') === Lote::claveUrl('https://example.org/ana'),
        ]);
        igual('claveUrl: en YouTube, ?si= es de rastreo', Lote::claveUrl('https://youtube.com/@ana'), Lote::claveUrl('https://youtube.com/@ana?si=XYZ'));
    },

    'páginas repetidas' => static function (): void {
        $vistos = [];
        igual('repetida: la primera vez no, la segunda (con otra forma de la URL) sí', [false, true, true], [
            Lote::repetida('https://www.instagram.com/ana/', $vistos),
            Lote::repetida('https://instagram.com/ana?igshid=XYZ', $vistos),
            Lote::repetida('https://m.instagram.com/Ana#x', $vistos),
        ]);
        igual('repetida: una URL nula nunca es repetida', [false, false], [Lote::repetida(null, $vistos), Lote::repetida(null, $vistos)]);
        // Los identificadores que distinguen mayúsculas no se confunden al deduplicar; la exclusión sigue siendo de más
        $vistosYt = [];
        igual('repetida: dos videos cuyo id solo difiere en mayúsculas no son repetidos', [false, false], [Lote::repetida('https://youtube.com/watch?v=aBcDeFgHiJk', $vistosYt), Lote::repetida('https://youtube.com/watch?v=ABCDEFGHIJK', $vistosYt)]);
        igual('repetida: el usuario (primer tramo) sí ignora mayúsculas', [false, true], [Lote::repetida('https://www.instagram.com/Ana/p/AbC/', $vistosYt), Lote::repetida('https://instagram.com/ana/p/AbC', $vistosYt)]);
    },
];
