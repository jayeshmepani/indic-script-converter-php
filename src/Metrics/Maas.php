<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

/**
 * @param list<string> $tokens
 *
 * @return array<string, mixed>
 */
function maasASquared(array $tokens): array
{
    $types = [];
    foreach ($tokens as $token) {
        if (! is_string($token)) {
            throw new InvalidArgumentException('Expected an array of strings');
        }

        $types['s' . base64_encode($token)] = true;
    }

    $n = count($tokens);
    $v = count($types);
    $valid = $n > 1;
    $logN = $valid ? log($n) : 0.0;

    return [
        'kind' => $valid ? 'observed' : 'unavailable',
        'value' => $valid ? ($logN - log($v)) / ($logN * $logN) : null,
        'reason' => $valid ? null : 'At least two tokens required',
        'tokenCount' => $n,
        'typeCount' => $v,
        'unit' => 'caller-supplied tokens',
    ];
}

/**
 * @param list<string> $tokens
 *
 * @return array<string, mixed>
 */
function maas_a_squared(array $tokens): array
{
    return maasASquared($tokens);
}
