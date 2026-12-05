<?php

declare(strict_types=1);

namespace Lipimala\Validation;

use InvalidArgumentException;

/**
 * Nominal Cohen's kappa over aligned, complete rating pairs.
 *
 * @param list<string|null> $raterA
 * @param list<string|null> $raterB
 *
 * @return array<string, mixed>
 */
function cohenKappa(array $raterA, array $raterB): array
{
    if (! array_is_list($raterA) || ! array_is_list($raterB) || count($raterA) !== count($raterB)) {
        throw new InvalidArgumentException('Expected two rating lists of equal length');
    }

    $indices = [];
    $labels = [];
    $countsA = [];
    $countsB = [];
    $cells = [];
    $evaluated = 0;
    $agreements = 0;
    foreach ($raterA as $i => $a) {
        $b = $raterB[$i];
        if (($a !== null && ! is_string($a)) || ($b !== null && ! is_string($b))) {
            throw new InvalidArgumentException('Ratings must be strings or null');
        }

        if ($a === null || $b === null) {
            continue;
        }

        foreach ([$a, $b] as $label) {
            // Prevent PHP from converting numeric string keys to integers.
            $key = ':' . $label;
            if (! isset($indices[$key])) {
                $indices[$key] = count($labels);
                $labels[] = $label;
                $countsA[] = 0;
                $countsB[] = 0;
            }
        }

        $row = $indices[':' . $a];
        $col = $indices[':' . $b];
        ++$countsA[$row];
        ++$countsB[$col];
        $key = $row . ':' . $col;
        $cells[$key] ??= ['row' => $row, 'column' => $col, 'count' => 0];
        ++$cells[$key]['count'];
        if ($a === $b) {
            ++$agreements;
        }

        ++$evaluated;
    }

    $observedAgreement = null;
    $expectedAgreement = null;
    $numerator = null;
    $denominator = null;
    $value = null;
    if ($evaluated > 0) {
        $observedAgreement = (float) $agreements / $evaluated;
        $expectedAgreement = 0.0;
        foreach ($countsA as $i => $count) {
            $expectedAgreement += ($count / $evaluated) * ($countsB[$i] / $evaluated);
        }

        $numerator = $observedAgreement - $expectedAgreement;
        $denominator = 1 - $expectedAgreement;
        if ($denominator !== 0.0) {
            $value = $numerator / $denominator;
        }
    }

    $reason = null;
    if ($evaluated === 0) {
        $reason = 'No complete rating pairs';
    } elseif ($value === null) {
        $reason = 'Expected agreement is one';
    }

    return [
        'kind' => $value === null ? 'unavailable' : 'observed',
        'value' => $value,
        'reason' => $reason,
        'unit' => 'item',
        'totalItems' => count($raterA),
        'evaluatedItems' => $evaluated,
        'excludedItems' => count($raterA) - $evaluated,
        'coverage' => $raterA === [] ? null : (float) $evaluated / count($raterA),
        'agreementCount' => $agreements,
        'observedAgreement' => $observedAgreement,
        'expectedAgreement' => $expectedAgreement,
        'numerator' => $numerator,
        'denominator' => $denominator,
        'labels' => $labels,
        'raterACounts' => $countsA,
        'raterBCounts' => $countsB,
        'confusion' => array_values($cells),
    ];
}

/**
 * @param list<string|null> $rater_a
 * @param list<string|null> $rater_b
 *
 * @return array<string, mixed>
 */
function cohen_kappa(array $rater_a, array $rater_b): array
{
    return cohenKappa($rater_a, $rater_b);
}

/**
 * Weighted ordinal kappa with linear or quadratic disagreement.
 *
 * @param list<string|null> $raterA
 * @param list<string|null> $raterB
 * @param list<string> $order
 *
 * @return array<string, mixed>
 */
