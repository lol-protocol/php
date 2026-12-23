<?php

declare(strict_types=1);

namespace App\Support\Operacion\Assets;

/**
 * The HTML tags for images, scripts and links.
 *
 * Part of App\Support\Operacion\AssetOptimizer (its constants and state): it only holds the methods.
 */
trait Etiquetas
{
    /**
     * @param array<string, string> $attributes
     */
    public function generateImageLazyLoad(string $src, string $alt = '', array $attributes = []): string
    {
        if (!$this->lazyLoadEnabled) {
            return $this->generateImage($src, $alt, $attributes);
        }

        $attrs = 'loading="lazy"';
        foreach ($attributes as $key => $value) {
            $attrs .= ' ' . htmlspecialchars($key) . '="' . htmlspecialchars($value) . '"';
        }

        return sprintf(
            '<img src="%s" alt="%s" %s>',
            htmlspecialchars($src),
            htmlspecialchars($alt),
            $attrs
        );
    }

    /**
     * @param array<string, string> $attributes
     */
    public function generateImage(string $src, string $alt = '', array $attributes = []): string
    {
        $attrs = '';
        foreach ($attributes as $key => $value) {
            $attrs .= ' ' . htmlspecialchars($key) . '="' . htmlspecialchars($value) . '"';
        }

        return sprintf(
            '<img src="%s" alt="%s"%s>',
            htmlspecialchars($src),
            htmlspecialchars($alt),
            $attrs
        );
    }

    /**
     * @param array<string, string> $attributes
     */
    public function generateScriptTag(string $src, array $attributes = []): string
    {
        $attrs = '';
        foreach ($attributes as $key => $value) {
            $attrs .= ' ' . htmlspecialchars($key) . '="' . htmlspecialchars($value) . '"';
        }

        return sprintf(
            '<script src="%s"%s></script>',
            htmlspecialchars($src),
            $attrs
        );
    }

    /**
     * @param array<string, string> $attributes
     */
    public function generateLinkTag(string $href, string $rel = 'stylesheet', array $attributes = []): string
    {
        $attrs = '';
        foreach ($attributes as $key => $value) {
            $attrs .= ' ' . htmlspecialchars($key) . '="' . htmlspecialchars($value) . '"';
        }

        return sprintf(
            '<link rel="%s" href="%s"%s>',
            htmlspecialchars($rel),
            htmlspecialchars($href),
            $attrs
        );
    }
}
