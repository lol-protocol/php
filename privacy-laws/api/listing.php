<?php
declare(strict_types=1);

// The list of entries (countries or jurisdictions) with their law counts and the dataset version.

function sendListing(): never
{
    $path = bundlePath();
    sendJsonPayload($path, static function () use ($path): array {
        $bundle = json_decode((string) file_get_contents($path), true);
        return [
            'data' => array_map(
                static fn(array $c): array => [
                    'code' => $c['code'],
                    'name' => $c['name'],
                    'tld' => $c['tld'],
                    'region' => $c['region'],
                    'lawCount' => $c['lawCount'],
                ],
                $bundle[BUNDLE_KEY]
            ),
            'meta' => ['version' => $bundle['version'], 'generatedAt' => $bundle['generatedAt']],
        ];
    });
}
