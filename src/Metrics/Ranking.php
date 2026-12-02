<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

/**
 * Precision over the first k ranked, fully judged items.
 *
 * @param list<bool|null> $judgments
 *
 * @return array<string, mixed>
 */
function precisionAtK(array $judgments, int $k): array
{
    foreach ($judgments as $judgment) {
        if ($judgment !== null && ! is_bool($judgment)) {
            throw new InvalidArgumentException('Expected an array of booleans or null judgments');
        }
    }

    if ($k <= 0 || $k > 9007199254740991) {
        throw new InvalidArgumentException('k must be a positive safe integer');
    }

    $top = array_slice(array_values($judgments), 0, $k);
    $retrieved = count($top);
    $judged = 0;
    $relevant = 0;
    foreach ($top as $judgment) {
        if ($judgment !== null) { ++$judged; }

        if ($judgment === true) { ++$relevant; }
    }

    $reason = $retrieved < $k ? 'Fewer than k ranked items' : ($judged < $k ? 'Missing relevance judgments in top k' : null);

    return ['kind' => $reason === null ? 'observed' : 'unavailable', 'value' => $reason === null ? (float) ($relevant / $k) : null, 'reason' => $reason, 'numerator' => $reason === null ? $relevant : null, 'denominator' => $k, 'retrievedCount' => $retrieved, 'judgedCount' => $judged, 'unit' => 'ranked item'];
}

/**
 * @param list<bool|null> $judgments
 *
 * @return array<string, mixed>
 */
function precision_at_k(array $judgments, int $k): array
{
    return precisionAtK($judgments, $k);
}
