<?php

declare(strict_types=1);

namespace App\Support\Operacion\Assets;

use App\Support\Nucleo\Carpetas;

/**
 * The hash and version of an asset and the critical CSS of a view.
 *
 * Part of App\Support\Operacion\AssetOptimizer (its constants and state): it only holds the methods.
 */
trait Versionado
{
    public function getAssetHash(string $filePath): string|null
    {
        if (!file_exists($filePath)) {
            return null;
        }

        return hash_file('sha256', $filePath) ?: null;
    }

    public function getVersionedAssetPath(string $assetPath): string
    {
        $publicPath = Carpetas::publica() . $assetPath;

        if (!file_exists($publicPath)) {
            return $assetPath;
        }

        $hash = $this->getAssetHash($publicPath);
        if ($hash === null) {
            return $assetPath;
        }

        $shortHash = substr($hash, 0, 8);
        $pathInfo = pathinfo($assetPath);

        // Un recurso sin extensión (`/favicon`) no trae la clave `extension`: sin esto salía «favicon.hash.».
        $extension = isset($pathInfo['extension']) ? '.' . $pathInfo['extension'] : '';

        // `dirname` de un archivo en la raíz es «/»: sin el rtrim la ruta salía con «//» al principio.
        return rtrim($pathInfo['dirname'] ?? '', '/') . '/' . $pathInfo['filename'] . '.' . $shortHash . $extension;
    }

    public function getCriticalCss(string $viewName): string
    {
        $criticalCssPath = Carpetas::publica() . '/css/critical-' . $viewName . '.css';

        if (!file_exists($criticalCssPath)) {
            return '';
        }

        $css = file_get_contents($criticalCssPath);
        return $css !== false ? $this->minifyCss($css) : '';
    }
}
