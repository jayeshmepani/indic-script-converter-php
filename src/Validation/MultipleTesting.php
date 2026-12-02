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
        usort($order, static fn (int $a, int $b): int => ($values[$a] <=> $values[$b]) ?: ($a <=> $b));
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
