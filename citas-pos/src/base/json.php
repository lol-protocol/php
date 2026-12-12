<?php

declare(strict_types=1);

/** @return array<string, mixed> */
function leerJson(string $ruta): array
{
    return json_decode((string) file_get_contents($ruta), true, 512, JSON_THROW_ON_ERROR);
}
