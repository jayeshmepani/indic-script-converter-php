<?php

declare(strict_types=1);

namespace Lipimala\Validation;

use InvalidArgumentException;

/**
 * @param list<float|int> $values
 *
 * @return array<string, mixed>
 */
function adjustPValues(array $values, string $method): array
{
    if (! in_array($method, ['bonferroni', 'benjamini-hochberg'], true)) {
        throw new InvalidArgumentException('Unknown adjustment method');
    }

    foreach ($values as $value) {
        if ((! is_int($value) && ! is_float($value)) || ! is_finite($value) || $value < 0 || $value > 1) {
            throw new InvalidArgumentException('p-values must be finite numbers in [0, 1]');
        }
    }

    $values = array_values($values);
    $n = count($values);
    if ($n === 0) {
        return ['kind' => 'unavailable', 'value' => null, 'reason' => 'Empty hypothesis family', 'method' => $method, 'familySize' => 0];
    }

    $adjusted = array_fill(0, $n, 0.0);
    if ($method === 'bonferroni') {
        foreach ($values as $i => $value) {
            $adjusted[$i] = min(1.0, (float) $value * $n);
        }
    } else {
        $order = range(0, $n - 1);
        usort($order, static fn(int $a, int $b): int => ($values[$a] <=> $values[$b]) ?: ($a <=> $b));
        $running = 1.0;
        for ($rank = $n; $rank > 0; --$rank) {
            $i = $order[$rank - 1];
            $running = min($running, (float) $values[$i] * $n / $rank);
            $adjusted[$i] = $running;
        }
    }

    return ['kind' => 'observed', 'value' => $adjusted, 'reason' => null, 'method' => $method, 'familySize' => $n];
}

/**
 * @param list<float|int> $values
 *
 * @return array<string, mixed>
 */
function adjust_p_values(array $values, string $method): array
{
    return adjustPValues($values, $method);
}

/**
 * Exact two-sided sign-flip test for up to 20 integer paired differences.
 *
 * @param list<int> $differences
 *
 * @return array<string, mixed>
 */
function exactPairedSignFlip(array $differences, string $alternative = 'two-sided'): array
{
    if (! in_array($alternative, ['two-sided', 'greater', 'less'], true)) { throw new InvalidArgumentException('Unknown alternative'); }

    $label = $alternative === 'two-sided' ? 'two-sided absolute sum' : ($alternative === 'greater' ? 'greater signed sum' : 'less signed sum');
    if (! array_is_list($differences)) {
        throw new InvalidArgumentException('Expected a list of integer paired differences');
    }

    if (count($differences) > 20) {
        throw new InvalidArgumentException('At most 20 paired differences are supported');
    }

    $limit = min(PHP_INT_MAX, 9007199254740991);
    $magnitude = 0;
    foreach ($differences as $d) {
        if (! is_int($d) || $d < -$limit || $d > $limit) {
            throw new InvalidArgumentException('Differences must be safe integers');
        }

        if (abs($d) > $limit - $magnitude) {
            throw new InvalidArgumentException('Sum of absolute differences exceeds safe integer range');
        }

        $magnitude += abs($d);
    }

    $n = count($differences);
    $base = ['pairCount' => $n, 'alternative' => $label, 'method' => 'exact sign flips'];
    if ($n === 0) {
        return $base + ['kind' => 'unavailable', 'value' => null, 'reason' => 'No paired differences', 'observedSum' => null, 'extremeCount' => 0, 'assignmentCount' => 0];
    }

    $observed = array_sum($differences);
    $assignments = 1 << $n;
    $extreme = 0;
    for ($mask = 0; $mask < $assignments; $mask++) {
        $total = 0;
        foreach ($differences as $i => $d) { $total += (($mask >> $i) & 1) === 1 ? $d : -$d; }

        if ($alternative === 'two-sided' ? abs($total) >= abs($observed) : ($alternative === 'greater' ? $total >= $observed : $total <= $observed)) {
            $extreme++;
        }
    }

    return $base + ['kind' => 'observed', 'value' => (float) ($extreme / $assignments), 'reason' => null,
        'observedSum' => $observed, 'extremeCount' => $extreme, 'assignmentCount' => $assignments];
}

/**
 * @param list<int> $differences @return array<string, mixed>
 */
function exact_paired_sign_flip(array $differences, string $alternative = 'two-sided'): array
{
    return exactPairedSignFlip($differences, $alternative);
}
