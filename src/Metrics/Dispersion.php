<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

use function Lipimala\inspectTokenStatistics;

/**
 * @param list<int> $lengths
 *
 * @return array<string, mixed>
 */
function lengthDispersion(array $lengths): array
{
    foreach ($lengths as $x) {
        if (! is_int($x) || $x < 0 || $x > 9007199254740991) { throw new InvalidArgumentException('Lengths must be nonnegative safe integers'); }
    }

    $lengths = array_values($lengths);
    $n = count($lengths);
    if ($n === 0) { return ['kind' => 'unavailable', 'reason' => 'No lengths', 'count' => 0, 'mean' => null, 'median' => null, 'variance' => null, 'standardDeviation' => null, 'coefficientOfVariation' => null, 'histogramEntropyBits' => null, 'cvReason' => 'No lengths']; }

    $origin = (float) $lengths[0];
    $total = 0.0;
    foreach ($lengths as $x) { $total += (float) $x - $origin; }

    $offset = $total / $n;
    $mean = $origin + $offset;
    $ordered = $lengths;
    sort($ordered, SORT_NUMERIC);
    $middle = intdiv($n, 2);
    $median = $n % 2 ? (float) $ordered[$middle] : $ordered[$middle - 1] / 2 + $ordered[$middle] / 2;
    $squares = 0.0;
    foreach ($lengths as $x) { $delta = (float) $x - $origin - $offset; $squares += $delta * $delta; }

    $variance = $squares / $n;
    $sd = sqrt($variance);

    return ['kind' => 'observed', 'reason' => null, 'count' => $n, 'mean' => (float) $mean, 'median' => (float) $median, 'variance' => (float) $variance, 'standardDeviation' => $sd, 'coefficientOfVariation' => $mean == 0 ? null : $sd / $mean, 'histogramEntropyBits' => inspectTokenStatistics(array_map(strval(...), $lengths))['entropyBits'], 'cvReason' => $mean == 0 ? 'Mean is zero' : null];
}

/**
 * @param list<int> $lengths
 *
 * @return array<string, mixed>
 */
function length_dispersion(array $lengths): array
{
    return lengthDispersion($lengths);
}
