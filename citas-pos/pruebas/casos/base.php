<?php

declare(strict_types=1);

/** Los datos del repositorio y las utilidades de src/base/: JSON, fechas, opciones de la línea de comandos. */

$pruebas['Los datos del repositorio pasan todos los comprobadores'] = function (): void {
    // Con el reloj de verdad: los datos reales llevan fechas de consulta y de revisión posteriores a HOY_EN_PRUEBAS.
    $hoy = date('Y-m-d');
    pasa(correr(RAIZ . '/bin/comprobar-paleta.php', [], $hoy), 'Paleta correcta');
    pasa(correr(RAIZ . '/bin/prototipo.php', ['--comprobar'], $hoy), 'al día');
    pasa(correr(RAIZ . '/bin/render.php', ['--comprobar'], $hoy), 'al día');
    pasa(correr(RAIZ . '/bin/comprobar-citas.php', [], $hoy), 'Citas correctas');
    pasa(correr(RAIZ . '/bin/comprobar-revisiones.php', [], $hoy), 'Registro correcto');
};

$pruebas['datos/estaticos/idiomas.json tiene 30 idiomas, con códigos de 3 y de 2 letras únicos'] = function (): void {
    $idiomas = leerJson(RAIZ . '/datos/estaticos/idiomas.json')['idiomas'];
    igual(30, count($idiomas));
    foreach (['codigo' => '/^[a-z]{3}$/', 'codigo2' => '/^[a-z]{2}$/'] as $campo => $patron) {
        $valores = array_column($idiomas, $campo);
        igual(30, count(array_unique($valores)));
        foreach ($valores as $v) {
            verdadero(preg_match($patron, $v) === 1, "$campo mal formado: $v");
        }
    }
};

$pruebas['esListaDeTextos: solo una lista no vacía de textos no vacíos'] = function (): void {
    verdadero(esListaDeTextos(['a', 'b c']), 'una lista de textos debería pasar');
    foreach ([null, 'a', [], [''], ['a', '  '], ['a', 1], ['a', null]] as $valor) {
        verdadero(!esListaDeTextos($valor), 'no debería pasar: ' . json_encode($valor));
    }
};

$pruebas['leerJson lanza RuntimeException con la ruta si el archivo no existe o no es JSON'] = function (): void {
    $dir = temporal();
    file_put_contents($dir . '/rota.json', '{rota');
    foreach (['rota.json' => 'no es JSON válido', 'no-existe.json' => 'No se pudo leer'] as $archivo => $trozo) {
        try {
            leerJson($dir . '/' . $archivo);
            verdadero(false, "$archivo debería lanzar");
        } catch (RuntimeException $error) {
            verdadero(str_contains($error->getMessage(), $archivo) && str_contains($error->getMessage(), $trozo), $error->getMessage());
        }
    }
    rechaza(correr(RAIZ . '/bin/comprobar-citas.php', [$dir . '/rota.json']), 'ERROR  ');
    borrar($dir);
};

$pruebas['fechaDesdeTexto acepta solo fechas del calendario; valorDeOpcion lee --nombre=valor'] = function (): void {
    igual('2024-02-29', fechaDesdeTexto('2024-02-29')?->format('Y-m-d'));
    igual(null, fechaDesdeTexto('2023-02-29'));
    igual(null, fechaDesdeTexto('2024-2-9'));
    verdadero(!esFechaValida(20240229), 'un número no es una fecha');
    igual('../x', valorDeOpcion('--segundo=../x', 'segundo'));
    igual('', valorDeOpcion('--segundo=', 'segundo'));
    igual(null, valorDeOpcion('--segundo-otro=1', 'segundo'));
    igual(null, valorDeOpcion('segundo=1', 'segundo'));
};
