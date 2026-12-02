<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

/**
 * @param list<int|float> $left
 * @param list<int|float> $right
 *
 * @return array<string, mixed>
 */
function cosineSimilarity(array $left, array $right): array
{
    if (! array_is_list($left) || ! array_is_list($right)) {
        throw new InvalidArgumentException('Expected two arrays of finite numbers');
    }

    if (count($left) !== count($right)) {
        throw new InvalidArgumentException('Vector dimensions must match');
    }

    $a = 0.0;
    $b = 0.0;
    foreach ($left as $i => $x) {
        $y = $right[$i];
        if ((! is_int($x) && ! is_float($x)) || (! is_int($y) && ! is_float($y))) {
            throw new InvalidArgumentException('Expected two arrays of finite numbers');
        }

        if (! is_finite((float) $x) || ! is_finite((float) $y)) {
            throw new InvalidArgumentException('Vector elements must be finite binary64 numbers');
        }

        $a = max($a, abs($x));
        $b = max($b, abs($y));
    }

    $valid = $a != 0 && $b != 0;
    $dot = 0.0;
    $na = 0.0;
    $nb = 0.0;
    if ($valid) {
        foreach ($left as $i => $x) {
            $xx = $x / $a;
            $yy = $right[$i] / $b;
            $dot += $xx * $yy;
            $na += $xx * $xx;
            $nb += $yy * $yy;
        }
    }

    return [
        'kind' => $valid ? 'observed' : 'unavailable',
        'value' => $valid ? $dot / sqrt($na * $nb) : null,
        'reason' => $valid ? null : 'A vector has zero norm',
        'dimension' => count($left),
        'scaledDot' => $valid ? $dot : null,
        'scaledNormSquaredLeft' => $valid ? $na : null,
        'scaledNormSquaredRight' => $valid ? $nb : null,
        'scaleLeft' => $a,
        'scaleRight' => $b,
        'unit' => 'caller-supplied feature vector',
    ];
}

/**
 * @param list<int|float> $left
 * @param list<int|float> $right
 *
 * @return array<string, mixed>
 */
function cosine_similarity(array $left, array $right): array
{
    return cosineSimilarity($left, $right);
}
