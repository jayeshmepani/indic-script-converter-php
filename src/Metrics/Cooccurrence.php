<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

use function Lipimala\inspectUnicodeScalars;

/**
 * Count unordered position pairs with 0 < j-i <= window.
 */
function cooccurrenceGraph(array $units, mixed $window): array
{
    if (! array_is_list($units)) { throw new InvalidArgumentException('Expected a list of strings'); }

    foreach ($units as $u) {
        if (! is_string($u)) { throw new InvalidArgumentException('Expected a list of strings'); }

        if (inspectUnicodeScalars($u)['scalarStatus'] !== 'observed') { throw new InvalidArgumentException('Tokens must contain valid Unicode scalars'); }
    }

    if (! is_int($window) || $window <= 0 || $window > 9007199254740991) { throw new InvalidArgumentException('Window must be a positive safe integer'); }

    $nodeIds = []; $nodes = []; $ids = [];
    foreach ($units as $token) {
        $key = ':'.base64_encode($token);
        if (! array_key_exists($key, $nodeIds)) { $nodeIds[$key] = count($nodes); $nodes[] = ['id' => count($nodes), 'unit' => $token, 'count' => 0]; }

        $index = $nodeIds[$key]; ++$nodes[$index]['count']; $ids[] = $index;
    }

    $edgeIds = []; $edges = []; $total = 0; $n = count($ids);
    for ($i = 0; $i < $n; ++$i) {
        for ($j = $i + 1; $j < min($n, $i + $window + 1); ++$j) {
            $low = min($ids[$i], $ids[$j]); $high = max($ids[$i], $ids[$j]); $key = $low.':'.$high;
            if ($total === min(PHP_INT_MAX, 9007199254740991)) { throw new InvalidArgumentException('Pair count exceeds the safe integer limit'); }

            if (! array_key_exists($key, $edgeIds)) { $edgeIds[$key] = count($edges); $edges[] = ['source' => $low, 'target' => $high, 'count' => 0]; }

            ++$edges[$edgeIds[$key]]['count']; ++$total;
        }
    }

    return ['kind' => 'observed', 'unit' => 'caller-supplied string', 'directed' => false,
        'window' => $window, 'tokenCount' => $n, 'totalPairs' => $total, 'nodes' => $nodes, 'edges' => $edges];
}

/**
 * Undirected degree and count-weighted degree; self-loops contribute twice.
 */
function cooccurrenceDegrees(array $units, mixed $window): array
{
    $graph = cooccurrenceGraph($units, $window);
    $nodes = array_map(static fn(array $node): array => ['id' => $node['id'], 'degree' => 0, 'weightedDegree' => 0], $graph['nodes']);
    $limit = min(PHP_INT_MAX, 9007199254740991);
    foreach ($graph['edges'] as $edge) {
        foreach ([$edge['source'], $edge['target']] as $index) {
            if ($nodes[$index]['degree'] === $limit || $nodes[$index]['weightedDegree'] > $limit - $edge['count']) {
                throw new InvalidArgumentException('Degree exceeds the safe integer limit');
            }

            ++$nodes[$index]['degree']; $nodes[$index]['weightedDegree'] += $edge['count'];
        }
    }

    return ['kind' => 'observed', 'graph' => $graph, 'nodes' => $nodes, 'selfLoopContribution' => 2];
}

/**
 * Unweighted local clustering over distinct neighbors, excluding self-loops.
 */
