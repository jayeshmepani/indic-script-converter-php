<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

/**
 * Average finite vectors with nonnegative caller-supplied weights.
 */
function weightedMeanVector(array $vectors, array $weights): array
{
    if (!array_is_list($vectors) || !array_is_list($weights) || count($vectors) !== count($weights)) { throw new InvalidArgumentException('Expected equally sized vector and weight lists'); }

    foreach ($vectors as $row) { if (!is_array($row) || !array_is_list($row)) { throw new InvalidArgumentException('Vectors must be lists'); } }

    $dimension = $vectors === [] ? 0 : count($vectors[0]);
    foreach ($vectors as $row) { if (count($row) !== $dimension) { throw new InvalidArgumentException('Vector dimensions must match'); } }

    foreach ($weights as $w) { if ((!is_int($w) && !is_float($w)) || !is_finite((float) $w) || $w < 0) { throw new InvalidArgumentException('Weights must be finite and nonnegative'); } }

    foreach ($vectors as $row) { foreach ($row as $x) { if ((!is_int($x) && !is_float($x)) || !is_finite((float) $x)) { throw new InvalidArgumentException('Vector values must be finite'); } } }

    $scale = 0.0; foreach ($weights as $w) { $scale = max($scale, $w); }

    $scaledWeightSum = 0.0; if ($scale) { foreach ($weights as $w) { $scaledWeightSum += $w / $scale; } }

    $reason = !$scale ? 'No positive weight' : (!$dimension ? 'No vector dimensions' : null);
    if ($reason === null) { foreach ($weights as $w) { if ($w > 0 && $w / $scale == 0) { $reason = 'Scaled nonzero contribution underflows binary64'; break; } } }

    $value = null; $dimensionScales = []; $scaledNumerators = [];
    if ($reason === null) {
        $value = [];
        for ($j = 0; $j < $dimension; ++$j) {
            $valueScale = 0.0; $numerator = 0.0; $correction = 0.0;
            foreach ($vectors as $i => $row) { if ($weights[$i] > 0) { $valueScale = max($valueScale, abs((float) $row[$j])); } }

            if ($valueScale) { foreach ($vectors as $i => $row) { if ($weights[$i] > 0 && $row[$j] != 0) { $term = ($weights[$i] / $scale) * ($row[$j] / $valueScale); if ($term == 0) { $reason = 'Scaled nonzero contribution underflows binary64'; } $updated = $numerator + $term; $correction += abs($numerator) >= abs($term) ? ($numerator - $updated) + $term : ($term - $updated) + $numerator; $numerator = $updated; } } }

            $numerator += $correction;

            $mean = ($numerator / $scaledWeightSum) * $valueScale;
            if ($reason !== null || ($numerator != 0 && $mean == 0)) { $value = null; $reason = 'Scaled nonzero contribution underflows binary64'; break; }

            $value[] = $mean;
            $dimensionScales[] = $valueScale; $scaledNumerators[] = $numerator;
        }

        if ($value !== null) { foreach ($value as $x) { if (!is_finite($x)) { $value = null; $reason = 'Computed result exceeds finite binary64 range'; break; } } }
    }

    return ['kind' => $reason === null ? 'observed' : 'unavailable', 'reason' => $reason, 'value' => $value, 'vectorCount' => count($vectors), 'dimension' => $dimension, 'weights' => $weights, 'weightScale' => $scale, 'scaledWeightSum' => $scaledWeightSum, 'dimensionScales' => $dimensionScales, 'scaledNumerators' => $scaledNumerators, 'unit' => 'caller-supplied feature vector'];
}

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

/**
 * @param list<list<float|int>> $vectors
 *
 * @return array<string, mixed>
 */
function adjacentCohesion(array $vectors): array
{
    if (! array_is_list($vectors)) {
        throw new InvalidArgumentException('Expected an array of vectors');
    }

    foreach ($vectors as $vector) {
        if (! is_array($vector)) {
            throw new InvalidArgumentException('Expected an array of vectors');
        }

        cosineSimilarity($vector, $vector);
    }

    $comparisons = [];
    $vectorCount = count($vectors);
    for ($i = 0; $i + 1 < $vectorCount; $i++) {
        $comparisons[] = cosineSimilarity($vectors[$i], $vectors[$i + 1]);
    }

    $reason = count($vectors) < 2 ? 'At least two vectors required' : null;
    $total = 0.0;
    foreach ($comparisons as $pair) {
        if ($pair['kind'] !== 'observed') {
            $reason = 'A vector has zero norm';
        } else {
            $total += $pair['value'];
        }
    }

    return [
        'kind' => $reason === null ? 'observed' : 'unavailable',
        'value' => $reason === null ? $total / count($comparisons) : null,
        'reason' => $reason,
        'numerator' => $reason === null ? $total : null,
        'denominator' => count($comparisons),
        'vectorCount' => count($vectors),
        'comparisons' => $comparisons,
        'unit' => 'adjacent vector pair',
    ];
}

/**
 * @param list<list<float|int>> $vectors
 *
 * @return array<string, mixed>
 */
function adjacent_cohesion(array $vectors): array
{
    return adjacentCohesion($vectors);
}

/**
 * Mean absolute difference of equally ordered, already standardized features.
 */
function burrowsDelta(array $left, array $right): array
{
    if (!array_is_list($left) || !array_is_list($right)) { throw new InvalidArgumentException('Expected two arrays of finite numbers'); }

    if (count($left) !== count($right)) { throw new InvalidArgumentException('Vector dimensions must match'); }

    foreach ([$left, $right] as $list) { foreach ($list as $x) { if ((!is_int($x) && !is_float($x)) || !is_finite((float) $x)) { throw new InvalidArgumentException('Vector elements must be finite binary64 numbers'); } } }

    $n = count($left);
    if (!$n) { return ['kind' => 'unavailable', 'value' => null, 'reason' => 'No common features', 'dimension' => 0, 'scale' => null, 'scaledMean' => null, 'scaledByHalf' => false, 'unit' => 'standardized feature']; }

    $diffs = []; $half = false;
    foreach ($left as $i => $x) { $d = abs((float) $x - (float) $right[$i]); $diffs[] = $d; if (!is_finite($d)) { $half = true; } }

    if ($half) { $diffs = []; foreach ($left as $i => $x) { $diffs[] = abs($x / 2 - $right[$i] / 2); } }

    $scale = max($diffs);$mean = 0.0;
    if ($scale) { foreach ($diffs as $d) { $mean += ($d / $scale) / $n; } }

    $value = $scale * $mean; if ($half) { $value *= 2; }

    if (!is_finite($value)) { $value = null; }

    return ['kind' => $value === null ? 'unavailable' : 'observed', 'value' => $value, 'reason' => $value === null ? 'Delta exceeds the finite numeric range' : null,
        'dimension' => $n, 'scale' => $scale, 'scaledMean' => $mean, 'scaledByHalf' => $half, 'unit' => 'standardized feature'];
}
