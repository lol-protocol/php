<?php

declare(strict_types=1);

use ParsingFbInMas\Detector;

/** Una publicación no es un perfil: su texto no se guarda. */
return [
    'publicaciones y perfiles de cada red' => static function (): void {
        foreach ([
            ['twitter', 'https://x.com/ana/status/123', 'Ana (@ana) on X'],
            ['facebook /posts/', 'https://www.facebook.com/ana.ejemplo/posts/998877', 'Ana'],
            ['facebook photo.php', 'https://www.facebook.com/photo.php', 'Ana'],
            ['instagram /p/', 'https://www.instagram.com/p/ABC123/', 'Ana (@ana) • Instagram'],
            ['tiktok video', 'https://www.tiktok.com/@ana/video/1234567890', 'Ana (@ana) | TikTok'],
            ['youtube watch', 'https://www.youtube.com/watch', 'Un video'],
            ['linkedin posts', 'https://www.linkedin.com/posts/ana-ejemplo_algo-123', 'Ana - Cargo | LinkedIn'],
            ['threads post', 'https://www.threads.net/@ana/post/Cxyz', 'Ana (@ana) • Threads'],
            ['bluesky post', 'https://bsky.app/profile/ana.bsky.social/post/3k', 'Ana (@ana.bsky.social)'],
            ['pinterest pin', 'https://www.pinterest.com/pin/12345/', 'Un pin'],
        ] as [$red, $url, $titulo]) {
            $pub = paginaConTexto($url, $titulo);
            igual("publicación ($red): no se guarda su texto y se avisa", [null, true], [
                $pub->descripcion,
                in_array('la dirección es de una publicación, no de un perfil: su texto no se guarda (ni descripción, ni nombre, ni titular, ni lugar)', $pub->avisos, true),
            ]);
        }
        foreach ([
            ['twitter', 'https://x.com/ana', 'Ana (@ana) / X'],
            ['facebook', 'https://www.facebook.com/ana.ejemplo', 'Ana'],
            ['tiktok', 'https://www.tiktok.com/@ana', 'Ana (@ana) | TikTok'],
            ['youtube', 'https://www.youtube.com/@ana', 'Ana'],
            ['linkedin', 'https://www.linkedin.com/in/ana-ejemplo', 'Ana - Cargo | LinkedIn'],
            ['bluesky', 'https://bsky.app/profile/ana.bsky.social', 'Ana (@ana.bsky.social)'],
        ] as [$red, $url, $titulo]) {
            igual("perfil ($red): sí conserva su descripción", 'TEXTO DE LA PAGINA', paginaConTexto($url, $titulo)->descripcion);
        }
        igual('publicación: el nombre tampoco se guarda (el título puede ser el texto), pero el usuario sí', [null, 'ana'], [paginaConTexto('https://x.com/ana/status/123', 'Ana (@ana) on X')->nombre, paginaConTexto('https://x.com/ana/status/123', 'Ana (@ana) on X')->usuario]);
    },

    'más formas de publicación, y perfiles que no lo son' => static function (): void {
        $avisoPublicacion = 'la dirección es de una publicación, no de un perfil: su texto no se guarda (ni descripción, ni nombre, ni titular, ni lugar)';
        foreach ([
            ['youtu.be', 'https://youtu.be/dQw4w9WgXcQ', 'Un video'],
            ['youtube /clip/', 'https://www.youtube.com/clip/UgkxABC', 'Un clip'],
            ['youtube /playlist', 'https://www.youtube.com/playlist', 'Una lista'],
            ['instagram /usuario/p/', 'https://www.instagram.com/ana/p/ABC123/', 'Ana (@ana) • Instagram'],
            ['instagram /usuario/reel/', 'https://www.instagram.com/ana/reel/ABC123/', 'Ana (@ana) • Instagram'],
            ['facebook /usuario/photos/ID', 'https://www.facebook.com/ana.ejemplo/photos/123456', 'Ana'],
            ['facebook /groups/…/posts/', 'https://www.facebook.com/groups/12345/posts/678', 'Un grupo'],
            ['facebook /watch', 'https://www.facebook.com/watch/?v=123', 'Un video'],
        ] as [$red, $url, $titulo]) {
            $pub = paginaConTexto($url, $titulo);
            igual("publicación ($red): sin descripción y con aviso", [null, true], [$pub->descripcion, in_array($avisoPublicacion, $pub->avisos, true)]);
        }
        foreach (['https://www.facebook.com/ana.ejemplo/photos', 'https://www.facebook.com/ana.ejemplo/videos', 'https://youtu.be/', 'https://www.instagram.com/ana/reels/', 'https://www.facebook.com/p/Ana-Ejemplo-100000000000001/'] as $perfilReal) {
            igual("no es una publicación: $perfilReal", false, in_array($avisoPublicacion, paginaConTexto($perfilReal, 'Ana')->avisos, true));
        }
    },

    'el título de una publicación puede ser su texto: no llega ni al nombre ni a las marcas' => static function (): void {
        $fuga = Detector::analizar('<link rel="canonical" href="https://www.facebook.com/ana.ejemplo/posts/998877"><meta property="og:title" content="Mi número es 912345678, llámame">');
        igual('publicación: el teléfono del título no llega al nombre ni a las marcas', [null, []], [$fuga->nombre, $fuga->marcas]);
        igual('publicación: no avisa «sin nombre» (no es un perfil)', false, str_starts_with(implode('|', $fuga->avisos), 'sin nombre') || in_array('sin nombre: la página no trae las etiquetas que se leen; quizá pide iniciar sesión', $fuga->avisos, true));
    },
];
