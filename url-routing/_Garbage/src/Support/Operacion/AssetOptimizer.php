<?php

declare(strict_types=1);

namespace App\Support\Operacion;

use App\Support\Operacion\Assets\Etiquetas;
use App\Support\Operacion\Assets\Minificacion;
use App\Support\Operacion\Assets\Versionado;

/**
 * @deprecated Sin uso desde que se comprobó (2026-10-25): ningún código del repositorio llama a esta
 *             clase, ni sus variables ASSET_MINIFY y ASSET_LAZY_LOAD tienen efecto en otra parte. Se
 *             conserva como referencia, no se borra.
 */
class AssetOptimizer
{
    use Minificacion;
    use Etiquetas;
    use Versionado;

    private static ?AssetOptimizer $instance = null;
    private bool $minifyEnabled;
    private bool $lazyLoadEnabled;
    /** @var array<string, string> */
    private array $assetCache = [];

    private function __construct()
    {
        $this->minifyEnabled = getenv('ASSET_MINIFY') === 'true';
        $this->lazyLoadEnabled = getenv('ASSET_LAZY_LOAD') === 'true';
    }

    public static function getInstance(): AssetOptimizer
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function setCaching(bool $enabled): void
    {
        if ($enabled) {
            $this->assetCache = [];
        }
    }

    public function setMinify(bool $enabled): void
    {
        $this->minifyEnabled = $enabled;
    }

    public function setLazyLoad(bool $enabled): void
    {
        $this->lazyLoadEnabled = $enabled;
    }
}
