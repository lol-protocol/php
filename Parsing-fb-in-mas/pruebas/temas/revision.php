<?php

declare(strict_types=1);

use ParsingFbInMas\Detector;
use ParsingFbInMas\Revision;
use ParsingFbInMas\Sensibles;

/** Marcas de revisión: el filtro de difamación y los datos sensibles. */
return [
    'sensibles en español' => static function (): void {
        igual('sensibles: una biografía normal no marca nada', [], Sensibles::buscar('Genealogista aficionada y archivera.'));
        igual('sensibles: salud y religión, con tilde y mayúscula', ['salud', 'religión'], Sensibles::buscar('Tengo CÁNCER y soy testigo de Jehová'));
        igual('sensibles: política y origen étnico', ['política o sindical', 'origen étnico'], Sensibles::buscar('Militante del partido comunista, mapuche'));
        igual('sensibles: palabras ambiguas no dan falsas alarmas', [], Sensibles::buscar('Barrio Iglesia Vieja, Roma, Italia'));
        // Texto en forma NFD (la tilde como carácter aparte): debe marcar igual que el mismo texto compuesto.
        foreach (['Tengo cáncer' => ['salud'], 'Soy católica' => ['religión'], 'Témoin de Jéhovah' => ['religión'], 'Diagnóstico médico' => ['salud'], 'lésbica' => ['vida sexual']] as $frase => $categorias) {
            $descompuesta = \Normalizer::normalize($frase, \Normalizer::FORM_D);
            igual("sensibles: «{$frase}» en NFD marca igual", [$categorias, $categorias], [Sensibles::buscar($frase), Sensibles::buscar(is_string($descompuesta) ? $descompuesta : '')]);
        }
        igual('sensibles: una raíz no marca a media palabra', [], Sensibles::buscar('Mi profesión es la tecnología'));
    },

    'sensibles en otros idiomas' => static function (): void {
        foreach ([
            ['francés', 'Je suis catholique et j\'ai un cancer', ['salud', 'religión']],
            ['portugués', 'Sou católica e tenho depressão', ['salud', 'religión']],
            ['italiano', 'Sono ebreo e ho il diabete', ['salud', 'religión']],
            ['alemán', 'Ich bin jüdisch und habe Krebs', ['salud', 'religión']],
            ['alemán política', 'Mitglied der Gewerkschaft, Sinti', ['política o sindical', 'origen étnico']],
            ['francés vida sexual', 'Je suis lesbienne', ['vida sexual']],
            ['italiano salud', 'Ho una malattia cronica', ['salud']],
            ['español: cristiana', 'Soy cristiana y madre', ['religión']],
            ['portugués: cristão', 'Sou cristão', ['religión']],
            ['francés: chrétien', 'Je suis chrétienne', ['religión']],
            ['alemán: christlich', 'Eine christliche Familie', ['religión']],
            ['hinduismo y sijismo', 'Hindu, sikh', ['religión']],
            ['portugués origen', 'Sou de origem cigana e quilombola', ['origen étnico']],
        ] as [$idioma, $frase, $esperadas]) {
            igual("sensibles ($idioma): $frase", $esperadas, Sensibles::buscar($frase));
        }
        igual('sensibles: el nombre «Cristian» no marca nada (solo «cristiano/a»)', [], Sensibles::buscar('Cristian Pérez, archivero, y su hermana Cristina'));
        foreach (['Historia de Roma y de la Iglesia', 'Histoire de Rome et de son église', 'Genealogista e arquivista', 'Archivar und Familienforscher', 'Storia della famiglia e dei registri'] as $limpia) {
            igual("sensibles: «{$limpia}» no marca nada", [], Sensibles::buscar($limpia));
        }
    },

    'reparto entre el filtro y Sensibles' => static function (): void {
        // El reparto que documenta el README: filtro normal (de un tercero), modo biografía (de uno mismo, spa y eng)
        // y Sensibles (lo que lo anterior no ve), sin repetir la misma categoría.
        $tiene = static fn (array $marcas, string $marca): bool => in_array($marca, $marcas, true);
        $deTercero = Revision::marcas('Fulano tiene cáncer');
        igual('revision: lo dicho de un tercero lo marca el filtro en su modo normal', [true, false], [$tiene($deTercero, 'dato sensible (salud)'), $tiene($deTercero, 'posible dato sensible: salud')]);
        $deUnoMismo = Revision::marcas('Tengo cáncer');
        igual('revision: lo dicho de uno mismo lo marca el modo biografía y Sensibles no lo repite', [true, false], [$tiene($deUnoMismo, 'dato sensible (salud)'), $tiene($deUnoMismo, 'posible dato sensible: salud')]);
        igual('revision: religión de un tercero, por el filtro normal', true, $tiene(Revision::marcas('la familia era judía'), 'dato sensible (religión)'));
        // Cada categoría de Sensibles tiene su etiqueta del filtro: si no, saldrían duplicadas.
        foreach ([
            ['salud', 'Tengo diabetes', 'dato sensible (salud)'],
            ['religión', 'Soy evangélica', 'dato sensible (religión)'],
            ['política o sindical', 'Soy comunista', 'dato sensible (opinión política)'],
            ['vida sexual', 'Soy gay', 'dato sensible (orientación sexual)'],
            ['origen étnico', 'Soy mapuche', 'dato sensible (origen étnico)'],
            ['salud (inglés)', 'I have cancer', 'sensitive data (health)'],
        ] as [$categoria, $texto, $etiqueta]) {
            $m = Revision::marcas($texto);
            igual("revision: $categoria, «{$texto}»: la marca el filtro y Sensibles no la duplica", [true, 1], [$tiene($m, $etiqueta), count($m)]);
        }
        // Lo que el filtro no ve, lo cubre Sensibles: otros idiomas y biografías sin verbo.
        igual('revision: otros idiomas los cubre Sensibles', ['posible dato sensible: salud', 'posible dato sensible: religión'], Revision::marcas('Je suis catholique et j\'ai un cancer'));
        igual('revision: una biografía sin verbo la cubre Sensibles', ['posible dato sensible: origen étnico'], Revision::marcas('Mapuche. Archivera y genealogista'));
        igual('revision: «Militante comunista» sin verbo la cubre Sensibles', ['posible dato sensible: política o sindical'], Revision::marcas('Militante comunista, historiadora'));
        igual('revision: una biografía limpia no marca nada', [], Revision::marcas('Genealogista aficionada y archivera.'));
        igual('revision: un RUT sale marcado', true, in_array('dato personal (RUT)', Revision::marcas('Mi RUT es 12.345.678-5'), true));
        igual('revision: una acusación sale marcada', true, in_array('acusación de delito', Revision::marcas('Ese tipo es un ladrón y estuvo preso por robo'), true));
        igual('revision: sin etiquetas repetidas', Revision::marcas('cáncer cáncer cáncer'), array_values(array_unique(Revision::marcas('cáncer cáncer cáncer'))));
    },

    'las marcas salen en el perfil' => static function (): void {
        $conRut = '<link rel="canonical" href="https://x.com/uno"><meta property="og:title" content="Uno (@uno) / X"><meta property="og:description" content="Mi RUT es 12.345.678-5 y tengo diabetes">';
        $marcado = Detector::analizar($conRut)->aArreglo();
        igual('perfil: las marcas salen en el perfil', true, in_array('dato personal (RUT)', $marcado['marcas'], true) && in_array('dato sensible (salud)', $marcado['marcas'], true));
        igual('perfil: avisa que hay que leer con cuidado', true, str_starts_with(implode('|', array_filter($marcado['avisos'], static fn (string $a): bool => str_starts_with($a, 'leer el texto'))), 'leer el texto con cuidado'));
        igual('perfil: el texto no se borra ni se cambia', 'Mi RUT es 12.345.678-5 y tengo diabetes', $marcado['descripcion']);
        igual('perfil: sin revisión, sin marcas', [], Detector::analizar($conRut, null, false)->aArreglo()['marcas']);
        igual('perfil: una biografía limpia no tiene marcas', [], Detector::analizar(muestra('facebook'))->aArreglo()['marcas']);
    },

    'sin texto no se llama al filtro ni se avisa de su falta' => static function (): void {
        $filtroAntes = getenv('FILTRO_DIFAMACION_DIR');
        putenv('FILTRO_DIFAMACION_DIR=/no/existe/el/filtro');
        $sinFiltroSinTexto = Detector::analizar('<link rel="canonical" href="https://x.com/uno"><meta property="og:title" content="Uno (@uno) / X">')->avisos;
        $sinFiltroConTexto = Detector::analizar('<link rel="canonical" href="https://x.com/uno"><meta property="og:title" content="Uno (@uno) / X"><meta property="og:description" content="Algo">')->avisos;
        putenv($filtroAntes === false ? 'FILTRO_DIFAMACION_DIR' : 'FILTRO_DIFAMACION_DIR=' . $filtroAntes);
        $avisoFiltro = 'sin filtro de difamación (falta ../defamatory-content-review/): solo se marcan términos sensibles';
        igual('revisión: un perfil sin texto no avisa de que falta el filtro (ni lo llama)', false, in_array($avisoFiltro, $sinFiltroSinTexto, true));
        igual('revisión: un perfil con texto sí avisa de que falta el filtro', true, in_array($avisoFiltro, $sinFiltroConTexto, true));
    },
];
