<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

use function Lipimala\inspectUnicodeScalars;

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
 * Mutual information I(X;Y) = H(Y) - H(Y|X) for joint counts.
 */
function mutualInformation(array $counts): array
{
    $report = conditionalEntropy($counts);
    $total = $report['totalCount'];
    $columns = array_fill(0, $counts === [] ? 0 : count($counts[0]), 0);
    foreach ($counts as $row) { foreach ($row as $i => $n) { $columns[$i] += $n; } }

    $entropy = null;
    if ($total) { $entropy = 0.0; foreach ($columns as $n) { if ($n) { $entropy -= ($n / $total) * log($n / $total, 2); } } }

    return ['kind' => $report['kind'], 'value' => $total ? $entropy - $report['value'] : null, 'reason' => $report['reason'], 'totalCount' => $total, 'rowTotals' => $report['rowTotals'], 'columnTotals' => $columns, 'entropyY' => $entropy, 'conditionalEntropyYGivenX' => $report['value'], 'unit' => 'bits', 'smoothing' => 'none'];
}

/**
 * Jensen–Shannon divergence of two empirical distributions, in bits.
 */
function jensenShannonDivergence(array $pCounts, array $qCounts): array
{
    $report = conditionalEntropy([$pCounts, $qCounts]);
    [$pTotal, $qTotal] = $report['rowTotals'];
    $hp = null;
    $hq = null;
    $hm = null;
    $value = null;
    if ($pTotal && $qTotal) {
        $p = array_map(static fn(int $n): float => $n / $pTotal, $pCounts);
        $q = array_map(static fn(int $n): float => $n / $qTotal, $qCounts);
        $entropy = static function (array $values): float { $sum = 0.0; foreach ($values as $x) { if ($x > 0) { $sum -= $x * log($x, 2); } }

            return $sum; };
        $hp = $entropy($p); $hq = $entropy($q);
        $mixture = []; foreach ($p as $i => $x) { $mixture[] = ($x + $q[$i]) / 2; }

        $hm = $entropy($mixture); $value = $hm - ($hp + $hq) / 2;
    }

    return ['kind' => $value === null ? 'unavailable' : 'observed', 'reason' => $value === null ? 'Both samples require positive evidence' : null, 'value' => $value, 'pCounts' => $pCounts, 'qCounts' => $qCounts, 'pTotal' => $pTotal, 'qTotal' => $qTotal, 'entropyP' => $hp, 'entropyQ' => $hq, 'entropyMixture' => $hm, 'unit' => 'bits', 'smoothing' => 'none'];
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

/**
 * Count directed adjacent transitions in a caller-supplied state sequence.
 */
function transitionEntropyFromStates(array $units): array
{
    if (!array_is_list($units)) { throw new InvalidArgumentException('Expected a list of strings'); }

    foreach ($units as $u) {
        if (!is_string($u)) { throw new InvalidArgumentException('Expected a list of strings'); }

        if (inspectUnicodeScalars($u)['scalarStatus'] !== 'observed') { throw new InvalidArgumentException('States must contain valid Unicode scalars'); }
    }

    $total = max(0,count($units) - 1);
    if ($total > min(PHP_INT_MAX,9007199254740991)) { throw new InvalidArgumentException('Transition count exceeds the safe integer limit'); }

    $ids = [];$states = [];$edges = [];$previous = null;
    foreach ($units as $unit) {
        $key = ':'.base64_encode($unit);
        if (!array_key_exists($key,$ids)) { $ids[$key] = count($states);$states[] = ['id' => count($states), 'unit' => $unit, 'outgoingCount' => 0]; }

        $current = $ids[$key];
        if ($previous !== null) {
            ++$states[$previous]['outgoingCount'];$edgeKey = $previous.':'.$current;
            $edges[$edgeKey] ??= ['source' => $previous, 'target' => $current, 'count' => 0];

            ++$edges[$edgeKey]['count'];
        }

        $previous = $current;
    }

    $value = $total ? 0.0 : null;$outputEdges = [];
    foreach ($edges as $edge) {
        $probability = (float) ($edge['count'] / $states[$edge['source']]['outgoingCount']);
        $outputEdges[] = $edge + ['probability' => $probability];
        $value -= ($edge['count'] / $total) * log($probability,2);
    }

    foreach ($states as &$state) { $state['startProportion'] = $total ? (float) ($state['outgoingCount'] / $total) : null; } unset($state);

    return ['kind' => $total ? 'observed' : 'unavailable', 'value' => $value, 'reason' => $total ? null : 'No transitions supplied',
        'unitCount' => count($units), 'totalCount' => $total, 'states' => $states, 'edges' => $outputEdges, 'unit' => 'bits per transition', 'smoothing' => 'none'];
}

/**
 * Additive smoothing of caller-supplied nonnegative cue weights.
 */
function smoothedDistribution(array $weights, mixed $alpha): array
{
    if (!array_is_list($weights)) { throw new InvalidArgumentException('Weights must be a list'); }

    foreach ([...$weights, $alpha] as $x) { if ((!is_int($x) && !is_float($x)) || !is_finite((float) $x) || $x < 0) { throw new InvalidArgumentException('Weights and alpha must be finite nonnegative numbers'); } }

    $evidenceScale = 0.0;foreach ($weights as $x){$evidenceScale = max($evidenceScale,$x);}

    $evidenceSum = 0.0;if ($evidenceScale){foreach ($weights as $x){$evidenceSum += $x / $evidenceScale;}}

    $scale = max($evidenceScale,$alpha);$probabilities = array_fill(0,count($weights),null);$underflow = [];
    $denominator = null;$reason = $evidenceScale ? null : 'No cue evidence';
    if ($evidenceScale){$nums = [];foreach ($weights as $x){$adjusted = (float) $x + (float) $alpha;$nums[] = is_finite($adjusted) ? $adjusted / $scale : $x / $scale + $alpha / $scale;}$denominator = array_sum($nums);
        foreach ($nums as $i => $num){$p = $num / $denominator;if ($p == 0 && ($weights[$i] > 0 || $alpha > 0)){$underflow[] = $i;} else {$probabilities[$i] = (float) $p;}}

        if ($underflow !== []){$reason = 'Positive probabilities underflow binary64';}}

    return ['kind' => $reason === null ? 'observed' : 'unavailable', 'reason' => $reason, 'probabilities' => $probabilities, 'underflowIndices' => $underflow, 'weights' => $weights, 'alpha' => $alpha, 'classCount' => count($weights), 'evidenceScale' => $evidenceScale, 'scaledEvidenceTotal' => $evidenceSum, 'normalizationScale' => $scale, 'scaledDenominator' => $denominator, 'unit' => 'probability'];
}