function weightedCohenKappa(array $raterA, array $raterB, array $order, string $weighting): array
{
    if (! array_is_list($order) || count($order) < 2) {
        throw new InvalidArgumentException('Expected at least two distinct ordered string labels');
    }

    $ranks = [];
    foreach ($order as $i => $label) {
        if (! is_string($label) || isset($ranks[':' . $label])) {
            throw new InvalidArgumentException('Expected at least two distinct ordered string labels');
        }

        $ranks[':' . $label] = $i;
    }

    if ($weighting !== 'linear' && $weighting !== 'quadratic') {
        throw new InvalidArgumentException('Weighting must be linear or quadratic');
    }

    $nominal = cohenKappa($raterA, $raterB);
    $positions = [];
    foreach ($nominal['labels'] as $label) {
        $rank = $ranks[':' . $label] ?? null;
        if ($rank === null) {
            throw new InvalidArgumentException('Complete rating pairs must use declared labels');
        }

        $positions[] = $rank;
    }

    $n = $nominal['evaluatedItems'];
    $observed = null;
    $expected = null;
    $value = null;
    if ($n > 0) {
        $span = count($order) - 1;
        $penalty = static function (int $row, int $column) use ($positions, $span, $weighting): float {
            $distance = abs($positions[$row] - $positions[$column]) / $span;

            return $weighting === 'quadratic' ? $distance * $distance : $distance;
        };
        $observed = 0.0;
        foreach ($nominal['confusion'] as $cell) {
            $observed += ($cell['count'] / $n) * $penalty($cell['row'], $cell['column']);
        }

        $expected = 0.0;
        foreach ($nominal['raterACounts'] as $row => $countA) {
            foreach ($nominal['raterBCounts'] as $column => $countB) {
                $expected += (($countA / $n) * ($countB / $n)) * $penalty($row, $column);
            }
        }

        if ($expected > 0) {
            $value = 1 - $observed / $expected;
        }
    }

    $reason = null;
    if ($n === 0) {
        $reason = 'No complete rating pairs';
    } elseif ($value === null) {
        $reason = 'Expected weighted disagreement is zero';
    }

    return [
        'kind' => $value === null ? 'unavailable' : 'observed',
        'value' => $value,
        'reason' => $reason,
        'weighting' => $weighting,
        'categoryOrder' => $order,
        'observedDisagreement' => $observed,
        'expectedDisagreement' => $expected,
        'nominal' => $nominal,
    ];
}

/**
 * @param list<string|null> $rater_a
 * @param list<string|null> $rater_b
 * @param list<string> $order
 *
 * @return array<string, mixed>
 */
function weighted_cohen_kappa(array $rater_a, array $rater_b, array $order, string $weighting): array
{
    return weightedCohenKappa($rater_a, $rater_b, $order, $weighting);
}

/**
 * Fleiss' kappa from equally rated item-by-category count rows.
 *
 * @param list<list<int>> $counts
 *
 * @return array<string, mixed>
 */
