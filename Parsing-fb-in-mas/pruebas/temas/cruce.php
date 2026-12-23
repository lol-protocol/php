<?php

declare(strict_types=1);

use ParsingFbInMas\Cruce;
use ParsingFbInMas\Detector;
use ParsingFbInMas\OpcionesCruce;

/** Cruce entre fallecidos: candidatos, nunca una fusión. */
return [
    'muestras de wikitree y find a grave' => static function (): void {
        $pw = Detector::analizar(muestra('wikitree'))->aArreglo();
        $pf = Detector::analizar(muestra('findagrave'))->aArreglo();
        $c = Cruce::candidatos([$pw], [$pf]);
        igual('cruce: «González» y «Gonsales» son la misma persona candidata', 1, count($c['candidatos']));
        igual('cruce: nunca es una fusión', true, str_contains($c['candidatos'][0]['estado'] ?? '', 'no es una fusión'));
        $distinto = $pf;
        $distinto['nacimiento'] = '1900';
        igual('cruce: nacimientos a más de 5 años no son candidatos', 0, count(Cruce::candidatos([$pw], [$distinto])['candidatos']));
        $vivoSocial = Detector::analizar(muestra('instagram'))->aArreglo();
        $vivoSocial['nombre'] = 'María González Ficticia';
        $c = Cruce::candidatos([$vivoSocial], [$pw]);
        igual('cruce: un perfil que puede estar vivo no se cruza', 0, count($c['candidatos']));
        igual('cruce: se cuenta el perfil omitido', 1, $c['excluidos_vivos']);
    },

    'nombres y lugares' => static function (): void {
        // Partículas y nombre de pila en el cruce
        $fallecido = static fn (string $nombre, string $nac, ?string $lugar = null): array => [
            'red' => 'x', 'url' => 'u-' . $nombre, 'nombre' => $nombre, 'nacimiento' => $nac, 'muerte' => '1920',
            'lugar_nacimiento' => $lugar, 'posiblemente_vivo' => false,
        ];
        $compuesto = 'José Núñez Pérez';
        $descompuesto = \Normalizer::normalize($compuesto, \Normalizer::FORM_D);
        igual('cruce: el mismo nombre compuesto y en NFD (tilde suelta) se cruza', [1, 1], [
            count(Cruce::candidatos([$fallecido($compuesto, '1850')], [$fallecido(is_string($descompuesto) ? $descompuesto : '', '1850')])['candidatos']),
            count(Cruce::candidatos([$fallecido(is_string($descompuesto) ? $descompuesto : '', '1850')], [$fallecido(is_string($descompuesto) ? $descompuesto : '', '1850')])['candidatos']),
        ]);
        // Años antes de nuestra era («-0500», como los escribe Wikidata): se leen con su signo, no se pierden
        $conAnio = static fn (string $nacimiento): array => $fallecido('Ana Pérez', $nacimiento);
        igual('cruce: -0500 y 0500 no son el mismo año', 0, count(Cruce::candidatos([$conAnio('-0500')], [$conAnio('0500')])['candidatos']));
        igual('cruce: -0500 y -0500 sí', 1, count(Cruce::candidatos([$conAnio('-0500')], [$conAnio('-0500')])['candidatos']));
        // Puntuación que no es espacio ni guion corto: separa palabras («Jean–Luc», «(de Soto)») y el apóstrofo une («O'Brien» = «OBrien»)
        foreach ([['Jean–Luc Picard', 'Jean Luc Picard'], ['Ana López (de Soto)', 'Ana López Soto'], ["Patrick O'Brien", 'Patrick OBrien'], ['Patrick O’Brien', "Patrick O'Brien"], ['Ana "Anita" Soto', 'Ana Anita Soto']] as [$uno, $otro]) {
            igual("cruce: «{$uno}» se cruza con «{$otro}»", 1, count(Cruce::candidatos([$fallecido($uno, '1850')], [$fallecido($otro, '1850')])['candidatos']));
        }
        igual('cruce: «Patrick O\'Brien» no es «Patrick Brien»', 0, count(Cruce::candidatos([$fallecido("Patrick O'Brien", '1850')], [$fallecido('Patrick Brien', '1850')])['candidatos']));
        igual('cruce: «María de la Cruz» no es «José de la Cruz»', 0,
            count(Cruce::candidatos([$fallecido('María de la Cruz', '1850')], [$fallecido('José de la Cruz', '1850')])['candidatos']));
        igual('cruce: «María de la Cruz Soto» sí es «Maria Cruz Soto»', 1,
            count(Cruce::candidatos([$fallecido('María de la Cruz Soto', '1850')], [$fallecido('Maria Cruz Soto', '1850')])['candidatos']));
        igual('cruce: el orden «Apellido, Nombre» no estorba', 1,
            count(Cruce::candidatos([$fallecido('González, María', '1850')], [$fallecido('María González', '1850')])['candidatos']));

        // El país solo no es evidencia de lugar
        $solo = Cruce::candidatos([$fallecido('Ana Pérez', '1850', 'Chile')], [$fallecido('Ana Pérez Soto', '1850', 'Chile')])['candidatos'];
        igual('cruce: «Chile» contra «Chile» no suma evidencia de lugar', false, str_contains(implode('|', $solo[0]['evidencia'] ?? []), 'lugar'));
        $ciudad = Cruce::candidatos([$fallecido('Ana Pérez', '1850', 'Valparaíso, Chile')], [$fallecido('Ana Pérez Soto', '1850', 'Valparaiso, Chile')])['candidatos'];
        igual('cruce: la misma ciudad sí suma', true, str_contains(implode('|', $ciudad[0]['evidencia'] ?? []), 'lugar'));
        $q = Cruce::candidatos([$fallecido('Ana Pérez', '1850', 'Q2887')], [$fallecido('Ana Pérez Soto', '1850', 'Q2887')])['candidatos'];
        igual('cruce: el mismo identificador de Wikidata suma', true, str_contains(implode('|', $q[0]['evidencia'] ?? []), 'lugar'));
    },

    'opciones, parientes y generadores' => static function (): void {
        $ficha = static fn (string $nombre, string $nac, ?string $lugar = null, array $parientes = []): array => [
            'red' => 'x', 'url' => 'u-' . $nombre, 'nombre' => $nombre, 'nacimiento' => $nac, 'muerte' => '1920',
            'lugar_nacimiento' => $lugar, 'parientes' => $parientes, 'posiblemente_vivo' => false,
        ];
        $pa = $ficha('Ana Pérez Soto', '1850');
        $pb = $ficha('Ana Pérez Soto', '1853');
        igual('opciones: por defecto, 3 años de diferencia sí es candidata', 1, count(Cruce::candidatos([$pa], [$pb])['candidatos']));
        igual('opciones: --anios=2 la descarta', 0, count(Cruce::candidatos([$pa], [$pb], 'spa', new OpcionesCruce(0.6, 2))['candidatos']));
        igual('opciones: tres palabras en común exigidas, con solo dos coincidentes, no hay candidata', 0,
            count(Cruce::candidatos([$ficha('Ana Pérez', '1850')], [$ficha('Ana Pérez Soto', '1850')], 'spa', new OpcionesCruce(0.6, 5, 3))['candidatos']));
        $parcialA = $ficha('Ana Pérez', '1850');
        $parcialB = $ficha('Ana Pérez Soto', '1853');
        igual('opciones: con 2 de 3 palabras (puntaje 0,67), el mínimo por defecto la acepta', 1, count(Cruce::candidatos([$parcialA], [$parcialB])['candidatos']));
        igual('opciones: un puntaje mínimo de 0,9 la descarta', 0, count(Cruce::candidatos([$parcialA], [$parcialB], 'spa', new OpcionesCruce(0.9))['candidatos']));
        foreach ([[0.0, 5, 2], [1.5, 5, 2], [0.6, -1, 2], [0.6, 5, 0]] as [$u, $an, $pal]) {
            try {
                new OpcionesCruce($u, $an, $pal);
                igual("opciones: ($u, $an, $pal) lanza", true, false);
            } catch (InvalidArgumentException) {
                igual("opciones: ($u, $an, $pal) lanza", true, true);
            }
        }
        $padre = [['relacion' => 'padre', 'nombre' => 'Pedro Pérez', 'id' => 'Q1']];
        $conPadreA = Cruce::candidatos([$ficha('Ana Pérez', '1850', null, $padre)], [$ficha('Ana Pérez Soto', '1851', null, $padre)])['candidatos'];
        $sinPadre = Cruce::candidatos([$ficha('Ana Pérez', '1850')], [$ficha('Ana Pérez Soto', '1851')])['candidatos'];
        igual('parientes: el mismo padre por nombre suma evidencia', true, in_array('comparten un pariente por nombre', $conPadreA[0]['evidencia'] ?? [], true));
        igual('parientes: y sube el puntaje', true, ($conPadreA[0]['puntaje'] ?? 0) > ($sinPadre[0]['puntaje'] ?? 1) || ($conPadreA[0]['puntaje'] ?? 0) === 1.0);
        $otroPadre = Cruce::candidatos([$ficha('Ana Pérez', '1850', null, $padre)], [$ficha('Ana Pérez Soto', '1851', null, [['relacion' => 'padre', 'nombre' => 'Juan Rojas', 'id' => 'Q9']])])['candidatos'];
        igual('parientes: un padre con otro nombre no suma', false, in_array('comparten un pariente por nombre', $otroPadre[0]['evidencia'] ?? [], true));
        $sinNombre = Cruce::candidatos([$ficha('Ana Pérez', '1850', null, [['relacion' => 'padre', 'nombre' => null, 'id' => 'Q1']])], [$ficha('Ana Pérez Soto', '1851', null, [['relacion' => 'padre', 'nombre' => null, 'id' => 'Q1']])])['candidatos'];
        igual('parientes: sin nombre (solo un identificador) no se compara', false, in_array('comparten un pariente por nombre', $sinNombre[0]['evidencia'] ?? [], true));
        $generador = static function () use ($pa) {
            yield $pa;
        };
        $indiceB = Cruce::indexar([$pb]);
        $omitidosGen = 0;
        igual('cruce: A puede ser un generador y B un índice armado aparte', 1, count(Cruce::cruzar($generador(), $indiceB, 'spa', new OpcionesCruce(), $omitidosGen)));
        $vivoParaIndice = $ficha('Fulano Vivo', '1990');
        $vivoParaIndice['posiblemente_vivo'] = true;
        $indiceConVivo = Cruce::indexar([$pb, $vivoParaIndice]);
        igual('cruce: el índice omite a los que pueden estar vivos y los cuenta', [1, 1], [count($indiceConVivo->fichas), $indiceConVivo->omitidos]);
        igual('cruce: el índice solo guarda una referencia corta, no el perfil entero', ['red', 'url', 'nombre', 'nacimiento', 'muerte'], array_keys($indiceConVivo->fichas[0]['ref']));
    },
];