function cooccurrenceClustering(array $units, mixed $window): array
{
    $graph = cooccurrenceGraph($units, $window);
    $neighbors = array_fill(0, count($graph['nodes']), []);
    foreach ($graph['edges'] as $edge) {
        $a = $edge['source']; $b = $edge['target'];
        if ($a !== $b) { $neighbors[$a][$b] = true; $neighbors[$b][$a] = true; }
    }

    $nodes = []; $limit = min(PHP_INT_MAX,9007199254740991);
    foreach ($neighbors as $id => $set) {
        $list = array_keys($set); $degree = count($list);
        $left = $degree % 2 === 0 ? intdiv($degree,2) : $degree;
        $right = $degree % 2 === 0 ? $degree - 1 : intdiv($degree - 1,2);
        if ($degree >= 2 && $left > intdiv($limit,$right)) { throw new InvalidArgumentException('Neighbor-pair count exceeds the safe integer limit'); }

        $possible = $degree >= 2 ? $left * $right : 0; $closed = 0;
        for ($i = 0;$i < $degree;++$i) { for ($j = $i + 1;$j < $degree;++$j) { if (isset($neighbors[$list[$i]][$list[$j]])) { ++$closed; } } }

        $nodes[] = ['id' => $id, 'kind' => $possible ? 'observed' : 'unavailable', 'value' => $possible ? $closed / $possible : null,
            'reason' => $possible ? null : 'Fewer than two distinct neighbors', 'neighborCount' => $degree, 'closedPairs' => $closed, 'possiblePairs' => $possible];
    }

    return ['kind' => 'observed', 'graph' => $graph, 'nodes' => $nodes, 'weighting' => 'unweighted', 'selfLoops' => 'excluded'];
}

/**
 * PMI over both orientations of each position pair; self-loops are doubled.
 */
function cooccurrencePmi(array $units, mixed $window): array
{
    $report = cooccurrenceDegrees($units,$window); $graph = $report['graph']; $pairs = $graph['totalPairs'];
    if ($pairs > intdiv(min(PHP_INT_MAX,9007199254740991),2)) { throw new InvalidArgumentException('Oriented pair count exceeds the safe integer limit'); }

    $total = 2 * $pairs; $edges = [];
    foreach ($graph['edges'] as $edge) {
        $a = $edge['source']; $b = $edge['target']; $count = $edge['count']; $joint = $count * ($a === $b ? 2 : 1);
        $pmi = pointwiseMutualInformation($joint,$report['nodes'][$a]['weightedDegree'],$report['nodes'][$b]['weightedDegree'],$total);
        $edges[] = ['source' => $a, 'target' => $b, 'pairCount' => $count, 'pmi' => $pmi];
    }

    return ['kind' => $total ? 'observed' : 'unavailable', 'reason' => $total ? null : 'No co-occurrence pairs',
        'graph' => $graph, 'sampleCount' => $total, 'orientation' => 'both directions', 'edges' => $edges];
}

/**
 * Count-weighted undirected modularity for an explicit node partition.
 */
function cooccurrenceModularity(array $units, mixed $window, array $labels): array
{
    $report = cooccurrenceDegrees($units,$window);$graph = $report['graph'];
    if (!array_is_list($labels) || count($labels) !== count($graph['nodes'])) { throw new InvalidArgumentException('One community label is required for each node'); }

    foreach ($labels as $label) { if (!is_int($label) || $label < 0 || $label > 9007199254740991) { throw new InvalidArgumentException('Community labels must be nonnegative safe integers'); } }

    $m = $graph['totalPairs'];$limit = min(PHP_INT_MAX,9007199254740991);
    if ($m > intdiv($limit,2)) { throw new InvalidArgumentException('Twice the graph weight exceeds the safe integer limit'); }

    $groups = [];$indices = [];
    foreach ($labels as $i => $label) {
        $key = ':'.$label;
        if (!array_key_exists($key,$indices)) { $indices[$key] = count($groups);$groups[] = ['label' => $label, 'nodeCount' => 0, 'internalWeight' => 0, 'weightedDegree' => 0, 'contribution' => null]; }

        $index = $indices[$key];++$groups[$index]['nodeCount'];$groups[$index]['weightedDegree'] += $report['nodes'][$i]['weightedDegree'];
    }

    foreach ($graph['edges'] as $edge) {
        if ($labels[$edge['source']] === $labels[$edge['target']]) { $index = $indices[':'.$labels[$edge['source']]];$groups[$index]['internalWeight'] += $edge['count']; }
    }

    $value = null;
    if ($m) { $value = 0.0;foreach ($groups as &$group) { $fraction = $group['weightedDegree'] / (2 * $m);$term = $group['internalWeight'] / $m - $fraction * $fraction;$group['contribution'] = $term;$value += $term; } unset($group); }

    return ['kind' => $m ? 'observed' : 'unavailable', 'value' => $value, 'reason' => $m ? null : 'Graph has no edge weight',
        'graph' => $graph, 'totalEdgeWeight' => $m, 'communities' => $groups, 'selfLoopDegreeContribution' => 2];
}