function fleissKappa(array $counts): array
{
    if (! array_is_list($counts)) {
        throw new InvalidArgumentException('Expected a list of count rows');
    }

    $width = count($counts) > 0 && is_array($counts[0]) ? count($counts[0]) : 0;
    $ratings = null;
    foreach ($counts as $row) {
        if (! is_array($row) || ! array_is_list($row) || $width === 0 || count($row) !== $width) {
            throw new InvalidArgumentException('Count rows must have the same positive width');
        }

        $total = 0;
        foreach ($row as $count) {
            if (! is_int($count) || $count < 0 || $count > 9007199254740991) {
                throw new InvalidArgumentException('Counts must be nonnegative safe integers');
            }

            $total += $count;
            if ($total > 9007199254740991) {
                throw new InvalidArgumentException('Each item must have the same safe rating count of at least two');
            }
        }

        if ($total < 2 || ($ratings !== null && $total !== $ratings)) {
            throw new InvalidArgumentException('Each item must have the same safe rating count of at least two');
        }

        $ratings = $total;
    }

    $itemAgreements = [];
    $proportions = array_fill(0, $width, 0.0);
    $observed = null;
    $expected = null;
    $numerator = null;
    $denominator = null;
    $value = null;
    if (count($counts) > 0) {
        foreach ($counts as $row) {
            $agreement = 0.0;
            foreach ($row as $j => $count) {
                $proportion = $count / $ratings;
                $proportions[$j] += $proportion / count($counts);
                $agreement += $proportion * (($count - 1) / ($ratings - 1));
            }

            $itemAgreements[] = $agreement;
        }

        $observed = array_sum($itemAgreements) / count($counts);
        foreach ($counts[0] as $j => $count) {
            if ($count !== $ratings) { continue; }

            $constant = true;
            foreach ($counts as $row) { if ($row[$j] !== $ratings) { $constant = false; break; } }

            if ($constant) { $proportions = array_fill(0, $width, 0.0); $proportions[$j] = 1.0; break; }
        }

        $expected = 0.0;
        foreach ($proportions as $proportion) {
            $expected += $proportion * $proportion;
        }

        $numerator = $observed - $expected;
        $denominator = 1 - $expected;
        if ($denominator > 0) {
            $value = $numerator / $denominator;
        }
    }

    $reason = null;
    if (count($counts) === 0) {
        $reason = 'No rated items';
    } elseif ($value === null) {
        $reason = 'Expected agreement is one';
    }

    return [
        'kind' => $value === null ? 'unavailable' : 'observed', 'value' => $value,
        'reason' => $reason, 'unit' => 'item', 'itemCount' => count($counts),
        'categoryCount' => $width, 'ratingsPerItem' => $ratings, 'itemAgreements' => $itemAgreements,
        'categoryProportions' => $proportions, 'observedAgreement' => $observed,
        'expectedAgreement' => $expected, 'numerator' => $numerator, 'denominator' => $denominator,
    ];
}

/**
 * @param list<list<int>> $counts @return array<string, mixed>
 */
function fleiss_kappa(array $counts): array
{
    return fleissKappa($counts);
}

/**
 * Pearson correlation of average ranks for complete paired observations.
 *
 * @param list<float|int|null> $x
 * @param list<float|int|null> $y
 *
 * @return array<string, mixed>
 */
function spearmanRho(array $x, array $y): array
{
    if (! array_is_list($x) || ! array_is_list($y) || count($x) !== count($y)) {
        throw new InvalidArgumentException('Expected two observation lists of equal length');
    }

    foreach ([$x, $y] as $values) {
        foreach ($values as $item) {
            if ($item !== null && ((! is_int($item) && ! is_float($item)) || ! is_finite($item))) {
                throw new InvalidArgumentException('Observations must be finite numbers or null');
            }
        }
    }

    $pairs = [];
    foreach ($x as $i => $value) {
        if ($value !== null && $y[$i] !== null) {
            $pairs[] = [(float) $value, (float) $y[$i]];
        }
    }

    $ranks = static function (array $values): array {
        $order = array_keys($values);
        usort($order, static fn(int $a, int $b): int => $values[$a] <=> $values[$b]);
        $result = array_fill(0, count($order), 0.0);
        $start = 0;
        while ($start < count($order)) {
            $end = $start + 1;
            while ($end < count($order) && $values[$order[$end]] === $values[$order[$start]]) {
                ++$end;
            }

            $rank = (float) (($start + 1 + $end) / 2);
            for ($position = $start; $position < $end; ++$position) {
                $result[$order[$position]] = $rank;
            }

            $start = $end;
        }

        return $result;
    };
    $ranksX = $ranks(array_column($pairs, 0));
    $ranksY = $ranks(array_column($pairs, 1));
    $n = count($pairs);
    $mean = ($n + 1) / 2;
    $cross = 0.0;
    $varianceX = 0.0;
    $varianceY = 0.0;
    for ($i = 0; $i < $n; ++$i) {
        $dx = $ranksX[$i] - $mean;
        $dy = $ranksY[$i] - $mean;
        $cross += $dx * $dy;
        $varianceX += $dx * $dx;
        $varianceY += $dy * $dy;
    }

    $denominator = sqrt($varianceX) * sqrt($varianceY);
    $value = $n >= 2 && $denominator !== 0.0 ? max(-1.0, min(1.0, $cross / $denominator)) : null;
    $reason = null;
    if ($n < 2) {
        $reason = 'Fewer than two complete pairs';
    } elseif ($denominator === 0.0) {
        $reason = 'At least one rank sequence is constant';
    }

    return [
        'kind' => $value === null ? 'unavailable' : 'observed', 'value' => $value,
        'reason' => $reason, 'unit' => 'item', 'totalItems' => count($x), 'evaluatedItems' => $n,
        'excludedItems' => count($x) - $n, 'coverage' => count($x) ? $n / count($x) : null,
        'ranksX' => $ranksX, 'ranksY' => $ranksY, 'numerator' => $cross,
        'denominator' => $denominator, 'rankSquaredDeviationX' => $varianceX,
        'rankSquaredDeviationY' => $varianceY,
    ];
}

