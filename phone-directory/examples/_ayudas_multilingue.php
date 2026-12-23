<?php

// Ayudas del ejemplo multilingüe (el prefijo _ marca lo que no es parte del ejemplo en sí).

/** Imprime un título subrayado con "=" de $ancho caracteres. */
function _titulo(string $texto, int $ancho): void
{
    echo $texto . "\n" . str_repeat('=', $ancho) . "\n";
}

/**
 * Imprime el resultado de processFile().
 *
 * @param array{language: string, totalParsed: int, naturalPeople: int, juridicalEntities: int, totalInserted: int} $result
 */
function _resultado(array $result): void
{
    echo "   Detected Language: {$result['language']}\n";
    echo "   Total Parsed: {$result['totalParsed']}\n";
    echo "   Natural People: {$result['naturalPeople']}\n";
    echo "   Juridical Entities: {$result['juridicalEntities']}\n";
    echo "   Successfully Inserted: {$result['totalInserted']}\n\n";
}

/**
 * Imprime los totales de getStatistics().
 *
 * @param array{total: int, natural_people: int, juridical_entities: int} $stats
 */
function _totales(array $stats): void
{
    echo "   Total Records: {$stats['total']}\n";
    echo "   Natural People: {$stats['natural_people']}\n";
    echo "   Juridical Entities: {$stats['juridical_entities']}\n";
}

/**
 * Imprime las personas naturales con su dirección y teléfono.
 *
 * @param iterable<\PhoneDirectory\Entity\PhoneDirectoryEntry> $personas
 */
function _personas(iterable $personas): void
{
    foreach ($personas as $person) {
        echo "   - {$person->getFullName()}\n";
        echo "     Address: {$person->getStreet()}\n";
        if ($person->getPhoneNumber()) {
            echo "     Phone: {$person->getPhoneNumber()}\n";
        }
        echo "\n";
    }
}

/**
 * Imprime las entidades jurídicas con su dirección, giro y teléfono.
 *
 * @param iterable<\PhoneDirectory\Entity\JuridicalEntity> $entidades
 */
function _entidades(iterable $entidades): void
{
    foreach ($entidades as $entity) {
        echo "   - {$entity->getBusinessName()}\n";
        echo "     Address: {$entity->getStreet()}\n";
        if ($entity->getBusinessType()) {
            echo "     Type: {$entity->getBusinessType()}\n";
        }
        if ($entity->getPhoneNumber()) {
            echo "     Phone: {$entity->getPhoneNumber()}\n";
        }
        echo "\n";
    }
}

/** Directorio de ejemplo en español. */
function _ejemplo_es(): string
{
    return <<<'TXT'
GARCÍA, Juan José
Calle Principal 123
555-1234567

MARTÍNEZ COMERCIAL S.L.
Avenida Central 456
555-2345678
TXT;
}

/** Directorio de ejemplo en inglés. */
function _ejemplo_en(): string
{
    return <<<'TXT'
SMITH, John Robert
123 Main Street
555-001-2345

ABC CORPORATION INC.
456 Oak Avenue
555-002-3456
TXT;
}
