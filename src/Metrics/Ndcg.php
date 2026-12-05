<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

/**
 * @param list<int|null> $judgments
 *
 * @return array<string, mixed>
 */
function ndcgAtK(array $judgments, int $k): array
{
    if (! array_is_list($judgments)) {
        throw new InvalidArgumentException('Expected a list of judgments');
    }

    foreach ($judgments as $x) {
        if ($x !== null && (! is_int($x) || $x < 0 || $x > 52)) {
            throw new InvalidArgumentException('Expected integer grades from 0 to 52 or null');
        }
    }

    if ($k <= 0 || $k > 9007199254740991) {
        throw new InvalidArgumentException('k must be a positive safe integer');
    }

    $judged = count(array_filter($judgments, static fn(?int $x): bool => $x !== null));
    $reason = count($judgments) < $k ? 'Fewer than k ranked items' : ($judged < count($judgments) ? 'Missing relevance judgments in reference pool' : null);
    $dcg = null;
    $idealDcg = null;
    if ($reason === null) {
        $score = static function (array $values) use ($k): float {
            $sum = 0.0;
            for ($rank = 0; $rank < $k; $rank++) {
                $sum += (2 ** $values[$rank] - 1) / log($rank + 2, 2);
            }

            return $sum;
        };
        $dcg = $score($judgments);
        $ideal = $judgments;
        rsort($ideal, SORT_NUMERIC);
        $idealDcg = $score($ideal);
        if ($idealDcg == 0) {
            $reason = 'Ideal discounted gain is zero';
        }
    }

    return [
        'kind' => $reason === null ? 'observed' : 'unavailable',
        'value' => $reason === null ? $dcg / $idealDcg : null,
        'reason' => $reason,
        'dcg' => $dcg,
        'idealDcg' => $idealDcg,
        'k' => $k,
        'poolSize' => count($judgments),
        'judgedCount' => $judged,
        'gain' => '2^grade-1',
        'discount' => 'log2(rank+1)',
        'unit' => 'ranked item',
    ];
}

/**
 * @param list<int|null> $judgments
 *
 * @return array<string, mixed>
 */
function ndcg_at_k(array $judgments, int $k): array
{
    return ndcgAtK($judgments, $k);
}
