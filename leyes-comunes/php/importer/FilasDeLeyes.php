<?php
// Las filas del CSV maestro como países y leyes en la base.

trait FilasDeLeyes
{
    /** @return array{int, array, array} cuántas leyes entraron, los países y el id de cada ley (código => [nombre => id]) */
    private function importarLeyes(PDO $pdo, $archivo, array $cabecera): array
    {
        $c = $this->config;
        $insertarPadre = $pdo->prepare("INSERT IGNORE INTO {$c['padre']} (code, name, tld, region) VALUES (?, ?, ?, ?)");
        $buscarPadre = $pdo->prepare("SELECT {$c['clavePadre']} FROM {$c['padre']} WHERE code = ?");
        $columnas = $c['columnas'];
        $insertarLey = $pdo->prepare(
            "INSERT INTO {$c['ley']} ({$c['clavePadre']}, " . implode(', ', $columnas) . ') VALUES (?'
            . str_repeat(', ?', count($columnas)) . ')'
        );

        $linea = 1;
        $importadas = 0;
        $padres = [];
        $leyesId = []; // código => [nombre de la ley => id], para los archivos laterales
        while (($fila = fgetcsv($archivo)) !== false) {
            $linea++;
            if ($fila === [null]) {
                continue; // línea en blanco (las herramientas de Node también las saltan)
            }
            if (count($fila) !== count($cabecera)) {
                $this->error("Line $linea: expected " . count($cabecera) . ' columns, got ' . count($fila));
            }
            $dato = array_combine($cabecera, $fila);

            $codigo = trim($dato['country_code']);
            if (!isset($padres[$codigo])) {
                $insertarPadre->execute([$codigo, $dato['country_name'], strtolower($codigo), trim($dato['region'])]);
                $buscarPadre->execute([$codigo]);
                $padres[$codigo] = $buscarPadre->fetch()[$c['clavePadre']];
            }

            $insertarLey->execute(array_merge([$padres[$codigo]], $this->valoresDeLey($dato, $linea)));
            $leyesId[$codigo][$dato['law_name']] = (int) $pdo->lastInsertId();
            $importadas++;
        }
        return [$importadas, $padres, $leyesId];
    }

    /** Los valores de una fila, en el orden de las columnas; las fechas se comprueban. */
    private function valoresDeLey(array $dato, int $linea): array
    {
        $c = $this->config;
        $valores = [];
        foreach ($c['columnas'] as $columna) {
            $valor = $dato[$columna] ?? ($c['porDefecto'][$columna] ?? '');
            if (in_array($columna, $c['fechas'], true)) {
                try {
                    $valor = self::parseFecha($valor);
                } catch (InvalidArgumentException $e) {
                    $this->error("Line $linea, column $columna: " . $e->getMessage());
                }
            }
            $valores[] = $valor;
        }
        return $valores;
    }
}
