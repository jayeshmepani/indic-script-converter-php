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

/**
 * Scale to [0, 1] against a fixed reference range, clipping held-out values.
 */
function referenceMinMax(mixed $value, mixed $minimum, mixed $maximum): array
{
    foreach ([$value, $minimum, $maximum] as $input) {
        if ((! is_int($input) && ! is_float($input)) || ! is_finite($input)) {
            throw new InvalidArgumentException('Inputs must be finite numbers');
        }
    }

    $x = (float) $value;
    $lo = (float) $minimum;
    $hi = (float) $maximum;
    if ($hi < $lo) {
        throw new InvalidArgumentException('Reference maximum must be at least the minimum');
    }

    $clipped = max($lo, min($x, $hi));
    $scale = is_finite($hi - $lo) ? 1 : 2;
    $numerator = $clipped / $scale - $lo / $scale;
    $denominator = $hi / $scale - $lo / $scale;

    return [
        'kind' => $denominator > 0 ? 'observed' : 'unavailable',
        'value' => $denominator > 0 ? $numerator / $denominator : null,
        'reason' => $denominator > 0 ? null : 'Reference range is zero',
        'input' => $x,
        'referenceMinimum' => $lo,
        'referenceMaximum' => $hi,
        'clipped' => $denominator > 0 ? $clipped !== $x : null,
        'numerator' => $numerator,
        'denominator' => $denominator,
        'differenceScale' => $scale,
    ];
}

function reference_min_max(mixed $value, mixed $minimum, mixed $maximum): array
{
    return referenceMinMax($value, $minimum, $maximum);
}