/**
 * @param list<float|int|null> $x @param list<float|int|null> $y @return array<string, mixed>
 */
function spearman_rho(array $x, array $y): array
{
    return spearmanRho($x, $y);
}

/**
 * Kendall tau-b over complete pairs using quadratic-time pair enumeration.
 *
 * @param list<float|int|null> $x
 * @param list<float|int|null> $y
 *
 * @return array<string, mixed>
 */
function kendallTauB(array $x, array $y): array
{
    $ranked = spearmanRho($x, $y);
    $n = $ranked['evaluatedItems'];
    if ($n * ($n - 1) / 2 > 9007199254740991) {
        throw new InvalidArgumentException('Pair count exceeds the safe integer range');
    }

    $concordant = 0;
    $discordant = 0;
    $tiesX = 0;
    $tiesY = 0;
    $tiesBoth = 0;
    for ($i = 0; $i < $n; ++$i) {
        for ($j = $i + 1; $j < $n; ++$j) {
            $a = $ranked['ranksX'][$i] <=> $ranked['ranksX'][$j];
            $b = $ranked['ranksY'][$i] <=> $ranked['ranksY'][$j];
            if ($a === 0 && $b === 0) { ++$tiesBoth; } elseif ($a === 0) { ++$tiesX; } elseif ($b === 0) { ++$tiesY; } elseif ($a === $b) { ++$concordant; } else { ++$discordant; }
        }
    }

    $numerator = $concordant - $discordant;
    $denominator = sqrt($concordant + $discordant + $tiesX) * sqrt($concordant + $discordant + $tiesY);
    $value = $denominator !== 0.0 ? max(-1.0, min(1.0, $numerator / $denominator)) : null;

    return [
        'kind' => $value === null ? 'unavailable' : 'observed', 'value' => $value,
        'reason' => $value === null ? 'Insufficient variation in paired observations' : null,
        'unit' => 'item pair', 'totalItems' => count($x), 'evaluatedItems' => $n,
        'excludedItems' => count($x) - $n, 'coverage' => count($x) ? $n / count($x) : null,
        'concordant' => $concordant, 'discordant' => $discordant, 'tiesXOnly' => $tiesX,
        'tiesYOnly' => $tiesY, 'tiesBoth' => $tiesBoth, 'numerator' => $numerator, 'denominator' => $denominator,
    ];
}

/**
 * @param list<float|int|null> $x @param list<float|int|null> $y @return array<string, mixed>
 */
function kendall_tau_b(array $x, array $y): array
{
    return kendallTauB($x, $y);
}

