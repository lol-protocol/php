<?php
declare(strict_types=1);

// Blocks of text and their inline content.

trait Bloques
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
            } elseif (isset(self::HEADINGS[$name])) {
                $flush();
                $text = self::tidy($this->inlineText($child));
                if ($text !== '') {
                    $blocks[] = str_repeat('#', self::HEADINGS[$name]) . ' ' . str_replace("\n", ' ', $text);
                }
            } elseif ($name === 'ul' || $name === 'ol') {
                $flush();
                $list = $this->listBlock($child, $name === 'ol');
                if ($list !== '') {
                    $blocks[] = $list;
                }
            } elseif ($name === 'table') {
                $flush();
                $table = $this->tableBlock($child);
                if ($table !== '') {
                    $blocks[] = $table;
                }
            } elseif ($name === 'pre') {
                $flush();
                $code = trim($child->textContent ?? '', "\r\n");
                if (trim($code) !== '') {
                    $blocks[] = "```\n" . $code . "\n```";
                }
            } elseif ($name === 'blockquote') {
                $flush();
                $inner = implode("\n\n", $this->blocks($child));
                if ($inner !== '') {
                    $blocks[] = '> ' . str_replace("\n", "\n> ", $inner);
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
