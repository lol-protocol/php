<?php

declare(strict_types=1);

namespace App\Support\Operacion\Assets;

/**
 * Minifying CSS and JavaScript.
 *
 * Part of App\Support\Operacion\AssetOptimizer (its constants and state): it only holds the methods.
 */
trait Minificacion
{
    /**
     * Regex-based best-effort minifier for simple stylesheets. It does not
     * parse CSS, so constructs like `content: "/* not a comment *\/"` or
     * strings containing braces/semicolons can be mangled. For production
     * assets, prefer a real build step (esbuild, cssnano) and reserve this
     * for small inline snippets (e.g. critical CSS) where a build step
     * isn't practical.
     */
    public function minifyCss(string $css): string
    {
        if (!$this->minifyEnabled) {
            return $css;
        }

        $css = preg_replace('!/\*[^*]*\*+(?:[^/*][^*]*\*+)*/!', '', $css) ?? $css;
        $css = preg_replace('/\s+/', ' ', $css) ?? $css;
        $css = preg_replace('/\s*([{}:;,])\s*/', '$1', $css) ?? $css;
        $css = trim($css);

        return $css;
    }

    /**
     * Regex-based best-effort minifier. It does not parse JS, so template
     * literals, regex literals, and strings containing `//` or `/*` can be
     * mangled. For production assets, prefer a real build step (esbuild,
     * terser) and reserve this for small inline snippets.
     */
    public function minifyJs(string $js): string
    {
        if (!$this->minifyEnabled) {
            return $js;
        }

        $js = preg_replace('!/\*[^*]*\*+(?:[^/*][^*]*\*+)*/!', '', $js) ?? $js;
        $js = preg_replace('!//.*?[\r\n]!', "\n", $js) ?? $js;
        $js = preg_replace('/\n\s*\n/', "\n", $js) ?? $js;
        $js = preg_replace('/\s+/', ' ', $js) ?? $js;
        $js = preg_replace('/\s*([{}();:,=\[\]])\s*/', '$1', $js) ?? $js;
        $js = trim($js);

        return $js;
    }
}
