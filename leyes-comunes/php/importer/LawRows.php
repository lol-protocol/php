<?php
declare(strict_types=1);

// Las filas del CSV maestro como países y leyes en la base.

trait LawRows
{
    /** @return array{int, array, array} cuántas leyes entraron, los países y el id de cada ley (código => [nombre => id]) */
    private function importLaws(PDO $pdo, $file, array $header): array
    {
        $c = $this->config;
        $insertParent = $pdo->prepare("INSERT IGNORE INTO {$c['parent']} (code, name, tld, region) VALUES (?, ?, ?, ?)");
        $findParent = $pdo->prepare("SELECT {$c['parentKey']} FROM {$c['parent']} WHERE code = ?");
        $columns = $c['columns'];
        $insertLaw = $pdo->prepare(
            "INSERT INTO {$c['law']} ({$c['parentKey']}, " . implode(', ', $columns) . ') VALUES (?'
            . str_repeat(', ?', count($columns)) . ')'
        );

        $line = 1;
        $imported = 0;
        $parents = [];
        $lawIds = []; // código => [nombre de la ley => id], para los archivos laterales
        while (($row = fgetcsv($file, null, ',', '"', '')) !== false) {
            $line++;
            if ($row === [null]) {
                continue; // línea en blanco (las herramientas de Node también las saltan)
            }
            if (count($row) !== count($header)) {
                $this->error("Line $line: expected " . count($header) . ' columns, got ' . count($row));
            }
            $record = array_combine($header, $row);

            $code = trim($record['country_code']);
            if (!isset($parents[$code])) {
                $insertParent->execute([$code, $record['country_name'], strtolower($code), trim($record['region'])]);
                $findParent->execute([$code]);
                $parents[$code] = $findParent->fetch()[$c['parentKey']];
            }

            $insertLaw->execute(array_merge([$parents[$code]], $this->lawValues($record, $line)));
            $lawIds[$code][$record['law_name']] = (int) $pdo->lastInsertId();
            $imported++;
        }
        return [$imported, $parents, $lawIds];
    }

    /** Los valores de una fila, en el orden de las columnas; las fechas se comprueban. */
    private function lawValues(array $record, int $line): array
    {
        $c = $this->config;
        $values = [];
        foreach ($c['columns'] as $column) {
            $value = $record[$column] ?? ($c['defaults'][$column] ?? '');
            if (in_array($column, $c['dates'], true)) {
                try {
                    $value = self::parseDate($value);
                } catch (InvalidArgumentException $e) {
                    $this->error("Line $line, column $column: " . $e->getMessage());
                }
            }
            $values[] = $value;
        }
        return $values;
    }
}
