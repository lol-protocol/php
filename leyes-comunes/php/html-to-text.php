<?php
declare(strict_types=1);

require_once __DIR__ . '/csv.php';
require_once __DIR__ . '/html-to-text/Input.php';
require_once __DIR__ . '/html-to-text/Document.php';
require_once __DIR__ . '/html-to-text/Blocks.php';
require_once __DIR__ . '/html-to-text/Tables.php';
require_once __DIR__ . '/html-to-text/Text.php';

/**
 * Reduces an HTML page to its essential text, as Markdown: headings, paragraphs,
 * lists, tables, quotes and code. Navigation, scripts, forms, footers, dialogs
 * and hidden elements are dropped, and so are all attributes, styles, images
 * and link targets. The original HTML is never kept.
 */
final class HtmlToText
{
    use Input, Document, Blocks, Tables, Text;

    private const SKIP_TAGS = [
        'script', 'style', 'noscript', 'template', 'svg', 'canvas', 'iframe', 'object', 'embed',
        'button', 'select', 'option', 'input', 'textarea', 'nav', 'header', 'footer',
        'aside', 'dialog', 'menu', 'audio', 'video', 'picture', 'img', 'map', 'head',
    ];
    private const SKIP_ROLES = ['banner', 'navigation', 'contentinfo', 'complementary', 'search', 'dialog', 'alertdialog'];
    private const HEADINGS = ['h1' => 1, 'h2' => 2, 'h3' => 3, 'h4' => 4, 'h5' => 5, 'h6' => 6];
    private const BLOCK_TAGS = [
        'html', 'body', 'main', 'article', 'section', 'div', 'p', 'address', 'fieldset', 'details',
        'summary', 'dl', 'dt', 'dd', 'figure', 'figcaption', 'center', 'li', 'tr', 'td', 'th', 'form',
    ];
    /** Elements that start a new line of text even when they sit inside inline content or a table cell. */
    private const SEPARATING_TAGS = [
        'ul', 'ol', 'table', 'thead', 'tbody', 'tfoot', 'blockquote', 'pre', 'hr',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
    ];
    /** A form with at least this much text, or one that wraps <main>/<article>, is the page itself (ASP.NET style). */
    private const FORM_CONTENT_CHARS = 1000;
    private const MIN_USEFUL_CHARS = 200;
    /** What browsers read when a page declares these (WHATWG): the larger set, whose extra characters the pages do use. */
    private const BROWSER_CHARSETS = [
        'iso-8859-1' => 'windows-1252', 'latin1' => 'windows-1252', 'us-ascii' => 'windows-1252',
        'iso-8859-9' => 'windows-1254', 'iso-8859-11' => 'windows-874', 'tis-620' => 'windows-874',
        'gb2312' => 'gb18030', 'gbk' => 'gb18030', 'euc-kr' => 'uhc', 'ks_c_5601-1987' => 'uhc',
    ];
}
