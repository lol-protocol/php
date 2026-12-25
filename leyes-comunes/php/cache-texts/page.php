<?php
declare(strict_types=1);

// What a response says about a page: a failure, a reason to skip it, or its text.

/**
 * @param string $url                    the address of the source, before any redirect
 * @param array<string, mixed> $response what fetchUrl returned
 * @param array<string, mixed> $options  parseOptions
 * @return array{failure: ?string, skip: ?string, text: string, title: string, notModified: bool}
 */
function readPage(string $url, array $response, array $options, bool $reusable): array
{
    $page = ['failure' => null, 'skip' => null, 'text' => '', 'title' => '', 'notModified' => false];
    if (isset($response['blocked'])) {
        $page['skip'] = $response['blocked'];
    } elseif ($response['error'] !== null || $response['status'] === 0) {
        $page['failure'] = $response['error'] ?? 'no response';
    } elseif ($response['status'] === 304 && $reusable) {
        $page['notModified'] = true;
    } elseif ($response['status'] < 200 || $response['status'] >= 300) {
        $page['failure'] = 'HTTP ' . $response['status'];
    } elseif (pdfAnsweredWithPage($url, $response)) {
        $page['skip'] = 'the PDF address answered with a web page, not the document';
    } else {
        $extracted = extractText($response['body'], $response['headers']);
        if (is_string($extracted)) {
            $page['skip'] = $extracted;
        } else {
            $page = readExtracted($extracted, $response, $options) + $page;
        }
    }
    return $page;
}

/**
 * @param array{text: string, title: string} $extracted
 * @param array<string, mixed> $response
 * @param array<string, mixed> $options
 * @return array{skip: ?string, text: string, title: string}
 */
function readExtracted(array $extracted, array $response, array $options): array
{
    $text = limitText($extracted['text'], $options['maxKb']);
    $title = $extracted['title'];
    if (mb_strlen($text) < MIN_TEXT_CHARS && $options['browser']) {
        $rendered = renderWithBrowser($response['finalUrl'], $options['timeout']);
        $again = $rendered === null ? null : extractText($rendered, ['content-type' => 'text/html; charset=utf-8']);
        if (is_array($again)) {
            $text = limitText($again['text'], $options['maxKb']);
            $title = $again['title'];
        }
    }
    $skip = null;
    if (mb_strlen($text) < MIN_TEXT_CHARS) {
        $skip = 'no readable text (the page probably needs JavaScript' . ($options['browser'] ? ', and the browser found none either' : '') . ')';
    }
    return ['skip' => $skip, 'text' => $text, 'title' => $title];
}
