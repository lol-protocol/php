<?php

declare(strict_types=1);

/** lang y escritura: lo que acaba en un atributo HTML. */

$pruebas['langValido y escrituraValida'] = function (): void {
    foreach (['es', 'eng', 'zh-Hans', 'sr-Latn'] as $bien) {
        verdadero(esLangValido($bien), "lang $bien debía valer");
    }
    foreach (['', 'E', 'español', 'es"', 'es" onfocus="x', 'zh-hans', 'zh-Han', 'es-', ' es', "es\n"] as $mal) {
        verdadero(!esLangValido($mal), 'lang «' . $mal . '» no debía valer');
    }
    foreach (['Hans', 'Latn', 'Arab'] as $bien) {
        verdadero(esEscrituraValida($bien), "escritura $bien debía valer");
    }
    foreach (['hans', 'HANS', 'Han', 'Hanss', '<script>', 'Han"', '', null, 5] as $mal) {
        verdadero(!esEscrituraValida($mal), 'escritura ' . var_export($mal, true) . ' no debía valer');
    }
};
$pruebas['langDelGrupoDeEjemplos devuelve el lang del grupo y rechaza uno que no vale'] = function (): void {
    igual('zh-Hans', langDelGrupoDeEjemplos(['html' => 'zh-Hans']));
    try {
        langDelGrupoDeEjemplos(['html' => 'es" onfocus="x']);
        verdadero(false, 'un lang con comillas debía lanzar');
    } catch (RuntimeException $e) {
        verdadero(str_contains($e->getMessage(), 'es" onfocus="x') && str_contains($e->getMessage(), 'ejemplos.json'), 'el mensaje nombra el archivo y el valor');
    }
};
$pruebas['comprobar-citas rechaza una escritura que no es un código ISO 15924, y acepta Hans'] = function (): void {
    foreach (['<script>x</script>', 'hans', 'Han', 'x" onfocus="y'] as $mala) {
        rechaza(correrComprobarCitas([cita('spa-e1', ['escritura' => $mala])]), 'escritura debe ser un código ISO 15924');
    }
    pasa(correrComprobarCitas([cita('spa-e1', ['escritura' => 'Latn'])]), 'Citas correctas');
    pasa(correrComprobarCitas([cita('spa-e1', ['escritura' => null])]), 'Citas correctas');
};
$pruebas['render y prototipo rechazan un lang que cerraría el atributo (en las frases de prueba)'] = function (): void {
    $dir = proyecto();
    $e = leerJson($dir . '/datos/estaticos/ejemplos.json');
    $e['ejemplos'][0]['html'] = 'es" onfocus="alert(1)" x="';
    escribirJson($dir . '/datos/estaticos/ejemplos.json', $e);
    rechaza(correr($dir . '/bin/render.php'), 'no es un valor válido para lang');
    rechaza(correr($dir . '/bin/prototipo.php'), 'no es un valor válido para lang');
};
$pruebas['render rechaza una cita aprobada con una escritura que inyectaría atributos, aunque el validador no la haya visto'] = function (): void {
    $dir = proyecto();
    $c = leerJson($dir . '/datos/dinamicos/citas.json');
    $c['citas'][] = verificadaEnChino(['escritura' => 'x" onfocus="y']);
    escribirJson($dir . '/datos/dinamicos/citas.json', $c);
    file_put_contents($dir . '/datos/dinamicos/revisiones.csv', "zho,cita,zho-v1,correcto,Ana,2026-10-26,\nzho,etiquetas,zho-v1,correcto,Ana,2026-10-26,\n", FILE_APPEND);
    rechaza(correr($dir . '/bin/render.php'), 'no es un valor válido para lang');
};
