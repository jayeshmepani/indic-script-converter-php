<?php

declare(strict_types=1);

namespace Lipimala\Validation;

use InvalidArgumentException;

/**
 * Standardize against caller-supplied fixed reference statistics.
 */
function referenceZScore(mixed $value, mixed $mean, mixed $standardDeviation): array
{
    foreach ([$value, $mean, $standardDeviation] as $input) {
        if (! is_int($input) && ! is_float($input)) {
            throw new InvalidArgumentException('Inputs must be finite numbers');
        }
    }

    if (! is_finite($value) || ! is_finite($mean) || ! is_finite($standardDeviation)) {
        throw new InvalidArgumentException('Inputs must be finite numbers');
    }

    if ($standardDeviation < 0) {
        throw new InvalidArgumentException('Standard deviation must be nonnegative');
    }

    $result = [
        'kind' => 'unavailable', 'value' => null, 'reason' => null,
        'input' => $value, 'referenceMean' => $mean,
        'referenceStandardDeviation' => $standardDeviation,
    ];
    if ($standardDeviation == 0.0) {
        $result['reason'] = 'Reference standard deviation is zero';

        return $result;
    }

    $delta = $value - $mean;
    $score = is_finite($delta) ? $delta / $standardDeviation : $value / $standardDeviation - $mean / $standardDeviation;
    if (! is_finite($score)) {
        $result['reason'] = 'Result is outside the finite numeric range';

        return $result;
    }

    $result['kind'] = 'observed';
    $result['value'] = $score;

    return $result;
}

function reference_z_score(mixed $value, mixed $mean, mixed $standard_deviation): array
{
    return referenceZScore($value, $mean, $standard_deviation);
}
