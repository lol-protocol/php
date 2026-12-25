<?php

declare(strict_types=1);

use ParsingFbInMas\Perfil;
use ParsingFbInMas\Wikidata;
use ParsingFbInMas\WikidataEntidad;

/** Lectura de un volcado de Wikidata. */
return [
    'personas de la muestra' => static function (): void {
        /** @var list<array<string, mixed>> $leidas */
        $leidas = [];
        $r = Wikidata::recorrer(MUESTRAS . '/wikidata-muestra.json', static function ($p) use (&$leidas): void {
            $leidas[] = $p->aArreglo();
        }, null, null, '2026-11-04');
        igual('wikidata: solo humanos con fecha de muerte', ['Q1', 'Q4'], array_column($leidas, 'usuario'));
        igual('wikidata: nombre en español', 'María González Ficticia', $leidas[0]['nombre']);
        igual('wikidata: nacimiento al día', '1850-03-02', $leidas[0]['nacimiento']);
        igual('wikidata: muerte con precisión de mes', '1920-07', $leidas[0]['muerte']);
        igual('wikidata: lugar como identificador', 'Q2887', $leidas[0]['lugar_nacimiento']);
        igual('wikidata: parientes', [['relacion' => 'padre', 'nombre' => null, 'id' => 'Q2']], $leidas[0]['parientes']);
        igual('wikidata: etiqueta en inglés si no hay español', 'Fulano Extranjero', $leidas[1]['nombre']);
        igual('wikidata: precisión de año', '1900', $leidas[1]['muerte']);
        igual('wikidata: fallecido', false, $leidas[0]['posiblemente_vivo']);
        $chilenos = [];
        Wikidata::recorrer(MUESTRAS . '/wikidata-muestra.json', static function ($p) use (&$chilenos): void {
            $chilenos[] = $p->usuario;
        }, 'Q298');
        igual('wikidata: filtro por país', ['Q1'], $chilenos);
        $unico = [];
        Wikidata::recorrer(MUESTRAS . '/wikidata-muestra.json', static function ($p) use (&$unico): void {
            $unico[] = $p->usuario;
        }, null, 1);
        igual('wikidata: tope de personas', ['Q1'], $unico);
        try {
            Wikidata::recorrer(MUESTRAS . '/no-existe.json', static function (): void {
            });
            igual('wikidata: archivo inexistente lanza', true, false);
        } catch (RuntimeException) {
            igual('wikidata: archivo inexistente lanza', true, true);
        }
    },

    'identificadores: «Q42» sí; una palabra que empieza por Q, un número solo o texto de más, no' => static function (): void {
        igual('wikidata: referencia de una entidad para la lista de exclusión', ['red' => 'wikidata', 'usuario' => 'Q42', 'url' => 'https://www.wikidata.org/wiki/Q42'], Wikidata::referencia('Q42'));
        igual('wikidata: esId', [true, false, false, false, false, false], array_map([Wikidata::class, 'esId'], ['Q42', 'Quito', '42', 'Q42 ', "Q42\n", 'P31']));
    },

    'prefiltro' => static function (): void {
        $cuenta = Wikidata::recorrer(MUESTRAS . '/wikidata-muestra.json', static function (): void {
        });
        igual('wikidata: 3 líneas con muerte, 2 decodificadas (el gato no), 2 personas', [3, 2, 2], [$cuenta['leidas'], $cuenta['decodificadas'], $cuenta['aceptadas']]);
        $cuentaPais = Wikidata::recorrer(MUESTRAS . '/wikidata-muestra.json', static function (): void {
        }, 'Q298');
        igual('wikidata: con país solo se decodifica la chilena', [1, 1], [$cuentaPais['decodificadas'], $cuentaPais['aceptadas']]);
        // Un volcado con espacios («"id": "Q5"») no puede perder personas en silencio
        $espaciado = sys_get_temp_dir() . '/pfm-espaciado-' . getmypid() . '.json';
        file_put_contents($espaciado, str_replace(['"id":"', '":"'], ['"id": "', '": "'], (string) file_get_contents(MUESTRAS . '/wikidata-muestra.json')));
        $vistas = [];
        Wikidata::recorrer($espaciado, static function ($p) use (&$vistas): void {
            $vistas[] = $p->usuario;
        }, 'Q298');
        unlink($espaciado);
        igual('wikidata: el prefiltro tolera JSON con espacios', ['Q1'], $vistas);
        // Una línea con el identificador del país en otro lugar no cambia el resultado (el prefiltro solo descarta)
        $otro = Wikidata::recorrer(MUESTRAS . '/wikidata-muestra.json', static function (): void {
        }, 'Q99999');
        igual('wikidata: un país que nadie tiene no devuelve a nadie', [0, 0], [$otro['decodificadas'], $otro['aceptadas']]);
    },

    'comprimidos, líneas corruptas y progreso' => static function (): void {
        $muestraWd = (string) file_get_contents(MUESTRAS . '/wikidata-muestra.json');
        $gz = sys_get_temp_dir() . '/pfm-wd-' . getmypid() . '.json.gz';
        file_put_contents($gz, (string) gzencode($muestraWd));
        $deGz = [];
        $rGz = Wikidata::recorrer($gz, static function (Perfil $p) use (&$deGz): void {
            $deGz[] = $p->usuario;
        });
        unlink($gz);
        igual('wikidata: un .json.gz da las mismas personas que el texto plano', ['Q1', 'Q4'], $deGz);
        igual('wikidata: cuenta todas las líneas leídas (6: los corchetes y 4 entidades)', 6, $rGz['lineas']);
        $conRota = sys_get_temp_dir() . '/pfm-wd-rota-' . getmypid() . '.json';
        file_put_contents($conRota, str_replace("\n]", "\n,{\"id\":\"Q9\",\"P570\":{\"id\":\"Q5\"\n]", $muestraWd));
        $deRota = [];
        $rRota = Wikidata::recorrer($conRota, static function (Perfil $p) use (&$deRota): void {
            $deRota[] = $p->usuario;
        });
        unlink($conRota);
        igual('wikidata: una línea corrupta se salta y no detiene la corrida', [['Q1', 'Q4'], 1], [$deRota, $rRota['corruptas']]);
        $avisos = 0;
        Wikidata::recorrer(MUESTRAS . '/wikidata-muestra.json', static function (): void {
        }, null, null, null, static function (int $lineas, int $aceptadas) use (&$avisos): void {
            $avisos++;
        }, 2);
        igual('wikidata: el progreso se avisa cada N líneas (6 líneas, cada 2: 3 avisos)', 3, $avisos);
        $bz = sys_get_temp_dir() . '/pfm-wd-' . getmypid() . '.json.bz2';
        file_put_contents($bz, 'x');
        if (function_exists('bzopen')) {
            igual('wikidata: .bz2 con la extensión instalada no falla por falta de extensión', true, true);
        } else {
            try {
                Wikidata::recorrer($bz, static function (): void {
                });
                igual('wikidata: .bz2 sin la extensión lanza', true, false);
            } catch (RuntimeException $e) {
                igual('wikidata: .bz2 sin la extensión lanza y dice qué falta', true, str_contains($e->getMessage(), 'bz2'));
            }
        }
        unlink($bz);
    },

    'precisión menor que un año (década, siglo, milenio): no se escribe como si fuera un año exacto' => static function (): void {
        $conPrecision = static fn (int $precision): array => [
            'id' => 'Q1', 'labels' => ['es' => ['value' => 'Fulana']],
            'claims' => [
                'P31' => [['mainsnak' => ['datavalue' => ['value' => ['id' => 'Q5']]]]],
                'P569' => [['mainsnak' => ['datavalue' => ['value' => ['time' => '+1800-00-00T00:00:00Z', 'precision' => $precision]]]]],
                'P570' => [['mainsnak' => ['datavalue' => ['value' => ['time' => '+1900-00-00T00:00:00Z', 'precision' => $precision]]]]],
            ],
        ];
        foreach ([[9, '1800'], [8, null], [7, null], [6, null]] as [$precision, $esperado]) {
            igual("wikidata: precisión {$precision} da el nacimiento " . json_encode($esperado), $esperado, WikidataEntidad::persona($conPrecision($precision))?->aArreglo()['nacimiento'] ?? null);
        }
    },

    'una fecha de muerte de relleno no prueba que la persona murió' => static function (): void {
        $conMuerte = static fn (string $hora): array => [
            'id' => 'Q1', 'labels' => ['es' => ['value' => 'Fulana']],
            'claims' => [
                'P31' => [['mainsnak' => ['datavalue' => ['value' => ['id' => 'Q5']]]]],
                'P570' => [['mainsnak' => ['datavalue' => ['value' => ['time' => $hora, 'precision' => 11]]]]],
            ],
        ];
        foreach (['+0000-00-00T00:00:00Z', '+0000-01-01T00:00:00Z', '+1850-13-45T00:00:00Z', '+12345-01-01T00:00:00Z'] as $hora) {
            igual("wikidata: la muerte «{$hora}» no hace fallecida a nadie", null, WikidataEntidad::persona($conMuerte($hora)));
        }
        igual('wikidata: una fecha de muerte real se conserva', '1850-03-02', WikidataEntidad::persona($conMuerte('+1850-03-02T00:00:00Z'))?->aArreglo()['muerte'] ?? null);
        igual('wikidata: un año antes de nuestra era se conserva con su signo', '-0500', WikidataEntidad::persona($conMuerte('-0500-00-00T00:00:00Z'))?->aArreglo()['muerte'] ?? null);
    },

    'rango de las declaraciones: con dos fechas de muerte, vale la «preferred» aunque no sea la primera' => static function (): void {
        $conRango = static fn (string $rango1, string $rango2): array => [
            'id' => 'Q1', 'labels' => ['es' => ['value' => 'Fulana']],
            'claims' => [
                'P31' => [['mainsnak' => ['datavalue' => ['value' => ['id' => 'Q5']]]]],
                'P570' => [
                    ['rank' => $rango1, 'mainsnak' => ['datavalue' => ['value' => ['time' => '+1900-00-00T00:00:00Z', 'precision' => 9]]]],
                    ['rank' => $rango2, 'mainsnak' => ['datavalue' => ['value' => ['time' => '+1901-00-00T00:00:00Z', 'precision' => 9]]]],
                ],
            ],
        ];
        igual('wikidata: dos muertes normales, vale la primera', '1900', WikidataEntidad::persona($conRango('normal', 'normal'))?->aArreglo()['muerte'] ?? null);
        igual('wikidata: dos muertes, vale la «preferred» aunque sea la segunda', '1901', WikidataEntidad::persona($conRango('normal', 'preferred'))?->aArreglo()['muerte'] ?? null);
        igual('wikidata: una «deprecated» no cuenta aunque sea la primera', '1901', WikidataEntidad::persona($conRango('deprecated', 'normal'))?->aArreglo()['muerte'] ?? null);
    },

    'la etiqueta universal es «mul», no «la primera que haya»' => static function (): void {
        $conMul = [
            'id' => 'Q9001', 'type' => 'item',
            // como una entidad real de hoy: sin «es» ni «en», con «mul» y otras escrituras (la primera por orden alfabético es la árabe)
            'labels' => ['ar' => ['language' => 'ar', 'value' => 'ماريا فيكتيسيا'], 'ja' => ['language' => 'ja', 'value' => 'マリア'], 'mul' => ['language' => 'mul', 'value' => 'Maria Ficticia']],
            'descriptions' => ['ar' => ['language' => 'ar', 'value' => 'وصف'], 'en' => ['language' => 'en', 'value' => 'invented person']],
            'claims' => [
                'P31' => [['mainsnak' => ['datavalue' => ['value' => ['id' => 'Q5']]], 'rank' => 'normal']],
                'P570' => [['mainsnak' => ['datavalue' => ['value' => ['time' => '+1900-05-05T00:00:00Z', 'precision' => 11]]], 'rank' => 'normal']],
            ],
        ];
        $perfilMul = WikidataEntidad::persona($conMul);
        igual('wikidata: sin etiqueta es ni en, usa mul y no la primera (árabe)', ['Maria Ficticia', 'invented person'], [$perfilMul?->nombre, $perfilMul?->descripcion]);
        $conEs = $conMul;
        $conEs['labels']['es'] = ['language' => 'es', 'value' => 'María Ficticia'];
        igual('wikidata: si hay etiqueta en español, esa gana sobre mul', 'María Ficticia', WikidataEntidad::persona($conEs)?->nombre);
        $soloOtras = $conMul;
        unset($soloOtras['labels']['mul']);
        igual('wikidata: sin es, en ni mul, cae a la primera que haya', 'ماريا فيكتيسيا', WikidataEntidad::persona($soloOtras)?->nombre);
    },
];
