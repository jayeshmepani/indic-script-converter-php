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

/**
 * Conditional entropy H(Y|X) for rectangular joint counts.
 */
function conditionalEntropy(array $counts): array
{
    if (!array_is_list($counts)) { throw new InvalidArgumentException('Counts must be a rectangular list of rows'); }

    foreach ($counts as $row) { if (!is_array($row) || !array_is_list($row)) { throw new InvalidArgumentException('Counts must be a rectangular list of rows'); } }

    $width = $counts !== [] ? count($counts[0]) : 0; $total = 0; $rowTotals = []; $limit = min(PHP_INT_MAX,9007199254740991);
    foreach ($counts as $row) {
        if (count($row) !== $width) { throw new InvalidArgumentException('Counts must be rectangular'); }

        $sum = 0;
        foreach ($row as $n) {
            if (!is_int($n) || $n < 0 || $n > $limit - $total) { throw new InvalidArgumentException('Counts must be nonnegative safe integers with a safe total'); }

            $total += $n; $sum += $n;
        }

        $rowTotals[] = $sum;
    }

    $value = null;
    if ($total) {
        $value = 0.0;
        foreach ($counts as $i => $row) { foreach ($row as $n) { if ($n) { $value -= ($n / $total) * log($n / $rowTotals[$i],2); } } }
    }

    return ['kind' => $total ? 'observed' : 'unavailable', 'value' => $value, 'reason' => $total ? null : 'Joint sample is empty', 'totalCount' => $total, 'rowTotals' => $rowTotals, 'unit' => 'bits', 'smoothing' => 'none'];
}

/**
 * Surprisal and perplexity from caller-supplied conditional probabilities.
 */
function surprisalPerplexity(array $probabilities): array
{
    if (!array_is_list($probabilities)) { throw new InvalidArgumentException('Probabilities must be a list'); }

    foreach ($probabilities as $p) {
        if ((!is_float($p) && !is_int($p)) || !is_finite((float) $p) || $p < 0 || $p > 1) { throw new InvalidArgumentException('Probabilities must be finite numbers in [0, 1]'); }
    }

    $values = []; $zeros = 0;
    foreach ($probabilities as $p) { if ($p == 0) { $values[] = null; ++$zeros; } else { $values[] = -log($p, 2); } }

    $count = count($probabilities); $value = null; $reason = $count ? null : 'No conditional probabilities supplied';
    if ($zeros) { $reason = 'Zero probability implies infinite perplexity'; } elseif ($count) {
        $sum = 0.0; foreach ($probabilities as $p) { $sum -= log($p) / $count; }

        $value = exp($sum);
        if (!is_finite($value)) { $value = null; $reason = 'Perplexity exceeds the finite numeric range'; }
    }

    return ['kind' => $value === null ? 'unavailable' : 'observed', 'value' => $value, 'reason' => $reason, 'surprisalBits' => $values, 'count' => $count, 'zeroProbabilityCount' => $zeros, 'probabilities' => $probabilities];
}

/**
 * First-order transition entropy from a square state-by-state count matrix.
 */
function transitionEntropy(array $counts): array
{
    $report = conditionalEntropy($counts);
    foreach ($counts as $row) { if (count($row) !== count($counts)) { throw new InvalidArgumentException('Transition-count matrix must be square'); } }

    $total = $report['totalCount']; $rows = $report['rowTotals']; $starts = []; $probabilities = [];
    foreach ($rows as $i => $rowTotal) {
        $starts[] = $total ? $rowTotal / $total : null;
        $values = [];
        foreach ($counts[$i] as $n) { $values[] = $rowTotal ? $n / $rowTotal : null; }

        $probabilities[] = $values;
    }

    return ['kind' => $report['kind'], 'value' => $report['value'], 'reason' => $total ? null : 'No transitions supplied',
        'totalCount' => $total, 'rowTotals' => $rows, 'counts' => $counts, 'startProportions' => $starts, 'transitionProbabilities' => $probabilities,
        'unit' => 'bits per transition', 'smoothing' => 'none'];
}
