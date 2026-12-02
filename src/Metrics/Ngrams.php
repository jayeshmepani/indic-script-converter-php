<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

/**
 * Calculate distinct-n and repeat rate over supplied string units.
 *
 * @param list<string> $units
 *
 * @return array<string, mixed>
 */
function ngramStatistics(array $units, int $n): array
{
    foreach ($units as $unit) {
        if (! is_string($unit)) {
            throw new InvalidArgumentException('Expected an array of strings');
        }
    }

    if ($n <= 0 || $n > 9007199254740991) {
        throw new InvalidArgumentException('n must be a positive safe integer');
    }

    $units = array_values($units);
    $total = max(0, count($units) - $n + 1);
    $seen = [];
    for ($i = 0; $i < $total; ++$i) {
        $seen[serialize(array_slice($units, $i, $n))] = true;
    }

    $unique = count($seen);

    return ['n' => $n, 'unit' => 'caller-supplied string', 'total' => $total, 'unique' => $unique, 'kind' => $total > 0 ? 'observed' : 'unavailable', 'reason' => $total > 0 ? null : 'No n-grams available', 'distinctN' => $total > 0 ? (float) ($unique / $total) : null, 'repeatRate' => $total > 0 ? (float) (1 - $unique / $total) : null];
}

/**
 * @param list<string> $units
 *
 * @return array<string, mixed>
 */
function ngram_statistics(array $units, int $n): array
{
    return ngramStatistics($units, $n);
}

/**
 * Compare generated n-grams with an explicit reference.
 *
 * @param list<string> $generated
 * @param list<string> $reference
 *
 * @return array<string, mixed>
 */
function ngramNovelty(array $generated, array $reference, int $n): array
{
    foreach ([$generated, $reference] as $units) {
        foreach ($units as $unit) {
            if (! is_string($unit)) {
                throw new InvalidArgumentException('Expected two arrays of strings');
            }
        }
    }

    if ($n <= 0 || $n > 9007199254740991) {
        throw new InvalidArgumentException('n must be a positive safe integer');
    }

    $generated = array_values($generated);
    $reference = array_values($reference);
    $total = max(0, count($generated) - $n + 1);
    $referenceTotal = max(0, count($reference) - $n + 1);
    $reason = $total === 0 ? 'No generated n-grams available' : ($referenceTotal === 0 ? 'No reference n-grams available' : null);
    $novelCount = null;
    if ($reason === null) {
        $seen = [];
        for ($i = 0; $i < $referenceTotal; ++$i) {
            $seen[serialize(array_slice($reference, $i, $n))] = true;
        }

        $novelCount = 0;
        for ($i = 0; $i < $total; ++$i) {
            if (! isset($seen[serialize(array_slice($generated, $i, $n))])) {
                ++$novelCount;
            }
        }
    }

    return ['n' => $n, 'unit' => 'caller-supplied string', 'kind' => $reason === null ? 'observed' : 'unavailable', 'reason' => $reason, 'numerator' => $novelCount, 'denominator' => $total, 'referenceNgramCount' => $referenceTotal, 'value' => $novelCount === null ? null : (float) ($novelCount / $total)];
}

/**
 * @param list<string> $generated
 * @param list<string> $reference
 *
 * @return array<string, mixed>
 */
function ngram_novelty(array $generated, array $reference, int $n): array
{
    return ngramNovelty($generated, $reference, $n);
}
