<?php

namespace PhoneDirectory;

use PhoneDirectory\Database\JuridicalEntityPDODatabase as Moved;

/**
 * @deprecated Desde 2026-12: la clase pasó a `PhoneDirectory\Database\JuridicalEntityPDODatabase` junto a las demás bases.
 *             Este nombre sigue funcionando como alias para no romper a quien lo use; usa el nuevo.
 *
 * (Con `composer dump-autoload --classmap-authoritative` el alias no se carga: este archivo no declara una clase.)
 */
class_alias(Moved::class, 'PhoneDirectory\\JuridicalEntityPDODatabase');
