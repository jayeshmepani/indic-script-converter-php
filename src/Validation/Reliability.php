<?php

declare(strict_types=1);

namespace Lipimala\Validation;

use InvalidArgumentException;

/**
 * Nominal Cohen's kappa over aligned, complete rating pairs.
 *
 * @param list<string|null> $raterA
 * @param list<string|null> $raterB
 *
 * @return array<string, mixed>
 */
function cohenKappa(array $raterA, array $raterB): array
{
    if (! array_is_list($raterA) || ! array_is_list($raterB) || count($raterA) !== count($raterB)) {
        throw new InvalidArgumentException('Expected two rating lists of equal length');
    }

    $indices = [];
    $labels = [];
    $countsA = [];
    $countsB = [];
    $cells = [];
    $evaluated = 0;
    $agreements = 0;
    foreach ($raterA as $i => $a) {
        $b = $raterB[$i];
        if (($a !== null && ! is_string($a)) || ($b !== null && ! is_string($b))) {
            throw new InvalidArgumentException('Ratings must be strings or null');
        }

        if ($a === null || $b === null) {
            continue;
        }

        foreach ([$a, $b] as $label) {
            // Prevent PHP from converting numeric string keys to integers.
            $key = ':' . $label;
            if (! isset($indices[$key])) {
                $indices[$key] = count($labels);
                $labels[] = $label;
                $countsA[] = 0;
                $countsB[] = 0;
            }
        }

        $row = $indices[':' . $a];
        $col = $indices[':' . $b];
        ++$countsA[$row];
        ++$countsB[$col];
        $key = $row . ':' . $col;
        $cells[$key] ??= ['row' => $row, 'column' => $col, 'count' => 0];
        ++$cells[$key]['count'];
        if ($a === $b) {
            ++$agreements;
        }

        ++$evaluated;
    }

    $observedAgreement = null;
    $expectedAgreement = null;
    $numerator = null;
    $denominator = null;
    $value = null;
    if ($evaluated > 0) {
        $observedAgreement = (float) $agreements / $evaluated;
        $expectedAgreement = 0.0;
        foreach ($countsA as $i => $count) {
            $expectedAgreement += ($count / $evaluated) * ($countsB[$i] / $evaluated);
        }

        $numerator = $observedAgreement - $expectedAgreement;
        $denominator = 1 - $expectedAgreement;
        if ($denominator !== 0.0) {
            $value = $numerator / $denominator;
        }
    }

    $reason = null;
    if ($evaluated === 0) {
        $reason = 'No complete rating pairs';
    } elseif ($value === null) {
        $reason = 'Expected agreement is one';
    }

    return [
        'kind' => $value === null ? 'unavailable' : 'observed',
        'value' => $value,
        'reason' => $reason,
        'unit' => 'item',
        'totalItems' => count($raterA),
        'evaluatedItems' => $evaluated,
        'excludedItems' => count($raterA) - $evaluated,
        'coverage' => $raterA === [] ? null : (float) $evaluated / count($raterA),
        'agreementCount' => $agreements,
        'observedAgreement' => $observedAgreement,
        'expectedAgreement' => $expectedAgreement,
        'numerator' => $numerator,
        'denominator' => $denominator,
        'labels' => $labels,
        'raterACounts' => $countsA,
        'raterBCounts' => $countsB,
        'confusion' => array_values($cells),
    ];
}

/**
 * @param list<string|null> $rater_a
 * @param list<string|null> $rater_b
 *
 * @return array<string, mixed>
 */
function cohen_kappa(array $rater_a, array $rater_b): array
{
    return cohenKappa($rater_a, $rater_b);
}

/**
 * Weighted ordinal kappa with linear or quadratic disagreement.
 *
 * @param list<string|null> $raterA
 * @param list<string|null> $raterB
 * @param list<string> $order
 *
 * @return array<string, mixed>
 */
function weightedCohenKappa(array $raterA, array $raterB, array $order, string $weighting): array
{
    if (! array_is_list($order) || count($order) < 2) {
        throw new InvalidArgumentException('Expected at least two distinct ordered string labels');
    }

    $ranks = [];
    foreach ($order as $i => $label) {
        if (! is_string($label) || isset($ranks[':' . $label])) {
            throw new InvalidArgumentException('Expected at least two distinct ordered string labels');
        }

        $ranks[':' . $label] = $i;
    }

    if ($weighting !== 'linear' && $weighting !== 'quadratic') {
        throw new InvalidArgumentException('Weighting must be linear or quadratic');
    }

    $nominal = cohenKappa($raterA, $raterB);
    $positions = [];
    foreach ($nominal['labels'] as $label) {
        $rank = $ranks[':' . $label] ?? null;
        if ($rank === null) {
            throw new InvalidArgumentException('Complete rating pairs must use declared labels');
        }

        $positions[] = $rank;
    }

    $n = $nominal['evaluatedItems'];
    $observed = null;
    $expected = null;
    $value = null;
    if ($n > 0) {
        $span = count($order) - 1;
        $penalty = static function (int $row, int $column) use ($positions, $span, $weighting): float {
            $distance = abs($positions[$row] - $positions[$column]) / $span;

            return $weighting === 'quadratic' ? $distance * $distance : $distance;
        };
        $observed = 0.0;
        foreach ($nominal['confusion'] as $cell) {
            $observed += ($cell['count'] / $n) * $penalty($cell['row'], $cell['column']);
        }

        $expected = 0.0;
        foreach ($nominal['raterACounts'] as $row => $countA) {
            foreach ($nominal['raterBCounts'] as $column => $countB) {
                $expected += (($countA / $n) * ($countB / $n)) * $penalty($row, $column);
            }
        }

        if ($expected > 0) {
            $value = 1 - $observed / $expected;
        }
    }

    $reason = null;
    if ($n === 0) {
        $reason = 'No complete rating pairs';
    } elseif ($value === null) {
        $reason = 'Expected weighted disagreement is zero';
    }

    return [
        'kind' => $value === null ? 'unavailable' : 'observed',
        'value' => $value,
        'reason' => $reason,
        'weighting' => $weighting,
        'categoryOrder' => $order,
        'observedDisagreement' => $observed,
        'expectedDisagreement' => $expected,
        'nominal' => $nominal,
    ];
}

/**
 * @param list<string|null> $rater_a
 * @param list<string|null> $rater_b
 * @param list<string> $order
 *
 * @return array<string, mixed>
 */
function weighted_cohen_kappa(array $rater_a, array $rater_b, array $order, string $weighting): array
{
    return weightedCohenKappa($rater_a, $rater_b, $order, $weighting);
}
