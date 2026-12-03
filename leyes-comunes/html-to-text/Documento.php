<?php
declare(strict_types=1);

// The page as a document: title, main content, what is skipped.

trait Documento
{
    private function title(DOMDocument $dom): string
    {
        $node = $dom->getElementsByTagName('title')->item(0) ?? $dom->getElementsByTagName('h1')->item(0);
        return $node === null ? '' : self::tidy($node->textContent ?? '');
    }

    private function mainContent(DOMDocument $dom): ?DOMNode
    {
        $xpath = new DOMXPath($dom);
        $queries = [
            '//main',
            '//*[@role="main"]',
            '//*[@id="content" or @id="main-content" or @id="main" or @id="primary" or @id="page-content"]',
        ];
        foreach ($queries as $query) {
            $nodes = $xpath->query($query);
            if ($nodes !== false && $nodes->length > 0) {
                return $nodes->item(0);
            }
        }
        // A single <article> is the content; several are a listing, so use the whole page.
        $articles = $xpath->query('//article');
        return $articles !== false && $articles->length === 1 ? $articles->item(0) : null;
    }

    private function render(DOMNode $root): string
    {
        $blocks = [];
        foreach ($this->blocks($root) as $block) {
            if (!preg_match('/[\p{L}\p{N}]/u', $block)) {
                continue;
            }
            if ($blocks !== [] && end($blocks) === $block) {
                continue;
            }
            $blocks[] = $block;
        }
        return implode("\n\n", $blocks);
    }

    private function skipped(DOMElement $element, string $name): bool
    {
        if (in_array($name, self::SKIP_TAGS, true)) {
            return true;
        }
        if ($name === 'form' && !$this->wrapsContent($element)) {
            return true; // search, login and cookie forms
        }
        if ($element->hasAttribute('hidden') || strtolower($element->getAttribute('aria-hidden')) === 'true'
            || strtolower($element->getAttribute('aria-modal')) === 'true') {
            return true;
        }
        if (in_array(strtolower($element->getAttribute('role')), self::SKIP_ROLES, true)) {
            return true;
        }
        $style = strtolower($element->getAttribute('style'));
        return $style !== '' && (bool) preg_match('/(display\s*:\s*none|visibility\s*:\s*hidden)/', $style);
    }

    private function wrapsContent(DOMElement $form): bool
    {
        return $form->getElementsByTagName('main')->length > 0
            || $form->getElementsByTagName('article')->length > 0
            || mb_strlen(trim($form->textContent)) >= self::FORM_CONTENT_CHARS;
    }
}
