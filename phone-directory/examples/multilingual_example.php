<?php

require_once __DIR__ . '/../vendor/autoload.php';

use PhoneDirectory\Manager\PhoneDirectoryManagerV2;
use PhoneDirectory\Database\PhoneDirectoryPDODatabase;
use PhoneDirectory\Privacy;
use PhoneDirectory\Database\JuridicalEntityPDODatabase;
use PhoneDirectory\Entity\PhoneDirectoryEntry;
use PhoneDirectory\Entity\JuridicalEntity;

require_once __DIR__ . '/_ayudas_multilingue.php';

// Crear instancias de base de datos
$dbPath = sys_get_temp_dir() . '/genealogy_multilingual.db';
$dsn = 'sqlite:' . $dbPath;

// Privacy::forOwner(): este ejemplo lee su propia base local y lo ve todo (ver Privacy).
$naturalDb = new PhoneDirectoryPDODatabase($dsn, privacy: Privacy::forOwner());
$juridicalDb = new JuridicalEntityPDODatabase($dsn);

// Crear manager V2 que maneja ambos tipos de entidades
$manager = new PhoneDirectoryManagerV2(
    naturalDatabase: $naturalDb,
    juridicalDatabase: $juridicalDb
);

echo "========================================\n";
echo "PHONE DIRECTORY PARSER - MULTILINGUAL\n";
echo "========================================\n\n";

// Crear archivos de ejemplo en diferentes idiomas
// Guardar ejemplos en archivos temporales
$spanishFile = tempnam(sys_get_temp_dir(), 'es_');
$englishFile = tempnam(sys_get_temp_dir(), 'en_');

file_put_contents($spanishFile, _ejemplo_es());
file_put_contents($englishFile, _ejemplo_en());

_titulo("1. Processing Spanish Directory", 32);
$result = $manager->processFile($spanishFile, language: 'es', clearExisting: true);

_resultado($result);

_titulo("2. Processing English Directory", 32);
$result = $manager->processFile($englishFile, language: 'en', clearExisting: false);

_resultado($result);

_titulo("3. Database Statistics", 22);
$stats = $manager->getStatistics();
_totales($stats);
echo "   Ratio: {$stats['ratio_natural_to_juridical']}\n\n";

_titulo("4. Natural People", 17);
$allNatural = $manager->getAllNaturalPeople();
_personas($allNatural);

_titulo("5. Juridical Entities", 20);
$allEntities = $manager->getAllJuridicalEntities();
_entidades($allEntities);

_titulo("6. Search Examples", 18);

echo "   Search for 'GARCÍA' (natural people):\n";
$results = $manager->searchNaturalPeople(['name' => 'GARCÍA']);
foreach ($results as $person) {
    echo "      - {$person->getFullName()}, {$person->getStreet()}\n";
}

echo "\n   Search for 'Street' (in any table):\n";
$results = $manager->findByStreet('Street');
foreach ($results['natural'] as $person) {
    echo "      - Natural: {$person->getFullName()}, {$person->getStreet()}\n";
}
foreach ($results['juridical'] as $entity) {
    echo "      - Juridical: {$entity->getBusinessName()}, {$entity->getStreet()}\n";
}

echo "\n   Search for phone '555-1234567':\n";
$results = $manager->findByPhone('555-1234567');
if ($results['natural']) {
    echo "      - Found: {$results['natural']->getFullName()}\n";
}
if ($results['juridical']) {
    echo "      - Found: {$results['juridical']->getBusinessName()}\n";
}

// Agregar entrada manual
echo "\n7. Adding Manual Entries\n";
echo "========================\n";

$newPerson = new PhoneDirectoryEntry(
    fullName: 'RODRIGUEZ, Carlos Miguel',
    countryCode: 'US',
    street: '789 Family Lane',
    phoneNumber: '555-3456789'
);
$personId = $manager->addNaturalPerson($newPerson);
echo "   Added natural person with ID: {$personId}\n";

$newEntity = new JuridicalEntity(
    businessName: 'FAMILY RESTAURANT LLC',
    street: '321 Dining Avenue',
    businessType: 'Restaurant',
    phoneNumber: '555-4567890'
);
$entityId = $manager->addJuridicalEntity($newEntity);
echo "   Added juridical entity with ID: {$entityId}\n\n";

_titulo("8. Final Statistics", 19);
$finalStats = $manager->getStatistics();
_totales($finalStats);
echo "\n";

// Cleanup
unlink($spanishFile);
unlink($englishFile);
$manager->disconnect();

echo "Database saved to: {$dbPath}\n";
echo "Process completed successfully!\n";
