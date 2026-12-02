<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

/**
 * @param list<string> $tokens
 *
 * @return array<string, mixed>
 */
function hdD(array $tokens, int $sampleSize): array
{
    if ($sampleSize <= 0 || $sampleSize > 9007199254740991) {
        throw new InvalidArgumentException('Sample size must be a positive safe integer');
    }

    $counts = [];
    foreach ($tokens as $token) {
        if (! is_string($token)) {
            throw new InvalidArgumentException('Expected an array of strings');
        }

        $key = 's' . base64_encode($token);
        $counts[$key] = ($counts[$key] ?? 0) + 1;
    }

    $n = count($tokens);
    $valid = $n >= $sampleSize;
    $expected = null;
    if ($valid) {
        $expected = 0.0;
        foreach ($counts as $frequency) {
            $draws = min($sampleSize, $frequency);
            $marked = max($sampleSize, $frequency);
            $probability = 0.0;
            for ($k = 0; $k < $draws; $k++) {
                $probability += (1 - $probability) * ($marked / ($n - $k));
            }

            $expected += $probability;
        }
    }

    return [
        'kind' => $valid ? 'observed' : 'unavailable',
        'value' => $valid ? $expected / $sampleSize : null,
        'reason' => $valid ? null : 'Insufficient tokens for sample',
        'tokenCount' => $n,
        'typeCount' => count($counts),
        'sampleSize' => $sampleSize,
        'expectedTypes' => $expected,
        'unit' => 'caller-supplied tokens',
    ];
}

/**
 * @param list<string> $tokens
 *
 * @return array<string, mixed>
 */
function hd_d(array $tokens, int $sample_size): array
{
    return hdD($tokens, $sample_size);
}
