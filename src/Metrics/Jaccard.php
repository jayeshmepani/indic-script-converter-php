<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

/**
 * Jaccard similarity for supplied units, without implicit normalization.
 *
 * @param list<string> $left
 * @param list<string> $right
 *
 * @return array{kind: string, value: float|null, reason: string|null, numerator: int, denominator: int}
 */
function jaccardSimilarity(array $left, array $right): array
{
    $a = [];
    $b = [];
    foreach ($left as $unit) {
        if (! is_string($unit)) {
            throw new InvalidArgumentException('Expected two arrays of strings');
        }

        $a['s' . base64_encode($unit)] = true;
    }

    foreach ($right as $unit) {
        if (! is_string($unit)) {
            throw new InvalidArgumentException('Expected two arrays of strings');
        }

        $b['s' . base64_encode($unit)] = true;
    }

    $numerator = count(array_intersect_key($a, $b));
    $denominator = count($a + $b);

    return ['kind' => $denominator === 0 ? 'unavailable' : 'observed', 'value' => $denominator === 0 ? null : (float) ($numerator / $denominator), 'reason' => $denominator === 0 ? 'The union is empty' : null, 'numerator' => $numerator, 'denominator' => $denominator];
}

/**
 * @param list<string> $left
 * @param list<string> $right
 *
 * @return array{kind: string, value: float|null, reason: string|null, numerator: int, denominator: int}
 */
function jaccard_similarity(array $left, array $right): array
{
    return jaccardSimilarity($left, $right);
}
