<?php

declare(strict_types=1);

namespace Lipimala\Validation;

use InvalidArgumentException;

/**
 * Weight caller-supplied [0, 1] utilities at 70% applicable weight coverage.
 *
 * @param list<array<string, mixed>> $features
 * @param list<string> $mandatoryConstraints
 *
 * @return array<string, mixed>
 */
function aggregateFeatureUtilities(array $features, array $mandatoryConstraints = []): array
{
    $kinds = ['observed', 'N/A', 'unavailable', 'uncertain'];
    if (! array_is_list($features) || ! array_is_list($mandatoryConstraints)) {
        throw new InvalidArgumentException('Expected lists of features and mandatory constraint states');
    }

    $blocked = [];
    foreach ($mandatoryConstraints as $i => $kind) {
        if (! in_array($kind, $kinds, true)) {
            throw new InvalidArgumentException('Unknown mandatory constraint state');
        }

        if ($kind !== 'observed') {
            $blocked[] = $i;
        }
    }

    $applicable = [];
    $total = 0.0;
    $largest = 0.0;
    foreach ($features as $feature) {
        if (! is_array($feature) || ! array_key_exists('kind', $feature)
            || ! array_key_exists('weight', $feature) || ! array_key_exists('value', $feature)) {
            throw new InvalidArgumentException('Features require kind, weight and value');
        }

        ['kind' => $kind, 'weight' => $weight, 'value' => $value] = $feature;
        if (! in_array($kind, $kinds, true)) {
            throw new InvalidArgumentException('Unknown feature state');
        }

        if ((! is_int($weight) && ! is_float($weight)) || ! is_finite($weight) || $weight < 0) {
            throw new InvalidArgumentException('Weights must be finite nonnegative numbers');
        }

        if ($kind === 'observed') {
            if ((! is_int($value) && ! is_float($value)) || ! is_finite($value) || $value < 0 || $value > 1) {
                throw new InvalidArgumentException('Observed utilities must be numbers in [0, 1]');
            }
        } elseif ($value !== null) {
            throw new InvalidArgumentException('Missing utilities must have a null value');
        }

        if ($kind !== 'N/A') {
            $applicable[] = [(float) $weight, $value];
            $total += $weight;
            $largest = max($largest, (float) $weight);
        }
    }

    $scale = $largest > 0 && (! is_finite($total) || $largest < PHP_FLOAT_MIN) ? $largest : 1.0;
    $applicableWeight = 0.0;
    $observedWeight = 0.0;
    $numerator = 0.0;
    foreach ($applicable as [$weight, $value]) {
        $weight /= $scale;
        $applicableWeight += $weight;
        if ($value !== null) {
            $observedWeight += $weight;
            $numerator += $weight * $value;
        }
    }

    $coverage = $applicableWeight > 0 ? $observedWeight / $applicableWeight : null;
    $reason = null;
    if ($blocked !== []) {
        $reason = 'Mandatory constraints could not be evaluated';
    } elseif ($coverage === null) {
        $reason = 'No positive applicable weight';
    } elseif ($coverage < 0.7) {
        $reason = 'Observed weight coverage is below 70%';
    }

    return [
        'kind' => $reason === null ? 'observed' : 'unavailable',
        'value' => $reason === null ? $numerator / $observedWeight : null,
        'reason' => $reason,
        'coverage' => $coverage,
        'numerator' => $numerator,
        'observedWeight' => $observedWeight,
        'applicableWeight' => $applicableWeight,
        'weightScale' => $scale,
        'unevaluatedMandatoryIndices' => $blocked,
    ];
}

/**
 * @param list<array<string, mixed>> $features
 * @param list<string> $mandatory_constraints
 *
 * @return array<string, mixed>
 */
function aggregate_feature_utilities(array $features, array $mandatory_constraints = []): array
{
    return aggregateFeatureUtilities($features, $mandatory_constraints);
}
