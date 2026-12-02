<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

/**
 * @param list<string> $tokens
 *
 * @return array<string, mixed>
 */
function mtld(array $tokens): array
{
    foreach ($tokens as $token) {
        if (! is_string($token)) {
            throw new InvalidArgumentException('Expected an array of strings');
        }
    }

    $factors = static function (array $sequence): array {
        $types = [];
        $size = 0;
        $complete = 0;
        foreach ($sequence as $token) {
            $types['s' . base64_encode($token)] = true;
            $size++;
            if (25 * count($types) <= 18 * $size) {
                $complete++;
                $size = 0;
                $types = [];
            }
        }

        $partial = $size > 0 ? (1 - count($types) / $size) / 0.28 : 0.0;

        return [$complete, $partial];
    };
    [$fc, $fp] = $factors($tokens);
    [$rc, $rp] = $factors(array_reverse($tokens));
    $ff = $fc + $fp;
    $rf = $rc + $rp;
    $valid = $ff > 0 && $rf > 0;
    $fv = $valid ? count($tokens) / $ff : null;
    $rv = $valid ? count($tokens) / $rf : null;

    return [
        'kind' => $valid ? 'observed' : 'unavailable',
        'value' => $valid ? ($fv + $rv) / 2 : null,
        'reason' => $valid ? null : 'No factors observed',
        'tokenCount' => count($tokens),
        'threshold' => 0.72,
        'forwardCompleteFactors' => $fc,
        'forwardPartialFactor' => $fp,
        'reverseCompleteFactors' => $rc,
        'reversePartialFactor' => $rp,
        'forwardValue' => $fv,
        'reverseValue' => $rv,
        'unit' => 'caller-supplied tokens',
    ];
}