/**
 * Paired x-y differences with 1.96-sample-SD limits of agreement.
 *
 * @param list<float|int|null> $x
 * @param list<float|int|null> $y
 *
 * @return array<string, mixed>
 */
function blandAltman(array $x, array $y): array
{
    $validated = spearmanRho($x, $y);
    $n = $validated['evaluatedItems'];
    $points = [];
    $reason = null;
    foreach ($x as $i => $a) {
        if ($a === null || $y[$i] === null) { continue; }

        $a = (float) $a;
        $b = (float) $y[$i];
        $difference = $a - $b;
        $total = $a + $b;
        $mean = is_finite($total) ? $total / 2 : $a / 2 + $b / 2;
        if (! is_finite($difference) || ! is_finite($mean)) {
            $reason = 'Paired differences exceed the finite numeric range';
            break;
        }

        $points[] = ['mean' => $mean, 'difference' => $difference];
    }

    $bias = null;
    $sd = null;
    $lower = null;
    $upper = null;
    if ($reason === null && $n < 2) {
        $reason = 'Fewer than two complete pairs';
    } elseif ($reason === null) {
        $origin = $points[0]['difference'];
        $offsets = [];
        foreach ($points as $point) { $offsets[] = $point['difference'] - $origin; }

        foreach ($offsets as $offset) {
            if (! is_finite($offset)) {
                $origin = 0.0;
                $offsets = array_column($points, 'difference');
                break;
            }
        }

        $scale = 0.0;
        foreach ($offsets as $offset) { $scale = max($scale, abs($offset)); }

        if ($scale > 0) {
            $average = 0.0;
            foreach ($offsets as $offset) { $average += $offset / $scale / $n; }

            $squared = 0.0;
            foreach ($offsets as $offset) {
                $delta = $offset / $scale - $average;
                $squared += $delta * $delta;
            }

            $bias = $origin + $average * $scale;
            $sd = sqrt($squared / ($n - 1)) * $scale;
        } else {
            $bias = $origin;
            $sd = 0.0;
        }

        $lower = $bias - 1.96 * $sd;
        $upper = $bias + 1.96 * $sd;
        if (! is_finite($bias) || ! is_finite($sd) || ! is_finite($lower) || ! is_finite($upper)) {
            $reason = 'Agreement limits exceed the finite numeric range';
            $bias = null;
            $sd = null;
            $lower = null;
            $upper = null;
        }
    }

    return [
        'kind' => $reason === null ? 'observed' : 'unavailable',
        'value' => $reason === null ? ['bias' => $bias, 'sampleSD' => $sd, 'lowerLimit' => $lower, 'upperLimit' => $upper] : null,
        'reason' => $reason, 'unit' => 'paired measurement', 'totalItems' => count($x),
        'evaluatedItems' => $n, 'excludedItems' => count($x) - $n,
        'coverage' => count($x) ? $n / count($x) : null,
        'differenceConvention' => 'x-y', 'limitMultiplier' => 1.96,
        'points' => count($points) === $n ? $points : null,
    ];
}

/**
 * @param list<float|int|null> $x @param list<float|int|null> $y @return array<string, mixed>
 */
function bland_altman(array $x, array $y): array
{
    return blandAltman($x, $y);
}

/**
 * @param list<string|null> $values @return list<int|null>
 */
function exactIntegerOrder(array $values): array
{
    foreach ($values as $value) {
        if ($value !== null && (! is_string($value) || ! preg_match('/\\A(?:0|-?[1-9][0-9]*)\\z/', $value))) {
            throw new InvalidArgumentException('Expected canonical decimal integer strings or null');
        }
    }

    $ordered = array_values(array_unique(array_filter($values, fn(?string $v): bool => $v !== null)));
    usort($ordered, function ($a, $b): int {
        $an = str_starts_with($a, '-');
        $bn = str_starts_with($b, '-');
        if ($an !== $bn) { return $an ? -1 : 1; }

        $aa = $an ? substr($a, 1) : $a;
        $bb = $bn ? substr($b, 1) : $b;
        $order = strlen($aa) === strlen($bb) ? strcmp($aa, $bb) : strlen($aa) <=> strlen($bb);

        return $an ? -$order : $order;
    });
    $positions = [];
    foreach ($ordered as $i => $value) { $positions['v'.$value] = $i; }

    return array_map(fn(?string $v): ?int => $v === null ? null : $positions['v'.$v], $values);
}

