<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

/**
 * @param list<string> $tokens
 *
 * @return array<string, mixed>
 */
function honoreR(array $tokens): array
{
    $counts = [];
    foreach ($tokens as $token) {
        if (! is_string($token)) {
            throw new InvalidArgumentException('Expected an array of strings');
        }

        $key = 's' . base64_encode($token);
        $counts[$key] = ($counts[$key] ?? 0) + 1;
    }

    $n = count($tokens);
    $v = count($counts);
    $v1 = count(array_filter($counts, static fn(int $count): bool => $count === 1));
    $valid = $v > 0 && $v1 < $v;

    return [
        'kind' => $valid ? 'observed' : 'unavailable',
        'value' => $valid ? 100 * log($n) / (1 - $v1 / $v) : null,
        'reason' => $valid ? null : 'At least one repeated type required',
        'tokenCount' => $n,
        'typeCount' => $v,
        'hapaxCount' => $v1,
        'unit' => 'caller-supplied tokens',
    ];
}

/**
 * @param list<string> $tokens
 *
 * @return array<string, mixed>
 */
function honore_r(array $tokens): array
{
    return honoreR($tokens);
}
