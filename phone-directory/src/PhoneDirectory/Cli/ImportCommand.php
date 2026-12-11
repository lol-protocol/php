<?php

namespace PhoneDirectory\Cli;

use PhoneDirectory\Manager\PhoneDirectoryManagerV2;
use PhoneDirectory\Parser\MultiLanguagePhoneDirectoryParser;
use PhoneDirectory\PhoneDirectoryCatalog;

/** phonedir import <archivo>: lee una guía de texto y la guarda. */
final class ImportCommand
{
    public static function run(Options $options): int
    {
        $file = $options->args[0] ?? throw new CliError('uso: phonedir import <archivo> [opciones]');
        if (!is_file($file)) {
            throw new CliError("no se encontró el archivo: {$file}");
        }

        $batchSize = $options->integer('lote', PhoneDirectoryManagerV2::DEFAULT_BATCH_SIZE);
        if ($batchSize < 1) {
            throw new CliError('--lote tiene que ser un número entero de 1 o más');
        }

        $manager = Databases::manager($options, self::parser($options));
        $result = $manager->processFile($file, $options->get('language'), $options->has('clear'), $batchSize);

        echo "Idioma detectado: {$result['language']}\n";
        echo "Líneas parseadas: {$result['totalParsed']}\n";
        echo "Personas insertadas: {$result['naturalInserted']}\n";
        echo "Empresas insertadas: {$result['juridicalInserted']}\n";
        echo "Errores: {$result['errorCount']}\n";

        foreach (array_slice($result['errors'], 0, 10) as $error) {
            echo "  línea {$error['line']}: {$error['reason']}\n";
        }
        if ($result['errorCount'] > 10) {
            echo '  ... y ' . ($result['errorCount'] - 10) . " más\n";
        }

        return 0;
    }

    /** El parser con el país y el directorio de origen: del catálogo, o de --country y --source. */
    private static function parser(Options $options): MultiLanguagePhoneDirectoryParser
    {
        $catalogId = $options->get('catalog');
        if ($catalogId === null) {
            return new MultiLanguagePhoneDirectoryParser($options->get('country', 'US') ?? 'US', $options->get('source'));
        }

        $directory = (new PhoneDirectoryCatalog())->get($catalogId)
            ?? throw new CliError("directorio desconocido en el catálogo: {$catalogId}");

        return new MultiLanguagePhoneDirectoryParser($directory['country'], $catalogId);
    }
}
