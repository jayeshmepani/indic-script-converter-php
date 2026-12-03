<?php

declare(strict_types=1);

namespace Lipimala\Phonology;

use InvalidArgumentException;

use function Lipimala\Validation\candidateDecision;

/** Weighted phone edit cost and deterministic traceback. Missing substitutions
 * are forbidden; zero cost does not itself certify a linguistic license.
 */
function weightedPhoneEditDistance(array $source, array $target, mixed $insertionCost, mixed $deletionCost, array $substitutions, mixed $threshold): array
{
    if (! array_is_list($source) || ! array_is_list($target) || ! array_is_list($substitutions)) {
        throw new InvalidArgumentException('Phone sequences and substitutions must be lists');
    }

    foreach ([...$source, ...$target] as $v) {
        if (! is_string($v) || $v === '') { throw new InvalidArgumentException('Phones must be nonempty strings'); }
    }

    $validCost = static fn($v): bool => (is_int($v) || is_float($v)) && is_finite($v) && $v >= 0;
    foreach ([$insertionCost, $deletionCost, $threshold] as $v) {
        if (! $validCost($v)) { throw new InvalidArgumentException('Costs and threshold must be finite and nonnegative'); }
    }

    $weights = [];
    foreach ($substitutions as $row) {
        if (! is_array($row) || ! array_is_list($row) || count($row) !== 3 || ! is_string($row[0]) || $row[0] === '' || ! is_string($row[1]) || $row[1] === '' || ! $validCost($row[2])) {
            throw new InvalidArgumentException('Invalid substitution triple');
        }

        $a = ':'.$row[0]; $b = ':'.$row[1];
        if ($row[0] === $row[1] || isset($weights[$a][$b])) { throw new InvalidArgumentException('Duplicate or identical substitution pair'); }

        $weights[$a][$b] = (float) $row[2];
    }

    $insertionCost = (float) $insertionCost; $deletionCost = (float) $deletionCost; $threshold = (float) $threshold;
    $n = count($source); $m = count($target);
    $dp = array_fill(0, $n + 1, array_fill(0, $m + 1, INF));
    $back = array_fill(0, $n + 1, array_fill(0, $m + 1, null));
    $dp[0][0] = 0.0;
    for ($i = 0; $i <= $n; ++$i) {
        for ($j = 0; $j <= $m; ++$j) {
            if ($i === 0 && $j === 0) { continue; }

            $choices = [];
            if ($i && $j) {
                $a = $source[$i - 1]; $b = $target[$j - 1];
                $cost = $a === $b ? 0.0 : ($weights[':'.$a][':'.$b] ?? null);
                if ($cost !== null) { $choices[] = [$dp[$i - 1][$j - 1] + $cost, $a === $b ? 'match' : 'substitute', $i - 1, $j - 1, $cost]; }
            }

            if ($i) { $choices[] = [$dp[$i - 1][$j] + $deletionCost, 'delete', $i - 1, $j, $deletionCost]; }

            if ($j) { $choices[] = [$dp[$i][$j - 1] + $insertionCost, 'insert', $i, $j - 1, $insertionCost]; }

            $selected = $choices[0];
            foreach (array_slice($choices, 1) as $choice) { if ($choice[0] < $selected[0]) { $selected = $choice; } }

            $dp[$i][$j] = $selected[0]; $back[$i][$j] = array_slice($selected, 1);
        }
    }

    $total = $dp[$n][$m];
    $result = ['kind' => is_finite($total) ? 'observed' : 'unavailable', 'cost' => null, 'normalizedCost' => null,
        'threshold' => $threshold, 'withinThreshold' => null, 'zeroCost' => null, 'trace' => null, 'normalizationLength' => max($n, $m), 'reason' => null];
    if (! is_finite($total)) { $result['reason'] = 'Edit cost exceeds the finite numeric range';

        return $result; }

    $trace = []; $i = $n; $j = $m;
    while ($i || $j) {
        [$operation, $pi, $pj, $cost] = $back[$i][$j];
        $trace[] = ['operation' => $operation, 'sourceIndex' => $operation === 'insert' ? null : $pi,
            'targetIndex' => $operation === 'delete' ? null : $pj, 'cost' => $cost];
        $i = $pi; $j = $pj;
    }

    $result['cost'] = $total; $result['normalizedCost'] = $n || $m ? $total / max($n, $m) : null;
    $result['withinThreshold'] = $total <= $threshold; $result['zeroCost'] = $total == 0.0; $result['trace'] = array_reverse($trace);

    return $result;
}

/**
 * Candidate completeness and template licensing are caller assertions.
 */
function comparePhoneCandidates(array $candidates, array $templates, mixed $insertionCost, mixed $deletionCost, array $substitutions, mixed $threshold): array
{
    if (! array_is_list($candidates) || ! array_is_list($templates)) { throw new InvalidArgumentException('Candidates and templates must be lists'); }

    weightedPhoneEditDistance([], [], $insertionCost, $deletionCost, $substitutions, $threshold);
    foreach ([...$candidates, ...$templates] as $seq) {
        if (! is_array($seq) || ! array_is_list($seq)) { throw new InvalidArgumentException('Phone sequences must be lists'); }

        foreach ($seq as $p) { if (! is_string($p) || $p === '') { throw new InvalidArgumentException('Phones must be nonempty strings'); } }
    }

    if (! $candidates || ! $templates) { return ['kind' => 'unavailable', 'reason' => 'Candidates and licensed templates are required', 'candidates' => [], 'decision' => null]; }

    $results = [];
    foreach ($candidates as $candidate) {
        $best = null;
        foreach ($templates as $index => $template) {
            $result = weightedPhoneEditDistance($candidate, $template, $insertionCost, $deletionCost, $substitutions, $threshold);
            if ($result['kind'] === 'observed' && ($best === null || $result['cost'] < $best['result']['cost'])) { $best = ['templateIndex' => $index, 'result' => $result]; }
        }

        if ($best === null) { return ['kind' => 'unavailable', 'reason' => 'No finite edit cost for a candidate', 'candidates' => $results, 'decision' => null]; }

        $results[] = $best;
    }

    $costs = array_map(static fn(array $r) => $r['result']['cost'], $results);

    return ['kind' => 'observed', 'reason' => null, 'candidates' => $results, 'decision' => candidateDecision($costs)];
}
