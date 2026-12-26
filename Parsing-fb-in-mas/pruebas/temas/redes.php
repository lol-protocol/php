<?php

declare(strict_types=1);

use ParsingFbInMas\Analizador;
use ParsingFbInMas\Detector;

/** Cada red social: qué se lee de una página guardada de ejemplo. */
return [
    'Facebook: un perfil «/people/Nombre/número» tiene usuario y no avisa de que no lo tiene' => static function (): void {
        $pagina = static fn (string $url): array => Detector::analizar('<html><head><link rel="canonical" href="' . $url . '"><meta property="og:title" content="Ana Ejemplo | Facebook"></head></html>', '2026-12-25', false)->aArreglo();
        $conNumero = $pagina('https://www.facebook.com/people/Ana-Ejemplo/100000000000001/');
        igual('Facebook: /people/Nombre/número da el usuario id:número', 'id:100000000000001', $conNumero['usuario']);
        igual('Facebook: y no avisa «sin usuario»', [], $conNumero['avisos']);
        $grupos = $pagina('https://www.facebook.com/groups/ejemplo');
        igual('Facebook: una ruta reservada sin usuario sí avisa', [null, true], [$grupos['usuario'], str_contains(implode(' ', $grupos['avisos']), 'sin usuario')]);
    },

    'facebook' => static function (): void {
        $f = Detector::analizar(muestra('facebook'), '2026-11-04')->aArreglo();
        igual('facebook: red', 'facebook', $f['red']);
        igual('facebook: nombre sin « | Facebook»', 'Ana Ejemplo', $f['nombre']);
        igual('facebook: usuario', 'ana.ejemplo', $f['usuario']);
        igual('facebook: descripción sin el contador de Me gusta', 'Genealogista aficionada & archivera.', $f['descripcion']);
        igual('facebook: url', 'https://www.facebook.com/ana.ejemplo/', $f['url']);
        igual('facebook: captura', '2026-11-04', $f['capturado']);
        igual('facebook: sin avisos si trae todo', [], $f['avisos']);

        $f = Detector::analizar(muestra('facebook-id'))->aArreglo();
        igual('facebook profile.php: usuario por id', 'id:100000000000001', $f['usuario']);
        igual('facebook: sin fecha de captura se avisa', true, in_array('sin fecha de captura: anótala al citar la fuente', $f['avisos'], true));
    },

    'linkedin: una página de empresa, escuela o grupo avisa que no es una persona' => static function (): void {
        foreach (['company/acme', 'school/uni', 'showcase/x', 'groups/123', 'jobs/view/1'] as $ruta) {
            $avisos = Detector::analizar('<link rel="canonical" href="https://www.linkedin.com/' . $ruta . '"><meta property="og:title" content="Acme | LinkedIn">', '2026-12-25', false)->aArreglo()['avisos'];
            igual("linkedin: {$ruta} avisa", true, count(array_filter($avisos, static fn (string $a): bool => str_contains($a, 'no es una persona') || str_contains($a, 'no de una persona'))) === 1);
        }
        $avisos = Detector::analizar('<link rel="canonical" href="https://www.linkedin.com/in/ana"><meta property="og:title" content="Ana Ejemplo - Ingeniera | LinkedIn">', '2026-12-25', false)->aArreglo()['avisos'];
        igual('linkedin: un perfil de persona no avisa de empresa', [], array_values(array_filter($avisos, static fn (string $a): bool => str_contains($a, 'persona'))));
    },

    'json-ld envuelto en CDATA (con // o con /* */) se lee igual' => static function (): void {
        $json = '{"@context":"https://schema.org","@type":"Person","name":"Ana Ejemplo","jobTitle":"Archivista"}';
        foreach (['sin envoltura' => $json, 'con //' => "//<![CDATA[\n$json\n//]]>", 'con /* */' => "/*<![CDATA[*/\n$json\n/*]]>*/", 'con espacios' => "  <![CDATA[ $json ]]>  "] as $caso => $texto) {
            $p = Detector::analizar('<html><head><link rel="canonical" href="https://ejemplo.org/ana"><script type="application/ld+json">' . $texto . '</script></head></html>', '2026-12-25', false)->aArreglo();
            igual("json-ld CDATA: {$caso}", 'Ana Ejemplo', $p['nombre']);
        }
    },

    'linkedin' => static function (): void {
        $l = Detector::analizar(muestra('linkedin'))->aArreglo();
        igual('linkedin: red (subdominio cl.)', 'linkedin', $l['red']);
        igual('linkedin: nombre', 'Carla Prueba', $l['nombre']);
        igual('linkedin: titular', 'Archivista - Archivo Nacional', $l['titular']);
        igual('linkedin: lugar', 'Santiago, Chile', $l['lugar']);
        igual('linkedin: usuario', 'carla-prueba-0000', $l['usuario']);
    },

    'twitter' => static function (): void {
        $t = Detector::analizar(muestra('twitter'))->aArreglo();
        igual('twitter: red (x.com)', 'twitter', $t['red']);
        igual('twitter: nombre', 'Dana Ejemplo', $t['nombre']);
        igual('twitter: usuario', 'danaejemplo', $t['usuario']);
        igual('twitter: descripción', 'Historia familiar y registros parroquiales.', $t['descripcion']);
    },

    'instagram' => static function (): void {
        $i = Detector::analizar(muestra('instagram'))->aArreglo();
        igual('instagram: red', 'instagram', $i['red']);
        igual('instagram: nombre', 'Ana Ejemplo', $i['nombre']);
        igual('instagram: usuario con punto', 'ana.ejemplo', $i['usuario']);
        igual('instagram: solo la biografía', 'Fotos de archivos y abuelos.', $i['descripcion']);
        igual('instagram: los contadores no salen', false, str_contains((string) json_encode($i), 'Followers'));
    },

    'github: sin og:title, el nombre sale de <title> como en las demás redes' => static function (): void {
        $g = Detector::analizar('<html><head><link rel="canonical" href="https://github.com/octocat"><title>octocat (Ana Ejemplo) · GitHub</title></head></html>', '2026-12-26', false)->aArreglo();
        igual('github <title>: usuario y nombre', ['octocat', 'Ana Ejemplo'], [$g['usuario'], $g['nombre']]);
        $g = Detector::analizar('<html><head><link rel="canonical" href="https://github.com/octocat"><title>octocat</title></head></html>', '2026-12-26', false)->aArreglo();
        igual('github <title> solo con el usuario: sin nombre', ['octocat', null], [$g['usuario'], $g['nombre']]);
    },

    'youtube, tiktok, github y pinterest' => static function (): void {
        $y = Detector::analizar(muestra('youtube'))->aArreglo();
        igual('youtube: usuario sin @', 'anaejemplo', $y['usuario']);
        igual('youtube: nombre', 'Ana Ejemplo', $y['nombre']);
        $k = Detector::analizar(muestra('tiktok'))->aArreglo();
        igual('tiktok: usuario con punto', 'ana.ejemplo', $k['usuario']);
        igual('tiktok: nombre sin «Official | TikTok»', 'Ana Ejemplo', $k['nombre']);
        $gh = Detector::analizar(muestra('github'))->aArreglo();
        igual('github: nombre entre paréntesis', 'Ana Ejemplo', $gh['nombre']);
        igual('github: usuario', 'anaejemplo', $gh['usuario']);
        igual('github: biografía sin la cola «has N repositories»', 'Transcribo actas con código.', $gh['descripcion']);
        $pi = Detector::analizar(muestra('pinterest'))->aArreglo();
        igual('pinterest: usuario', 'anaejemplo', $pi['usuario']);
        igual('pinterest: nombre', 'Ana Ejemplo', $pi['nombre']);
    },

    'mastodon, bluesky y threads' => static function (): void {
        $ma = Detector::analizar(muestra('mastodon'))->aArreglo();
        igual('mastodon: se reconoce por el título, sin dominio fijo', 'mastodon', $ma['red']);
        igual('mastodon: usuario con su instancia', 'ana@mastodon.example', $ma['usuario']);
        igual('mastodon: nombre sin el «(@…)»', 'Ana Ejemplo', $ma['nombre']);
        igual('mastodon: biografía', 'Archivera. Transcribo actas parroquiales.', $ma['descripcion']);
        $bs = Detector::analizar(muestra('bluesky'))->aArreglo();
        igual('bluesky: red, usuario y nombre', ['bluesky', 'ana.bsky.social', 'Ana Ejemplo'], [$bs['red'], $bs['usuario'], $bs['nombre']]);
        igual('bluesky: sin «(@…)» en el título, el usuario sale de la ruta', 'ana.bsky.social', Detector::analizar('<link rel="canonical" href="https://bsky.app/profile/ana.bsky.social"><meta property="og:title" content="Ana Ejemplo">')->usuario);
        $th = Detector::analizar(muestra('threads'))->aArreglo();
        igual('threads: red, usuario y nombre', ['threads', 'ana.ejemplo', 'Ana Ejemplo'], [$th['red'], $th['usuario'], $th['nombre']]);
        igual('mastodon no se queda con una página de Twitter', 'twitter', Detector::analizar(muestra('twitter'))->red);
        igual('mastodon no se queda con una persona genérica', 'generico', Detector::analizar(muestra('generico'))->red);
        igual('un título «(@usuario)» sin instancia no es Mastodon', 'generico', Detector::analizar('<meta property="og:title" content="Ana (@ana)"><script type="application/ld+json">{"@type":"Person","name":"Ana"}</script>')->red);
    },

    'genérico (schema.org Person)' => static function (): void {
        $g = Detector::analizar(muestra('generico'))->aArreglo();
        igual('genérico: red', 'generico', $g['red']);
        igual('genérico: nombre', 'Elena Ficticia', $g['nombre']);
        igual('genérico: titular', 'Paleógrafa', $g['titular']);
        igual('genérico: lugar', 'Valparaíso, CL', $g['lugar']);
    },

    'el usuario sale de la ruta si el título no lo trae' => static function (): void {
        igual('tiktok: usuario desde la ruta si el título no lo trae', 'ana.ejemplo', Detector::analizar('<link rel="canonical" href="https://www.tiktok.com/@ana.ejemplo"><meta property="og:title" content="TikTok">')->usuario);
        igual('youtube: una ruta de canal («/channel/UC…») da su identificador como usuario', 'UC123', Detector::analizar('<link rel="canonical" href="https://www.youtube.com/channel/UC123"><meta property="og:title" content="Canal">')->usuario);
        $usuario = static fn (string $url): ?string => Detector::analizar('<link rel="canonical" href="' . $url . '"><meta property="og:title" content="Canal">')->usuario;
        igual('youtube: /c/AnaEjemplo', 'AnaEjemplo', $usuario('https://www.youtube.com/c/AnaEjemplo'));
        igual('youtube: /user/anaej', 'anaej', $usuario('https://www.youtube.com/user/anaej'));
        igual('youtube: /@ana sigue dando «ana»', 'ana', $usuario('https://www.youtube.com/@ana'));
        igual('youtube: la página de inicio no da usuario', null, $usuario('https://www.youtube.com/'));
        igual('youtube: una ruta sin canal («/feed/trending») no da usuario', null, $usuario('https://www.youtube.com/feed/trending'));
        igual('pinterest: sin paréntesis cae al usuario de la ruta', 'anaejemplo', Detector::analizar('<link rel="canonical" href="https://www.pinterest.com/anaejemplo/"><meta property="og:title" content="Ana Ejemplo | Pinterest">')->usuario);
        igual('genérico: el titular también sale', 'Paleógrafa', Detector::analizar(muestra('generico'))->titular);
    },

    'cada analizador dice su red y sus dominios' => static function (): void {
        $redes = array_map(static fn (Analizador $a): string => $a::RED, Detector::analizadores());
        igual('analizadores: todos ponen RED, y ninguna se repite', $redes, array_values(array_unique(array_filter($redes))));
        $sinDominio = array_filter(Detector::analizadores(), static fn (Analizador $a): bool => $a::DOMINIOS === []);
        igual('analizadores: solo Mastodon y el genérico van sin dominio', ['mastodon', 'generico'], array_values(array_map(static fn (Analizador $a): string => $a::RED, $sinDominio)));
    },

    'rutas que no son perfiles' => static function (): void {
        $pagina = static fn (string $url, string $titulo): array => Detector::analizar(
            '<link rel="canonical" href="' . $url . '"><meta property="og:title" content="' . $titulo . '">'
        )->aArreglo();
        igual('facebook /people/: usuario por número', 'id:100000000000001', $pagina('https://www.facebook.com/people/Ana-Ejemplo/100000000000001/', 'Ana Ejemplo')['usuario']);
        $home = $pagina('https://x.com/home', 'Ana Ejemplo');
        igual('twitter /home: sin usuario', null, $home['usuario']);
        igual('twitter /home: avisa que no es un perfil', true, in_array('la dirección parece una publicación u otra página, no un perfil: sin usuario', $home['avisos'], true));
        igual('instagram /p/: sin usuario', null, $pagina('https://www.instagram.com/p/ABC123/', 'Ana Ejemplo')['usuario']);
        igual('github /orgs/: sin usuario', null, $pagina('https://github.com/orgs/acme/people', 'Acme')['usuario']);
        igual('instagram: un usuario normal sigue saliendo', 'ana.ejemplo', $pagina('https://www.instagram.com/ana.ejemplo/', 'Ana (@ana.ejemplo)')['usuario']);
    },
];