/**
 * Deterministic one-level positive modularity moves; aggregation is excluded.
 */
function weightedLocalMove(int $n, array $edges, int $m, int $maxPasses): array
{
    $labels = $n ? range(0,$n - 1) : [];
    $degrees = array_fill(0,$n,0);
    foreach ($edges as $edge) { $degrees[$edge['source']] += $edge['count']; $degrees[$edge['target']] += $edge['count']; }

    $volumes = $degrees;$adjacency = array_fill(0,$n,[]);
    foreach ($edges as $edge) {
        $a = $edge['source'];$b = $edge['target'];$w = $edge['count'];
        if ($a !== $b) { $adjacency[$a][] = [$b, $w];$adjacency[$b][] = [$a, $w]; }
    }

    $passes = 0;$moves = 0;$converged = $m === 0;
    while ($m && $passes < $maxPasses) {
        $moved = false;
        for ($node = 0;$node < $n;++$node) {
            $source = $labels[$node];$weights = [];
            foreach ($adjacency[$node] as [$neighbor,$weight]) { $target = $labels[$neighbor];$weights[$target] = ($weights[$target] ?? 0) + $weight; }

            $own = $weights[$source] ?? 0;$best = $source;$bestGain = 0;$candidates = array_keys($weights);sort($candidates,SORT_NUMERIC);
            foreach ($candidates as $target) {
                if ($target === $source) { continue; }

                $gain = 2 * $m * ($weights[$target] - $own) - $degrees[$node] * ($volumes[$target] - $volumes[$source] + $degrees[$node]);
                if ($gain > $bestGain) { $best = $target;$bestGain = $gain; }
            }

            if ($best !== $source) {
                if ($moves === min(PHP_INT_MAX,9007199254740991)) { throw new InvalidArgumentException('Move count exceeds the safe integer limit'); }

                $labels[$node] = $best;$volumes[$source] -= $degrees[$node];$volumes[$best] += $degrees[$node];++$moves;$moved = true;
            }
        }

        ++$passes;
        if (!$moved) { $converged = true;break; }
    }

    return [$labels, $passes, $moves, $converged];
}

function cooccurrenceLocalMove(array $units, mixed $window, mixed $maxPasses): array
{
    if (!is_int($maxPasses) || $maxPasses <= 0 || $maxPasses > 9007199254740991) { throw new InvalidArgumentException('max_passes must be a positive safe integer'); }

    $report = cooccurrenceDegrees($units,$window);$graph = $report['graph'];$m = $graph['totalPairs'];
    $limit = PHP_INT_SIZE >= 8 ? 33554431 : 16383;
    if ($m > $limit) { throw new InvalidArgumentException('Graph edge weight exceeds the exact-gain limit'); }

    $n = count($graph['nodes']);
    $initial = $m ? cooccurrenceModularity($units,$window,range(0,$n - 1))['value'] : null;
    [$labels,$passes,$moves,$converged] = weightedLocalMove($n,$graph['edges'],$m,$maxPasses);

    $final = $m ? cooccurrenceModularity($units,$window,$labels)['value'] : null;

    return ['kind' => $m ? 'observed' : 'unavailable', 'reason' => $m ? null : 'Graph has no edge weight', 'graph' => $graph, 'partition' => $labels,
        'passes' => $passes, 'moveCount' => $moves, 'converged' => $converged, 'maxPasses' => $maxPasses, 'initialModularity' => $initial,
        'finalModularity' => $final, 'maxTotalEdgeWeight' => $limit, 'phase' => 'local move only'];
}

/**
 * Contract a supplied partition; edge weights and loops are retained.
 */
