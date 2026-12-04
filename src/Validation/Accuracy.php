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

/**
 * Mean squared probability error for evaluable binary outcomes.
 *
 * @param list<bool|null> $expected
 * @param list<float|int|null> $probabilities
 *
 * @return array<string, mixed>
 */
function brierScore(array $expected, array $probabilities): array
{
    foreach ($expected as $item) {
        if ($item !== null && ! is_bool($item)) {
            throw new InvalidArgumentException('Labels must be booleans or null');
        }
    }

    foreach ($probabilities as $value) {
        if ($value !== null && ((! is_int($value) && ! is_float($value)) || ! is_finite($value) || $value < 0 || $value > 1)) {
            throw new InvalidArgumentException('Probabilities must be finite numbers in [0, 1] or null');
        }
    }

    if (count($expected) !== count($probabilities)) {
        throw new InvalidArgumentException('Lists must have equal length');
    }

    $expected = array_values($expected);
    $probabilities = array_values($probabilities);
    $squaredError = 0.0;
    $evaluated = 0;
    foreach ($expected as $i => $actual) {
        $probability = $probabilities[$i];
        if ($actual === null || $probability === null) { continue; }

        $difference = (float) $probability - ($actual ? 1.0 : 0.0);
        $squaredError += $difference * $difference;
        ++$evaluated;
    }

    return ['kind' => $evaluated === 0 ? 'unavailable' : 'observed', 'value' => $evaluated === 0 ? null : (float) ($squaredError / $evaluated), 'reason' => $evaluated === 0 ? 'No evaluable items' : null, 'numerator' => $squaredError, 'denominator' => $evaluated, 'totalItems' => count($expected), 'excludedItems' => count($expected) - $evaluated, 'unit' => 'item'];
}

/**
 * @param list<bool|null> $expected
 * @param list<float|int|null> $probabilities
 *
 * @return array<string, mixed>
 */
function brier_score(array $expected, array $probabilities): array
{
    return brierScore($expected, $probabilities);
}

/**
 * Compare complete patterns exactly; null pairs are excluded.
 *
 * @param list<string|null> $reference
 * @param list<string|null> $predicted
 *
 * @return array<string, mixed>
 */
function exactPatternMatch(array $reference, array $predicted): array
{
    foreach ([$reference, $predicted] as $patterns) {
        foreach ($patterns as $pattern) {
            if ($pattern !== null && ! is_string($pattern)) {
                throw new InvalidArgumentException('Patterns must be strings or null');
            }
        }
    }

    if (count($reference) !== count($predicted)) {
        throw new InvalidArgumentException('Pattern arrays must have equal length');
    }

    $reference = array_values($reference);
    $predicted = array_values($predicted);
    $evaluated = 0;
    $matches = 0;
    foreach ($reference as $i => $actual) {
        $guess = $predicted[$i];
        if ($actual === null || $guess === null) { continue; }

        ++$evaluated;
        if ($actual === $guess) { ++$matches; }
    }

    return [...binaryMetricRatio($matches, $evaluated, 'No evaluable patterns'), 'unit' => 'pattern', 'totalItems' => count($reference), 'excludedItems' => count($reference) - $evaluated];
}

/**
 * @param list<string|null> $reference
 * @param list<string|null> $predicted
 *
 * @return array<string, mixed>
 */
function exact_pattern_match(array $reference, array $predicted): array
{
    return exactPatternMatch($reference, $predicted);
}

/**
 * Micro/macro F1 from a square, unweighted single-label confusion matrix.
 */
function multiclassConfusionMetrics(array $matrix): array
{
    if (!array_is_list($matrix)) { throw new InvalidArgumentException('Expected a square list of count rows'); }

    $n = count($matrix); $total = 0;$limit = min(PHP_INT_MAX,9007199254740991);
    $support = array_fill(0,$n,0);$predicted = array_fill(0,$n,0);
    foreach ($matrix as $i => $row) {
        if (!is_array($row) || !array_is_list($row) || count($row) !== $n) { throw new InvalidArgumentException('Confusion matrix must be square'); }

        foreach ($row as $j => $count) {
            if (!is_int($count) || $count < 0 || $count > $limit - $total) { throw new InvalidArgumentException('Counts must be nonnegative safe integers with a safe total'); }

            $total += $count;$support[$i] += $count;$predicted[$j] += $count;
        }
    }

    $classes = [];$correct = 0;$complete = $n > 0;
    for ($i = 0;$i < $n;++$i) {
        $tp = $matrix[$i][$i];$pred = $predicted[$i];$ref = $support[$i];$correct += $tp;
        $f1 = $ref && $pred ? (float) ($tp / ($ref / 2 + $pred / 2)) : null;
        if ($f1 === null){$complete = false;}

        $classes[] = ['index' => $i, 'truePositive' => $tp, 'falsePositive' => $pred - $tp, 'falseNegative' => $ref - $tp, 'support' => $ref, 'predicted' => $pred, 'precision' => $pred ? (float) ($tp / $pred) : null, 'recall' => $ref ? (float) ($tp / $ref) : null, 'f1' => $f1];
    }

    $macro = null;
    if ($complete){$macro = 0.0;foreach ($classes as $c){$macro += $c['f1'] / $n;}}

    return ['unit' => 'item', 'matrix' => $matrix, 'classCount' => $n, 'totalCount' => $total, 'correctCount' => $correct, 'classes' => $classes,
        'microF1' => ['kind' => $total ? 'observed' : 'unavailable', 'value' => $total ? (float) ($correct / $total) : null, 'reason' => $total ? null : 'No evaluated items'],
        'macroF1' => ['kind' => $complete ? 'observed' : 'unavailable', 'value' => $macro, 'reason' => $complete ? null : ($n === 0 ? 'No declared classes' : 'At least one declared class has undefined F1')]];
}
