<?php
declare(strict_types=1);

// Lists and tables as Markdown.

trait Tablas
{
    private function listBlock(DOMElement $list, bool $ordered): string
    {
        $items = [];
        $number = 0;
        foreach ($list->childNodes as $li) {
            if (!$li instanceof DOMElement || strtolower($li->tagName) !== 'li') {
                continue;
            }
            $content = implode("\n", $this->blocks($li));
            if (trim($content) === '') {
                continue;
            }
            $number++;
            $marker = $ordered ? "$number. " : '- ';
            $items[] = $marker . str_replace("\n", "\n" . str_repeat(' ', strlen($marker)), $content);
        }
        return implode("\n", $items);
    }

    /** Rows of this table only: a nested table's rows belong to the cell that holds it. @return list<DOMElement> */
    private function tableRows(DOMElement $table): array
    {
        $rows = [];
        foreach ($table->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }
            $name = strtolower($child->tagName);
            if ($name === 'tr') {
                $rows[] = $child;
            } elseif (in_array($name, ['thead', 'tbody', 'tfoot'], true)) {
                foreach ($child->childNodes as $tr) {
                    if ($tr instanceof DOMElement && strtolower($tr->tagName) === 'tr') {
                        $rows[] = $tr;
                    }
                }
            }
        }
        return $rows;
    }

    private function tableBlock(DOMElement $table): string
    {
        $rows = [];
        $headerRow = false;
        foreach ($this->tableRows($table) as $tr) {
            $cells = [];
            $hasHeader = false;
            foreach ($tr->childNodes as $cell) {
                if (!$cell instanceof DOMElement || !in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                    continue;
                }
                $hasHeader = $hasHeader || strtolower($cell->tagName) === 'th';
                $cells[] = str_replace('|', '\\|', str_replace("\n", ' ', self::tidy($this->inlineText($cell))));
            }
            if (implode('', $cells) === '') {
                continue;
            }
            if ($rows === [] && $hasHeader) {
                $headerRow = true;
            }
            $rows[] = '| ' . implode(' | ', $cells) . ' |';
            if ($rows !== [] && count($rows) === 1 && $headerRow) {
                $rows[] = '|' . str_repeat(' --- |', count($cells));
            }
        }
        return implode("\n", $rows);
    }
}