function cooccurrenceAggregate(array $units, mixed $window, array $labels): array
{
    $scored = cooccurrenceModularity($units,$window,$labels);$graph = $scored['graph'];
    $mapping = [];$nodes = [];$nodeToAggregate = [];
    foreach ($labels as $original => $label) {
        $key = ':'.$label;
        if (!array_key_exists($key,$mapping)) { $mapping[$key] = count($nodes);$nodes[] = ['id' => count($nodes), 'label' => $label, 'memberNodeIds' => [], 'tokenCount' => 0]; }

        $index = $mapping[$key];$nodeToAggregate[] = $index;$nodes[$index]['memberNodeIds'][] = $original;$nodes[$index]['tokenCount'] += $graph['nodes'][$original]['count'];
    }

    $edgeIds = [];$edges = [];
    foreach ($graph['edges'] as $edge) {
        $a = $nodeToAggregate[$edge['source']];$b = $nodeToAggregate[$edge['target']];$low = min($a,$b);$high = max($a,$b);$key = $low.':'.$high;
        if (!array_key_exists($key,$edgeIds)) { $edgeIds[$key] = count($edges);$edges[] = ['source' => $low, 'target' => $high, 'count' => 0]; }

        $edges[$edgeIds[$key]]['count'] += $edge['count'];
    }

    return ['kind' => 'observed', 'graph' => $graph, 'nodes' => $nodes, 'edges' => $edges, 'nodeToAggregate' => $nodeToAggregate,
        'totalPairs' => $graph['totalPairs'], 'partitionModularity' => $scored['value'], 'directed' => false];
}

function cooccurrenceLouvain(array $units, mixed $window, mixed $maxPasses, mixed $maxLevels): array
{
    foreach ([$maxPasses, $maxLevels] as $limitValue) {
        if (!is_int($limitValue) || $limitValue <= 0 || $limitValue > 9007199254740991) { throw new InvalidArgumentException('Limits must be positive safe integers'); }
    }

    $graph = cooccurrenceGraph($units,$window); $m = $graph['totalPairs'];
    $limit = PHP_INT_SIZE >= 8 ? 33554431 : 16383;
    if ($m > $limit) { throw new InvalidArgumentException('Graph edge weight exceeds the exact-gain limit'); }

    $n = count($graph['nodes']); $partition = $n ? range(0,$n - 1) : []; $edges = $graph['edges'];
    $initial = $m ? cooccurrenceModularity($units,$window,$partition)['value'] : null;
    $levels = []; $converged = !$m;
    for ($level = 0; $m && $level < $maxLevels; ++$level) {
        [$labels,$passes,$moves,$done] = weightedLocalMove($n,$edges,$m,$maxPasses);
        $ids = []; $mapping = [];
        foreach ($labels as $label) { if (!array_key_exists($label,$ids)) { $ids[$label] = count($ids); } $mapping[] = $ids[$label]; }

        $groups = count($ids);
        $levels[] = ['nodeCount' => $n, 'edgeCount' => count($edges), 'passes' => $passes, 'moveCount' => $moves, 'converged' => $done, 'communityCount' => $groups, 'nodeToCommunity' => $mapping];
        $partition = array_map(static fn(int $i): int => $mapping[$i], $partition);
        if (!$done) { break; }

        if ($groups === $n) { $converged = true; break; }

        $merged = [];
        foreach ($edges as $edge) {
            $a = min($mapping[$edge['source']],$mapping[$edge['target']]); $b = max($mapping[$edge['source']],$mapping[$edge['target']]); $key = $a.','.$b;
            $merged[$key] ??= ['source' => $a, 'target' => $b, 'count' => 0];

            $merged[$key]['count'] += $edge['count'];
        }

        $edges = array_values($merged); $n = $groups;
    }

    $final = $m ? cooccurrenceModularity($units,$window,$partition)['value'] : null;

    return ['kind' => $m ? 'observed' : 'unavailable', 'reason' => $m ? null : 'Graph has no edge weight', 'graph' => $graph, 'partition' => $partition, 'levels' => $levels, 'converged' => $converged,
        'maxPasses' => $maxPasses, 'maxLevels' => $maxLevels, 'initialModularity' => $initial, 'finalModularity' => $final, 'maxTotalEdgeWeight' => $limit, 'phase' => 'multilevel'];
}