/**
 * @param list<string|null> $x @param list<string|null> $y @return array<string, mixed>
 */
function spearmanExactIntegers(array $x, array $y): array
{
    return spearmanRho(exactIntegerOrder($x), exactIntegerOrder($y));
}

/**
 * @param list<string|null> $x @param list<string|null> $y @return array<string, mixed>
 */
function kendallExactIntegers(array $x, array $y): array
{
    return kendallTauB(exactIntegerOrder($x), exactIntegerOrder($y));
}

/**
 * @param list<string|null> $values @return list<string|null>
 */
function decimalIntegerStrings(array $values): array
{
    if (! array_is_list($values)) {
        throw new InvalidArgumentException('Expected a list of decimal strings or null');
    }

    $scale = 0;
    foreach ($values as $v) {
        if ($v !== null && (! is_string($v) || ! preg_match('/\A-?(?:0|[1-9][0-9]*)(?:\.[0-9]+)?\z/', $v))) {
            throw new InvalidArgumentException('Expected plain decimal strings or null');
        }

        if ($v !== null) {
            $parts = explode('.', $v, 2);
            $scale = max($scale, strlen($parts[1] ?? ''));
        }
    }

    return array_map(static function (?string $v) use ($scale): ?string {
        if ($v === null) {
            return null;
        }

        $negative = str_starts_with($v, '-');
        $parts = explode('.', $negative ? substr($v, 1) : $v, 2);
        $fraction = $parts[1] ?? '';
        $digits = ltrim($parts[0].$fraction.str_repeat('0', $scale - strlen($fraction)), '0');
        if ($digits === '') {
            $digits = '0';
        }

        return $negative && $digits !== '0' ? '-'.$digits : $digits;
    }, $values);
}

/**
 * @param list<string|null> $x @param list<string|null> $y @return array<string, mixed>
 */
function spearmanExactDecimals(array $x, array $y): array
{
    return spearmanExactIntegers(decimalIntegerStrings($x), decimalIntegerStrings($y));
}

/**
 * @param list<string|null> $x @param list<string|null> $y @return array<string, mixed>
 */
function kendallExactDecimals(array $x, array $y): array
{
    return kendallExactIntegers(decimalIntegerStrings($x), decimalIntegerStrings($y));
}

/**
 * Matched-pairs rank-biserial effect for safe integer differences.
 *
 * @param list<int> $differences
 *
 * @return array<string, mixed>
 */
