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
