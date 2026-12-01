<?php

declare(strict_types=1);

namespace Lipimala;

use InvalidArgumentException;

require_once __DIR__ . '/Unicode.php';

/**
 * @return array{original: string, scalarStatus: string, scalarCount: int|null, scalars: list<int>|null}
 */
function inspectUnicodeScalars(string $text): array
{
    try {
        $scalars = Unicode::codePoints($text);
    } catch (InvalidArgumentException) {
        return ['original' => $text, 'scalarStatus' => 'unavailable', 'scalarCount' => null, 'scalars' => null];
    }

    foreach ($scalars as $value) {
        if ($value >= 0xD800 && $value <= 0xDFFF) {
            return ['original' => $text, 'scalarStatus' => 'unavailable', 'scalarCount' => null, 'scalars' => null];
        }
    }

    return ['original' => $text, 'scalarStatus' => 'observed', 'scalarCount' => count($scalars), 'scalars' => $scalars];
}

/**
 * @return array{original: string, scalarStatus: string, scalarCount: int|null, scalars: list<int>|null}
 */
function inspect_unicode_scalars(string $text): array
{
    return inspectUnicodeScalars($text);
}