function pairedRankBiserial(array $differences): array
{
    if (! array_is_list($differences)) {
        throw new InvalidArgumentException('Expected a list of integer differences');
    }

    $limit = min(PHP_INT_MAX, 9007199254740991);
    foreach ($differences as $x) { if (! is_int($x) || $x < -$limit || $x > $limit) {
        throw new InvalidArgumentException('Differences must be safe integers');
    } }

    $values = array_values(array_filter($differences, static fn(int $x): bool => $x !== 0));
    usort($values, static fn(int $a, int $b): int => abs($a) <=> abs($b));
    $n = count($values);
    if ($n > 94906265 || ($n > 0 && $n > intdiv($limit, $n + 1))) {
        throw new InvalidArgumentException('Doubled rank sum exceeds safe integer range');
    }

    $base = ['pairCount' => count($differences), 'nonzeroCount' => $n, 'zeroCount' => count($differences) - $n,
        'tiePolicy' => 'absolute-value midranks', 'zeroPolicy' => 'exclude'];
    if ($n === 0) {
        return $base + ['kind' => 'unavailable', 'value' => null, 'reason' => 'No nonzero differences',
            'positiveRankSumTimesTwo' => 0, 'negativeRankSumTimesTwo' => 0, 'numerator' => 0, 'denominator' => 0, 'tiedGroups' => 0];
    }

    $pos = 0;
    $neg = 0;
    $ties = 0;
    $i = 0;
    while ($i < $n) {
        $j = $i + 1;
        while ($j < $n && abs($values[$j]) === abs($values[$i])) { $j++; }

        $rank2 = $i + 1 + $j;
        if ($j - $i > 1) {
            $ties++;
        }

        for ($k = $i;$k < $j;$k++) { if ($values[$k] > 0) { $pos += $rank2; } else { $neg += $rank2; } }

        $i = $j;
    }

    $numerator = $pos - $neg;
    $denominator = $pos + $neg;

    return $base + ['kind' => 'observed', 'value' => (float) ($numerator / $denominator), 'reason' => null,
        'positiveRankSumTimesTwo' => $pos, 'negativeRankSumTimesTwo' => $neg, 'numerator' => $numerator,
        'denominator' => $denominator, 'tiedGroups' => $ties];
}

/**
 * @param list<int> $differences @return array<string, mixed>
 */
function paired_rank_biserial(array $differences): array
{
    return pairedRankBiserial($differences);
}

/**
 * Cliff's delta for two independent samples of safe integer observations.
 *
 * @param list<int> $first
 * @param list<int> $second
 *
 * @return array<string, mixed>
 */
function cliffsDelta(array $first, array $second): array
{
    if (! array_is_list($first) || ! array_is_list($second)) {
        throw new InvalidArgumentException('Expected two lists of integer observations');
    }

    $limit = min(PHP_INT_MAX, 9007199254740991);
    foreach ([$first, $second] as $sample) { foreach ($sample as $x) { if (! is_int($x) || $x < -$limit || $x > $limit) {
        throw new InvalidArgumentException('Observations must be safe integers');
    } } }

    $n = count($first);
    $m = count($second);
    if ($m > 0 && $n > intdiv($limit,$m)) {
        throw new InvalidArgumentException('Pair count exceeds safe integer range');
    }

    $base = ['firstCount' => $n, 'secondCount' => $m, 'orientation' => 'first compared with second'];
    if ($n === 0 || $m === 0) {
        return $base + ['kind' => 'unavailable', 'value' => null, 'reason' => 'An independent sample is empty', 'wins' => 0, 'losses' => 0, 'ties' => 0, 'numerator' => 0, 'denominator' => 0];
    }

    $sorted = $second;
    sort($sorted,SORT_NUMERIC);
    $wins = 0;
    $losses = 0;
    $ties = 0;
    foreach ($first as $x) {
        $bound = static function (bool $upper) use ($sorted,$m,$x): int {
            $low = 0;
            $high = $m;
            while ($low < $high) {
                $mid = $low + intdiv($high - $low,2);
                if ($sorted[$mid] < $x || ($upper && $sorted[$mid] === $x)) { $low = $mid + 1; } else { $high = $mid; }
            }

            return $low;
        };
        $low = $bound(false);
        $high = $bound(true);
        $wins += $low;
        $ties += $high - $low;
        $losses += $m - $high;
    }

    $numerator = $wins - $losses;
    $denominator = $n * $m;

    return $base + ['kind' => 'observed', 'value' => (float) ($numerator / $denominator), 'reason' => null,
        'wins' => $wins, 'losses' => $losses, 'ties' => $ties, 'numerator' => $numerator, 'denominator' => $denominator];
}

/**
 * @param list<int> $first @param list<int> $second @return array<string, mixed>
 */
function cliffs_delta(array $first, array $second): array
{
    return cliffsDelta($first,$second);
}
