<?php

declare(strict_types=1);

namespace Lipimala\Validation;

use InvalidArgumentException;

/**
 * Decide over caller-supplied minimum costs for candidate readings.
 *
 * @param list<float|int> $costs
 *
 * @return array<string, mixed>
 */
function candidateDecision(array $costs): array
{
    $matches = 0;
    foreach ($costs as $cost) {
        if ((! is_int($cost) && ! is_float($cost)) || ! is_finite($cost) || $cost < 0) {
            throw new InvalidArgumentException('Costs must be finite nonnegative numbers');
        }

        if ((float) $cost === 0.0) { ++$matches; }
    }

    $n = count($costs);
    if ($n === 0) {
        $kind = 'unavailable'; $value = null; $reason = 'No candidate pronunciations';
    } elseif ($matches === $n) {
        $kind = 'observed'; $value = 'pass'; $reason = null;
    } elseif ($matches === 0) {
        $kind = 'observed'; $value = 'fail'; $reason = null;
    } else {
        $kind = 'uncertain'; $value = null; $reason = 'Candidate pronunciations disagree';
    }

    return ['kind' => $kind, 'value' => $value, 'reason' => $reason, 'candidateCount' => $n, 'matchingCount' => $matches];
}

/**
 * @param list<float|int> $costs
 *
 * @return array<string, mixed>
 */
function candidate_decision(array $costs): array
{
    return candidateDecision($costs);
}
