<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

/**
 * Unsmoothed PMI in bits for a caller-declared common event sample.
 */
function pointwiseMutualInformation(int $joint, int $xCount, int $yCount, int $total): array
{
    foreach ([$joint, $xCount, $yCount, $total] as $n) {
        if ($n < 0 || $n > 9007199254740991) {
            throw new InvalidArgumentException('Counts must be safe nonnegative integers');
        }
    }

    if ($xCount > $total || $yCount > $total || $joint > min($xCount, $yCount) || $joint < $xCount - ($total - $yCount)) {
        throw new InvalidArgumentException('Counts do not describe a valid joint event table');
    }

    $value = $joint === 0 ? null : (log($joint / $xCount) - log($yCount / $total)) / log(2);

    return ['kind' => $joint === 0 ? 'unavailable' : 'observed', 'value' => $value,
        'reason' => $joint === 0 ? 'PMI is not finite without positive joint count' : null,
        'jointCount' => $joint, 'xCount' => $xCount, 'yCount' => $yCount, 'totalCount' => $total, 'unit' => 'bits', 'smoothing' => 'none'];
}
