<?php

declare(strict_types=1);

namespace Lipimala\Validation;

use InvalidArgumentException;

/**
 * @return array{kind: string, value: mixed, reason: null}
 */
function observed(mixed $value): array
{
    if ($value === null) {
        throw new InvalidArgumentException('An observed value cannot be null');
    }

    return ['kind' => 'observed', 'value' => $value, 'reason' => null];
}

/**
 * @return array{kind: string, value: null, reason: string|null}
 */
function notApplicable(?string $reason = null): array
{
    return ['kind' => 'N/A', 'value' => null, 'reason' => $reason];
}

/**
 * @return array{kind: string, value: null, reason: string|null}
 */
function not_applicable(?string $reason = null): array
{
    return notApplicable($reason);
}

/**
 * @return array{kind: string, value: null, reason: string|null}
 */
function unavailable(?string $reason = null): array
{
    return ['kind' => 'unavailable', 'value' => null, 'reason' => $reason];
}

/**
 * @return array{kind: string, value: null, reason: string|null}
 */
function uncertain(?string $reason = null): array
{
    return ['kind' => 'uncertain', 'value' => null, 'reason' => $reason];
}
