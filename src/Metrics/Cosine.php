<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

/**
 * @param list<float|int> $left
 * @param list<float|int> $right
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
 * @param list<float|int> $left
 * @param list<float|int> $right
 *
 * @return array<string, mixed>
 */
function cosine_similarity(array $left, array $right): array
{
    return cosineSimilarity($left, $right);
}

/**
 * @param list<float|int> $target
 * @param list<list<float|int>> $comparators
 *
 * @return array<string, mixed>
 */
function comparatorNovelty(array $target, array $comparators): array
{
    if (! array_is_list($comparators)) {
        throw new InvalidArgumentException('Expected an array of comparator vectors');
    }

    $targetStatus = cosineSimilarity($target, $target);
    $comparisons = [];
    foreach ($comparators as $vector) {
        if (! is_array($vector)) {
            throw new InvalidArgumentException('Expected an array of comparator vectors');
        }

        $comparisons[] = cosineSimilarity($target, $vector);
    }

    $reason = count($comparisons) === 0 ? 'No comparator vectors supplied' : null;
    if ($reason === null && $targetStatus['kind'] !== 'observed') {
        $reason = 'A vector has zero norm';
    }

    $maximum = null;
    foreach ($comparisons as $pair) {
        if ($pair['kind'] !== 'observed') {
            $reason = 'A vector has zero norm';
        } elseif ($maximum === null || $pair['value'] > $maximum) {
            $maximum = $pair['value'];
        }
    }

    if ($reason !== null) {
        $maximum = null;
    }

    return [
        'kind' => $reason === null ? 'observed' : 'unavailable',
        'reason' => $reason,
        'maximumSimilarity' => $maximum,
        'rawDistance' => $maximum === null ? null : 1 - $maximum,
        'boundedNovelty' => $maximum === null ? null : 1 - (1 + $maximum) / 2,
        'comparatorCount' => count($comparisons),
        'comparisons' => $comparisons,
        'unit' => 'caller-supplied feature vector',
    ];
}

/**
 * @param list<float|int> $target
 * @param list<list<float|int>> $comparators
 *
 * @return array<string, mixed>
 */
function comparator_novelty(array $target, array $comparators): array
{
    return comparatorNovelty($target, $comparators);
}
