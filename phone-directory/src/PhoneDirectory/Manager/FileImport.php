<?php

namespace PhoneDirectory\Manager;

use PhoneDirectory\Parser\MultiLanguagePhoneDirectoryParser;

/**
 * Importar un archivo de directorio: se lee y se guarda por lotes, así la memoria no crece con el tamaño.
 *
 * @phpstan-import-type ParseError from MultiLanguagePhoneDirectoryParser
 */
trait FileImport
{
    /**
     * @return array{
     *     file: string,
     *     language: string,
     *     totalParsed: int,
     *     naturalPeople: int,
     *     juridicalEntities: int,
     *     naturalInserted: int,
     *     juridicalInserted: int,
     *     totalInserted: int,
     *     errors: list<ParseError>,
     *     errorCount: int
     * }
     */
    public function processFile(string $filePath, ?string $language = null, bool $clearExisting = false, int $batchSize = self::DEFAULT_BATCH_SIZE): array
    {
        $natural = $this->natural();
        $juridical = $this->juridical();

        // Antes de vaciar: aquí se comprueban el archivo, el idioma y el tamaño del lote, y una importación que no puede
        // empezar no debe borrar lo que había.
        $batches = $this->parser->parseFileInBatches($filePath, $batchSize, $language);

        if ($clearExisting) {
            $natural->clear();
            $juridical->clear();
        }

        // Cada lote es su propia transacción: si la importación se corta a la mitad (un error de la base), los lotes
        // anteriores quedan guardados, así que una importación fallida de un archivo grande se repite con $clearExisting.
        $parsed = ['natural' => 0, 'juridical' => 0];
        $inserted = ['natural' => 0, 'juridical' => 0];

        foreach ($batches as $batch) {
            $naturalPeople = [];
            $juridicalEntities = [];
            foreach ($batch as $item) {
                if ($item['type'] === 'natural') {
                    $naturalPeople[] = $item['entity'];
                } else {
                    $juridicalEntities[] = $item['entity'];
                }
            }

            $parsed['natural'] += count($naturalPeople);
            $parsed['juridical'] += count($juridicalEntities);
            $inserted['natural'] += $naturalPeople === [] ? 0 : $natural->insertBatch($naturalPeople);
            $inserted['juridical'] += $juridicalEntities === [] ? 0 : $juridical->insertBatch($juridicalEntities);
        }

        $errors = $this->parser->getErrors();

        return [
            'file' => $filePath,
            'language' => $this->parser->getDetectedLanguage(),
            'totalParsed' => $parsed['natural'] + $parsed['juridical'],
            'naturalPeople' => $parsed['natural'],
            'juridicalEntities' => $parsed['juridical'],
            'naturalInserted' => $inserted['natural'],
            'juridicalInserted' => $inserted['juridical'],
            'totalInserted' => $inserted['natural'] + $inserted['juridical'],
            'errors' => $errors,
            'errorCount' => count($errors),
        ];
    }
}
