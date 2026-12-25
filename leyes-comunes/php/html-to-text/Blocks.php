<?php
declare(strict_types=1);

// Blocks of text and their inline content.

trait Blocks
{
    /** @return list<string> */
    private function blocks(DOMNode $node): array
    {
        $blocks = [];
        $inline = '';
        $flush = function () use (&$blocks, &$inline): void {
            $text = self::tidy($inline);
            if ($text !== '') {
                $blocks[] = $text;
            }
            $inline = '';
        };

        foreach ($this->parts($node) as [$name, $part]) {
            if (is_string($part)) {
                $inline .= $part;
            } elseif (($block = $this->ownBlock($part, $name)) !== null) {
                $flush();
                if ($block !== '') {
                    $blocks[] = $block;
                }
            } elseif (in_array($name, self::BLOCK_TAGS, true)) {
                $flush();
                array_push($blocks, ...$this->blocks($part));
            } else {
                $inline .= $this->inlineText($part);
            }
        }
        $flush();
        return $blocks;
    }

    /** The Markdown of an element that is a block of its own kind ('' when it has no text); null when it is not one. */
    private function ownBlock(DOMElement $child, string $name): ?string
    {
        $prefixed = static fn(string $prefix, string $text): string => $text === '' ? '' : $prefix . $text;
        return match (true) {
            isset(self::HEADINGS[$name]) => $prefixed(str_repeat('#', self::HEADINGS[$name]) . ' ', str_replace("\n", ' ', self::tidy($this->inlineText($child)))),
            $name === 'ul', $name === 'ol' => $this->listBlock($child, $name === 'ol'),
            $name === 'table' => $this->tableBlock($child),
            $name === 'pre' => trim($child->textContent ?? '') === '' ? '' : "```\n" . trim($child->textContent, "\r\n") . "\n```",
            $name === 'blockquote' => $prefixed('> ', str_replace("\n", "\n> ", implode("\n\n", $this->blocks($child)))),
            default => null,
        };
    }

    private function inlineText(DOMNode $node): string
    {
        $out = '';
        foreach ($this->parts($node) as [$name, $part]) {
            if (is_string($part)) {
                $out .= $part;
            } elseif (in_array($name, self::BLOCK_TAGS, true) || in_array($name, self::SEPARATING_TAGS, true)) {
                $out .= ' ' . $this->inlineText($part) . ' '; // keep "Block A" and "Block B" apart
            } else {
                $out .= $this->inlineText($part);
            }
        }
        return $out;
    }

    /**
     * The children of a node that matter, as [tag name, element], or ['', text] for text and line breaks.
     *
     * @return iterable<array{string, string|DOMElement}>
     */
    private function parts(DOMNode $node): iterable
    {
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                yield ['', self::collapse($child->nodeValue ?? '')];
            } elseif ($child instanceof DOMElement) {
                $name = strtolower($child->tagName);
                if (!$this->skipped($child, $name)) {
                    yield $name === 'br' ? ['', "\n"] : [$name, $child];
                }
            }
        }
    }
}
