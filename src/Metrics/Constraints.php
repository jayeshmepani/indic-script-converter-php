<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

/**
 * Fraction of caller-supplied tested constraints that passed.
 *
 * @return array<string, mixed>
 */
function constraintSatisfaction(int $passed, int $tested): array
{
    if ($passed < 0 || $tested < 0 || $passed > $tested || $tested > 9007199254740991) {
        throw new InvalidArgumentException('Counts must be safe nonnegative integers with passed <= tested');
    }

    return ['kind' => $tested === 0 ? 'unavailable' : 'observed', 'value' => $tested === 0 ? null : (float) ($passed / $tested), 'reason' => $tested === 0 ? 'No constraints tested' : null, 'numerator' => $passed, 'denominator' => $tested, 'violations' => $tested - $passed, 'unit' => 'constraint'];
}

/**
 * @return array<string, mixed>
 */
function constraint_satisfaction(int $passed, int $tested): array
{
    return constraintSatisfaction($passed, $tested);
}

/**
 * Information in bits from caller-supplied equiprobable arrangement counts.
 */
function constraintInformation(mixed $valid, mixed $total): array
{
    if (!is_int($valid) || !is_int($total) || $valid < 0 || $total < 0 || $valid > $total || $total > min(PHP_INT_MAX,9007199254740991)) {
        throw new InvalidArgumentException('Counts must be safe nonnegative integers with valid <= total');
    }

    $value = null;
    if ($valid) {
        $x = ($total - $valid) / $valid; $result = 0.0;
        if ($x <= 0.001) { $term = $x; for ($k = 1;$k <= 12;++$k) { $result += $k % 2 ? $term / $k : -$term / $k; $term *= $x; } } else { $result = log(1 + $x); }

        $value = $result / log(2);
    }

    return ['kind' => $value === null ? 'unavailable' : 'observed', 'value' => $value, 'reason' => $valid ? null : ($total ? 'No valid arrangements' : 'No arrangements supplied'),
        'feasibility' => !$total ? 'unavailable' : (!$valid ? 'infeasible' : 'feasible'), 'validCount' => $valid, 'totalCount' => $total, 'unit' => 'bits'];
}
