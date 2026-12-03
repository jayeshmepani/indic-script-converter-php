<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

/**
 * Unsmoothed likelihood-ratio statistic for a bounded 2x2 table.
 */
function likelihoodRatioG2(mixed $a, mixed $b, mixed $c, mixed $d): array
{
    $limit = 67108863; $cells = [$a, $b, $c, $d];
    foreach ($cells as $x) {
        if (! is_int($x) || $x < 0 || $x > $limit) { throw new InvalidArgumentException('Counts must be nonnegative integers within the supported limit'); }
    }

    $total = array_sum($cells);
    if ($total > $limit) { throw new InvalidArgumentException('Table total exceeds the supported limit'); }

    $rows = [$a + $b, $c + $d]; $cols = [$a + $c, $b + $d];
    $expected = $total ? array_map(static fn(int $r): array => array_map(static fn(int $v): float|int => $r * $v / $total, $cols), $rows) : null;
    $result = ['kind' => $total ? 'observed' : 'unavailable', 'value' => null, 'reason' => $total ? null : 'Empty table',
        'observed' => [[$a, $b], [$c, $d]], 'expected' => $expected, 'rowTotals' => $rows, 'columnTotals' => $cols,
        'totalCount' => $total, 'degenerate' => (bool) ($total && (in_array(0,$rows,true) || in_array(0,$cols,true))), 'maxTotal' => $limit];
    if (! $total) { return $result; }

    $det = $a * $d - $b * $c; $sum = 0.0;
    foreach ($cells as $i => $obs) {
        $row = $rows[intdiv($i,2)]; $col = $cols[$i % 2];
        if (! $row || ! $col) { continue; }

        $e = $row * $col / $total;
        if (! $obs) { $sum += $e; continue; }

        $z = ($i === 0 || $i === 3 ? $det : -$det) / ($row * $col);
        if (abs($z) < 0.01) {
            $h = 0.0; $power = $z * $z;
            for ($k = 2; $k <= 12; ++$k) { $h += ($k % 2 === 0 ? 1 : -1) * $power / ($k * ($k - 1)); $power *= $z; }
        } else { $h = (1 + $z) * log1p($z) - $z; }

        $sum += $e * $h;
    }

    $result['value'] = 2 * $sum;

    return $result;
}
