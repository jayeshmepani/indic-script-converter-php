<?php

declare(strict_types=1);

namespace Lipimala;

use InvalidArgumentException;

require_once __DIR__ . '/Unicode.php';

/**
 * @return array{original: string, scalarCount: int, scalars: list<int>}
 */
function inspectUnicodeScalars(string $text): array
{
    $scalars = Unicode::codePoints($text);
    foreach ($scalars as $value) {
        if ($value >= 0xD800 && $value <= 0xDFFF) {
            throw new InvalidArgumentException('Text contains an unpaired surrogate');
        }
    }

    return ['original' => $text, 'scalarCount' => count($scalars), 'scalars' => $scalars];
}

/**
 * @return array{original: string, scalarCount: int, scalars: list<int>}
 */
function inspect_unicode_scalars(string $text): array
{
    return inspectUnicodeScalars($text);
}
