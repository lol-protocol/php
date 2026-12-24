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

        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $inline .= self::collapse($child->nodeValue ?? '');
                continue;
            }
            if (!$child instanceof DOMElement) {
                continue;
            }
            $name = strtolower($child->tagName);
            if ($this->skipped($child, $name)) {
                continue;
            }
            if ($name === 'br') {
                $inline .= "\n";
            } elseif (($block = $this->ownBlock($child, $name)) !== null) {
                $flush();
                if ($block !== '') {
                    $blocks[] = $block;
                }
            } elseif (in_array($name, self::BLOCK_TAGS, true)) {
                $flush();
                array_push($blocks, ...$this->blocks($child));
            } else {
                $inline .= $this->inlineText($child);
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
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                $out .= self::collapse($child->nodeValue ?? '');
            } elseif ($child instanceof DOMElement) {
                $name = strtolower($child->tagName);
                if ($this->skipped($child, $name)) {
                    continue;
                }
                if ($name === 'br') {
                    $out .= "\n";
                } elseif (in_array($name, self::BLOCK_TAGS, true) || in_array($name, self::SEPARATING_TAGS, true)) {
                    $out .= ' ' . $this->inlineText($child) . ' '; // keep "Block A" and "Block B" apart
                } else {
                    $out .= $this->inlineText($child);
                }
            }
        }
        return $out;
    }
}
