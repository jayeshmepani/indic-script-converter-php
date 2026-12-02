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
