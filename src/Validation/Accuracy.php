<?php

declare(strict_types=1);

namespace Lipimala\Validation;

use InvalidArgumentException;

/**
 * @return array<string, mixed>
 */
function binaryMetricRatio(int $numerator, int $denominator, string $reason): array
{
    return ['kind' => $denominator === 0 ? 'unavailable' : 'observed', 'value' => $denominator === 0 ? null : (float) ($numerator / $denominator), 'reason' => $denominator === 0 ? $reason : null, 'numerator' => $numerator, 'denominator' => $denominator];
}

/**
 * @param list<bool|null> $expected
 * @param list<bool|null> $predicted
 *
 * @return array<string, mixed>
 */
function binaryClassificationMetrics(array $expected, array $predicted): array
{
    foreach ([$expected, $predicted] as $labels) {
        foreach ($labels as $label) {
            if ($label !== null && ! is_bool($label)) {
                throw new InvalidArgumentException('Expected two arrays of booleans or null labels');
            }
        }
    }

    if (count($expected) !== count($predicted)) {
        throw new InvalidArgumentException('Label arrays must have equal length');
    }

    $expected = array_values($expected);
    $predicted = array_values($predicted);
    $tp = 0;
    $fp = 0;
    $fn = 0;
    $tn = 0;
    foreach ($expected as $i => $actual) {
        $guess = $predicted[$i];
        if ($actual === null || $guess === null) { continue; }

        if ($actual && $guess) { ++$tp; } elseif ($guess) { ++$fp; } elseif ($actual) { ++$fn; } else { ++$tn; }
    }

    $total = count($expected);
    $evaluated = $tp + $fp + $fn + $tn;
    $f1Numerator = 2 * $tp;
    $f1Denominator = 2 * $tp + $fp + $fn;
    $f1 = $tp + $fp === 0 || $tp + $fn === 0
        ? ['kind' => 'unavailable', 'value' => null, 'reason' => 'Precision or recall is unavailable', 'numerator' => $f1Numerator, 'denominator' => $f1Denominator]
        : binaryMetricRatio($f1Numerator, $f1Denominator, 'No positive labels or predictions');

    return ['unit' => 'item', 'totalItems' => $total, 'evaluatedItems' => $evaluated, 'excludedItems' => $total - $evaluated, 'truePositive' => $tp, 'falsePositive' => $fp, 'falseNegative' => $fn, 'trueNegative' => $tn, 'accuracy' => binaryMetricRatio($tp + $tn, $evaluated, 'No evaluable items'), 'precision' => binaryMetricRatio($tp, $tp + $fp, 'No predicted positives'), 'recall' => binaryMetricRatio($tp, $tp + $fn, 'No positive reference labels'), 'f1' => $f1];
}

/**
 * @param list<bool|null> $expected
 * @param list<bool|null> $predicted
 *
 * @return array<string, mixed>
 */
function binary_classification_metrics(array $expected, array $predicted): array
{
    return binaryClassificationMetrics($expected, $predicted);
}

/**
 * Compare unique caller-selected Unicode scalar boundary offsets.
 *
 * @param list<int> $reference
 * @param list<int> $predicted
 *
 * @return array<string, mixed>
 */
function boundaryMetrics(array $reference, array $predicted): array
{
    foreach ([$reference, $predicted] as $offsets) {
        foreach ($offsets as $offset) {
            if (! is_int($offset) || $offset < 0 || $offset > 9007199254740991) {
                throw new InvalidArgumentException('Offsets must be nonnegative safe integers');
            }
        }

        if (count(array_unique($offsets, SORT_REGULAR)) !== count($offsets)) {
            throw new InvalidArgumentException('Boundary offsets must be unique');
        }
    }

    $ref = array_fill_keys(array_values($reference), true);
    $pred = array_fill_keys(array_values($predicted), true);
    $tp = count(array_intersect_key($ref, $pred));
    $fp = count($pred) - $tp;
    $fn = count($ref) - $tp;
    $f1Num = 2 * $tp;
    $f1Den = 2 * $tp + $fp + $fn;
    $f1 = $pred === [] || $ref === []
        ? ['kind' => 'unavailable', 'value' => null, 'reason' => 'Precision or recall is unavailable', 'numerator' => $f1Num, 'denominator' => $f1Den]
        : binaryMetricRatio($f1Num, $f1Den, 'No boundaries');

    return ['unit' => 'Unicode scalar boundary', 'referenceCount' => count($ref), 'predictedCount' => count($pred), 'truePositive' => $tp, 'falsePositive' => $fp, 'falseNegative' => $fn, 'precision' => binaryMetricRatio($tp, count($pred), 'No predicted boundaries'), 'recall' => binaryMetricRatio($tp, count($ref), 'No reference boundaries'), 'f1' => $f1];
}

/**
 * @param list<int> $reference
 * @param list<int> $predicted
 *
 * @return array<string, mixed>
 */
function boundary_metrics(array $reference, array $predicted): array
{
    return boundaryMetrics($reference, $predicted);
}
