<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

/** Exact signed determinant, converted to float only after subtraction.
 * Base-1,000 limbs keep intermediate arithmetic within native integer range.
 *
 * @internal
 */
function g2DeterminantFloat(int $a, int $b, int $c, int $d): float
{
    $base = 1000;
    $digits = static function (int $n) use ($base): array {
        $out = [];
        do { $out[] = $n % $base; $n = intdiv($n, $base); } while ($n > 0);

        return $out;
    };
    $product = static function (int $x, int $y) use ($base, $digits): array {
        $left = $digits($x); $right = $digits($y);
        $out = array_fill(0, count($left) + count($right) + 1, 0);
        foreach ($left as $i => $u) { foreach ($right as $j => $v) { $out[$i + $j] += $u * $v; } }

        for ($i = 0; $i < count($out) - 1; ++$i) {
            $out[$i + 1] += intdiv($out[$i], $base); $out[$i] %= $base;
        }

        while (count($out) > 1 && end($out) === 0) { array_pop($out); }

        return $out;
    };
    $x = $product($a, $d); $y = $product($b, $c);
    $compare = count($x) <=> count($y);
    if ($compare === 0) {
        for ($i = count($x) - 1; $i >= 0; --$i) {
            if ($x[$i] !== $y[$i]) { $compare = $x[$i] <=> $y[$i]; break; }
        }
    }

    if ($compare === 0) { return 0.0; }

    if ($compare < 0) { [$x, $y] = [$y, $x]; }

    $borrow = 0; $difference = [];
    foreach ($x as $i => $v) {
        $digit = $v - ($y[$i] ?? 0) - $borrow;
        if ($digit < 0) { $digit += $base; $borrow = 1; } else { $borrow = 0; }

        $difference[] = $digit;
    }

    $value = 0.0;
    for ($i = count($difference) - 1; $i >= 0; --$i) { $value = $value * $base + $difference[$i]; }

    return $compare < 0 ? -$value : $value;
}

/**
 * Unsmoothed likelihood-ratio statistic for a bounded 2x2 table.
 */
function likelihoodRatioG2(mixed $a, mixed $b, mixed $c, mixed $d): array
{
    $limit = min(PHP_INT_MAX, 9007199254740991); $cells = [$a, $b, $c, $d];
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

    $det = g2DeterminantFloat($a, $b, $c, $d); $sum = 0.0;
    foreach ($cells as $i => $obs) {
        $row = $rows[intdiv($i,2)]; $col = $cols[$i % 2];
        if (! $row || ! $col) { continue; }

        $e = (float) $row * $col / $total;
        if (! $obs) { $sum += $e; continue; }

        $z = ($i === 0 || $i === 3 ? $det : -$det) / ((float) $row * $col);
        if ($z <= -1) {
            $ratio = $obs / $e; $h = $ratio * log($ratio) - $ratio + 1;
        } elseif (abs($z) < 0.01) {
            $h = 0.0; $power = $z * $z;
            for ($k = 2; $k <= 12; ++$k) { $h += ($k % 2 === 0 ? 1 : -1) * $power / ($k * ($k - 1)); $power *= $z; }
        } else { $h = (1 + $z) * log1p($z) - $z; }

        $sum += $e * $h;
    }

    $result['value'] = 2 * $sum;

    return $result;
}
