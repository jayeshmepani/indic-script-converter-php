<?php

declare(strict_types=1);

namespace Lipimala;

use InvalidArgumentException;

require_once __DIR__ . '/Unicode.php';
require_once __DIR__ . '/GraphemeData.php';

/**
 * @param list<array{int, int, string}> $ranges
 */
function graphemeProperty(int $value, array $ranges): ?string
{
    $low = 0;
    $high = count($ranges);
    while ($low < $high) {
        $middle = intdiv($low + $high, 2);
        if ($ranges[$middle][0] <= $value) {
            $low = $middle + 1;
        } else {
            $high = $middle;
        }
    }

    return $low > 0 && $value <= $ranges[$low - 1][1] ? $ranges[$low - 1][2] : null;
}

/**
 * @param list<int> $scalars
 *
 * @return list<int>
 */
function graphemeBoundaries(array $scalars): array
{
    if ($scalars === []) { return [0]; }

    static $properties = null;
    $properties ??= json_decode(GRAPHEME_DATA, true, 512, JSON_THROW_ON_ERROR);
    $props = [];
    $indic = [];
    $pict = [];
    foreach ($scalars as $value) {
        $props[] = graphemeProperty($value, $properties['gcb']) ?? 'Other';
        $indic[] = graphemeProperty($value, $properties['incb']);
        $pict[] = graphemeProperty($value, $properties['ep']) !== null;
    }

    $boundaries = [0];
    $regionalRun = $props[0] === 'Regional_Indicator' ? 1 : 0;
    $length = count($scalars);
    for ($i = 1; $i < $length; ++$i) {
        $left = $props[$i - 1];
        $right = $props[$i];
        $join = false;
        if ($left === 'CR' && $right === 'LF') {
            $join = true;
        } elseif (in_array($left, ['Control', 'CR', 'LF'], true) || in_array($right, ['Control', 'CR', 'LF'], true)) {
            $join = false;
        } elseif ($left === 'L' && in_array($right, ['L', 'V', 'LV', 'LVT'], true)) {
            $join = true;
        } elseif (in_array($left, ['LV', 'V'], true) && in_array($right, ['V', 'T'], true)) {
            $join = true;
        } elseif (in_array($left, ['LVT', 'T'], true) && $right === 'T') {
            $join = true;
        } elseif (in_array($right, ['Extend', 'ZWJ', 'SpacingMark'], true) || $left === 'Prepend') {
            $join = true;
        } elseif ($indic[$i] === 'Consonant') {
            $j = $i - 1;
            while ($j >= 0 && $indic[$j] === 'Extend') { --$j; }

            $join = $j >= 0 && $indic[$j] === 'Linker';
        }

        if (! $join && $pict[$i] && $left === 'ZWJ') {
            $j = $i - 2;
            while ($j >= 0 && $props[$j] === 'Extend') { --$j; }

            $join = $j >= 0 && $pict[$j];
        }

        if (! $join && $left === 'Regional_Indicator' && $right === 'Regional_Indicator') {
            $join = $regionalRun % 2 === 1;
        }

        if (! $join) { $boundaries[] = $i; }

        $regionalRun = $right === 'Regional_Indicator' ? $regionalRun + 1 : 0;
    }

    $boundaries[] = $length;

    return $boundaries;
}

/**
 * @return array{original: string, scalarStatus: string, scalarCount: int|null, scalars: list<int>|null}
 */
function inspectUnicodeScalars(string $text): array
{
    try {
        $scalars = Unicode::codePoints($text);
    } catch (InvalidArgumentException) {
        return ['original' => $text, 'scalarStatus' => 'unavailable', 'scalarCount' => null, 'scalars' => null];
    }

    foreach ($scalars as $value) {
        if ($value >= 0xD800 && $value <= 0xDFFF) {
            return ['original' => $text, 'scalarStatus' => 'unavailable', 'scalarCount' => null, 'scalars' => null];
        }
    }

    return ['original' => $text, 'scalarStatus' => 'observed', 'scalarCount' => count($scalars), 'scalars' => $scalars];
}

/**
 * @return array{original: string, scalarStatus: string, scalarCount: int|null, scalars: list<int>|null}
 */
function inspect_unicode_scalars(string $text): array
{
    return inspectUnicodeScalars($text);
}

/**
 * Count original Unicode scalars in first-appearance order.
 */
function inspectScalarFrequencies(string $text): array
{
    $scalars = inspectUnicodeScalars($text)['scalars'];
    if ($scalars === null) { return ['original' => $text, 'status' => 'unavailable', 'scalarCount' => null, 'frequencies' => null]; }

    $counts = [];
    foreach ($scalars as $scalar) { $counts[$scalar] = ($counts[$scalar] ?? 0) + 1; }

    $frequencies = [];
    foreach ($counts as $scalar => $count) { $frequencies[] = ['scalar' => $scalar, 'count' => $count]; }

    return ['original' => $text, 'status' => 'observed', 'scalarCount' => count($scalars), 'frequencies' => $frequencies];
}

function inspect_scalar_frequencies(string $text): array
{
    return inspectScalarFrequencies($text);
}

/**
 * Count U+000A-separated fields, preserving the final empty field.
 */
function inspectLfLines(string $text): array
{
    $scalars = inspectUnicodeScalars($text)['scalars'];
    if ($scalars === null) { return ['original' => $text, 'status' => 'unavailable', 'lineCount' => null, 'lfCount' => null, 'separator' => 'U+000A']; }

    $lfCount = 0;
    foreach ($scalars as $scalar) { if ($scalar === 10) { ++$lfCount; } }

    return ['original' => $text, 'status' => 'observed', 'lineCount' => $lfCount + 1, 'lfCount' => $lfCount, 'separator' => 'U+000A'];
}

function inspect_lf_lines(string $text): array
{
    return inspectLfLines($text);
}

/**
 * @return array{original: string, status: string, count: int|null, boundaries: list<int>|null, clusters: list<string>|null}
 */
function inspectGraphemes(string $text): array
{
    $scalars = inspectUnicodeScalars($text)['scalars'];
    if ($scalars === null) {
        return ['original' => $text, 'status' => 'unavailable', 'count' => null, 'boundaries' => null, 'clusters' => null];
    }

    $boundaries = graphemeBoundaries($scalars);
    $clusters = [];
    $counter = count($boundaries);
    for ($i = 0; $i + 1 < $counter; ++$i) {
        $clusters[] = Unicode::fromCodePoints(array_slice($scalars, $boundaries[$i], $boundaries[$i + 1] - $boundaries[$i]));
    }

    return ['original' => $text, 'status' => 'observed', 'count' => count($clusters), 'boundaries' => $boundaries, 'clusters' => $clusters];
}

/**
 * @return array{original: string, status: string, count: int|null, boundaries: list<int>|null, clusters: list<string>|null}
 */
function inspect_graphemes(string $text): array
{
    return inspectGraphemes($text);
}

/**
 * Count original extended grapheme clusters in first-appearance order.
 */
function inspectGraphemeFrequencies(string $text): array
{
    $clusters = inspectGraphemes($text)['clusters'];
    if ($clusters === null) { return ['original' => $text, 'status' => 'unavailable', 'graphemeCount' => null, 'frequencies' => null]; }

    $indices = []; $frequencies = [];
    foreach ($clusters as $cluster) {
        $key = 'x'.bin2hex($cluster);
        if (!array_key_exists($key, $indices)) {
            $indices[$key] = count($frequencies);
            $frequencies[] = ['grapheme' => $cluster, 'count' => 0];
        }

        ++$frequencies[$indices[$key]]['count'];
    }

    return ['original' => $text, 'status' => 'observed', 'graphemeCount' => count($clusters), 'frequencies' => $frequencies];
}

function inspect_grapheme_frequencies(string $text): array
{
    return inspectGraphemeFrequencies($text);
}

/**
 * Fixed-order binary64 logarithm for probabilities in (0, 1].
 */
function deterministicLog2(float $probability): float
{
    if ($probability <= 0 || $probability > 1 || is_nan($probability)) {
        throw new InvalidArgumentException('Probability must be in (0, 1]');
    }

    $x = $probability;
    $exponent = 0;
    while ($x < 1) {
        $x *= 2;
        --$exponent;
    }

    $y = ($x - 1) / ($x + 1);
    $square = $y * $y;
    $term = $y;
    $series = 0.0;
    for ($i = 0; $i < 32; ++$i) {
        $series += $term / (2 * $i + 1);
        $term *= $square;
    }

    return $exponent + (2 * $series) * 1.4426950408889634;
}

/**
 * @param list<string> $tokens
 *
 * @return array<string, mixed>
 */
function inspectTokenStatistics(array $tokens): array
{
    $frequencies = [];
    foreach ($tokens as $token) {
        if (! is_string($token)) { throw new InvalidArgumentException('Expected an array of strings'); }

        $key = base64_encode($token);
        $frequencies[$key] = ($frequencies[$key] ?? 0) + 1;
    }

    $original = array_values($tokens);
    $tokenCount = count($original);
    $typeCount = count($frequencies);
    if ($tokenCount === 0) {
        return ['original' => $original, 'tokenCount' => 0, 'typeCount' => 0, 'status' => 'unavailable', 'typeTokenRatio' => null, 'entropyBits' => null, 'hapaxCount' => 0, 'dislegomenaCount' => 0, 'hapaxTypeRatio' => null, 'hapaxTokenRatio' => null, 'dislegomenaTypeRatio' => null, 'yuleK' => null, 'simpsonConcentration' => null, 'simpsonDiversity' => null];
    }

    $entropy = 0.0;
    $hapaxCount = 0;
    $dislegomenaCount = 0;
    $frequencySquares = 0;
    foreach ($frequencies as $frequency) {
        $probability = $frequency / $tokenCount;
        $entropy -= $probability * deterministicLog2($probability);
        if ($frequency === 1) { ++$hapaxCount; }

        if ($frequency === 2) { ++$dislegomenaCount; }

        $frequencySquares += $frequency * $frequency;
    }

    $concentration = $tokenCount > 1 ? (float) (($frequencySquares - $tokenCount) / ($tokenCount * ($tokenCount - 1))) : null;

    return ['original' => $original, 'tokenCount' => $tokenCount, 'typeCount' => $typeCount, 'status' => 'observed', 'typeTokenRatio' => (float) ($typeCount / $tokenCount), 'entropyBits' => $entropy, 'hapaxCount' => $hapaxCount, 'dislegomenaCount' => $dislegomenaCount, 'hapaxTypeRatio' => (float) ($hapaxCount / $typeCount), 'hapaxTokenRatio' => (float) ($hapaxCount / $tokenCount), 'dislegomenaTypeRatio' => (float) ($dislegomenaCount / $typeCount), 'yuleK' => (float) (10000 * ($frequencySquares - $tokenCount) / ($tokenCount * $tokenCount)), 'simpsonConcentration' => $concentration, 'simpsonDiversity' => $concentration === null ? null : 1 - $concentration];
}

/**
 * @param list<string> $tokens
 *
 * @return array<string, mixed>
 */
function inspect_token_statistics(array $tokens): array
{
    return inspectTokenStatistics($tokens);
}

/**
 * @param list<string> $tokens
 *
 * @return array{original: list<string>, windowSize: int, windowCount: int, status: string, movingAverageTtr: float|null}
 */
function inspectMovingAverageTtr(array $tokens, int $windowSize): array
{
    foreach ($tokens as $token) {
        if (! is_string($token)) { throw new InvalidArgumentException('Expected an array of strings'); }
    }

    if ($windowSize <= 0 || $windowSize > 9007199254740991) {
        throw new InvalidArgumentException('Window size must be a positive safe integer');
    }

    $original = array_values($tokens);
    $length = count($original);
    if ($length < $windowSize) {
        return ['original' => $original, 'windowSize' => $windowSize, 'windowCount' => 0, 'status' => 'unavailable', 'movingAverageTtr' => null];
    }

    $counts = [];
    for ($i = 0; $i < $windowSize; ++$i) {
        $key = base64_encode($original[$i]);
        $counts[$key] = ($counts[$key] ?? 0) + 1;
    }

    $total = count($counts) / $windowSize;
    $windowCount = $length - $windowSize + 1;
    for ($i = $windowSize; $i < $length; ++$i) {
        $outgoing = base64_encode($original[$i - $windowSize]);
        --$counts[$outgoing];
        if ($counts[$outgoing] === 0) { unset($counts[$outgoing]); }

        $incoming = base64_encode($original[$i]);
        $counts[$incoming] = ($counts[$incoming] ?? 0) + 1;
        $total += count($counts) / $windowSize;
    }

    return ['original' => $original, 'windowSize' => $windowSize, 'windowCount' => $windowCount, 'status' => 'observed', 'movingAverageTtr' => (float) ($total / $windowCount)];
}

/**
 * @param list<string> $tokens
 *
 * @return array{original: list<string>, windowSize: int, windowCount: int, status: string, movingAverageTtr: float|null}
 */
function inspect_moving_average_ttr(array $tokens, int $windowSize): array
{
    return inspectMovingAverageTtr($tokens, $windowSize);
}

/**
 * Validate a caller-supplied visible monotonic scalar-interval partition.
 *
 * @param list<list<int>> $spans
 *
 * @return array<string, mixed>
 */
function validateScalarSpanPartition(string $source, string $target, array $spans): array
{
    if (! array_is_list($spans)) {
        throw new InvalidArgumentException('Expected a list of four-offset spans');
    }

    foreach ($spans as $span) {
        if (! is_array($span) || ! array_is_list($span) || count($span) !== 4) {
            throw new InvalidArgumentException('Each span must contain four offsets');
        }

        foreach ($span as $offset) { if (! is_int($offset) || $offset < 0 || $offset > 9007199254740991) {
            throw new InvalidArgumentException('Offsets must be nonnegative safe integers');
        } }
    }

    $s = inspectUnicodeScalars($source)['scalarCount'];
    $t = inspectUnicodeScalars($target)['scalarCount'];
    $base = ['source' => $source, 'target' => $target, 'sourceScalarCount' => $s, 'targetScalarCount' => $t, 'spanCount' => count($spans),
        'coordinateUnit' => 'Unicode scalar', 'interval' => 'half-open'];
    if ($s === null || $t === null) {
        return $base + ['kind' => 'unavailable', 'valid' => null, 'issue' => ['code' => 'invalid-scalar-input', 'index' => null]];
    }

    $sourcePos = 0;
    $targetPos = 0;
    $issue = null;
    foreach ($spans as $i => [$ss,$se,$ts,$te]) {
        $code = $ss !== $sourcePos || $ts !== $targetPos ? 'noncontiguous' : ($se < $ss || $te < $ts ? 'reversed' : ($se > $s || $te > $t ? 'out-of-bounds' : ($ss === $se && $ts === $te ? 'empty-span' : null)));
        if ($code !== null) { $issue = ['code' => $code, 'index' => $i]; break; }

        $sourcePos = $se;
        $targetPos = $te;
    }

    if ($issue === null && ($sourcePos !== $s || $targetPos !== $t)) {
        $issue = ['code' => 'incomplete', 'index' => null];
    }

    return $base + ['kind' => 'observed', 'valid' => $issue === null, 'issue' => $issue];
}

/**
 * @param list<list<int>> $spans @return array<string, mixed>
 */
function validate_scalar_span_partition(string $source, string $target, array $spans): array
{
    return validateScalarSpanPartition($source,$target,$spans);
}

/**
 * Conservatively project a nonempty scalar interval through supplied groups.
 *
 * @param list<list<int>> $spans
 *
 * @return array<string, mixed>
 */
function projectScalarSpan(string $source,string $target,array $spans,int $start,int $end,string $direction = 'forward'): array
{
    if (! in_array($direction,['forward', 'reverse'],true)) {
        throw new InvalidArgumentException('Unknown projection direction');
    }

    if ($start < 0 || $end <= $start || $end > 9007199254740991) {
        throw new InvalidArgumentException('Expected a nonempty nonnegative safe-integer interval');
    }

    $partition = validateScalarSpanPartition($source,$target,$spans);
    $base = ['direction' => $direction, 'inputInterval' => [$start, $end], 'coordinateUnit' => 'Unicode scalar',
        'interval' => 'half-open', 'boundaryPolicy' => 'exclude boundary insertions'];
    if ($partition['kind'] !== 'observed' || ! $partition['valid']) {
        return $base + ['kind' => 'unavailable', 'reason' => 'Partition is unavailable or invalid',
            'issue' => $partition['issue'], 'outputInterval' => null, 'spanIndices' => null];
    }

    $count = $direction === 'forward' ? $partition['sourceScalarCount'] : $partition['targetScalarCount'];
    if ($end > $count) {
        throw new InvalidArgumentException('Interval exceeds input scalar count');
    }

    $groups = $direction === 'forward' ? $spans : array_map(static fn(array $x): array => [$x[2], $x[3], $x[0], $x[1]],$spans);
    $selected = [];
    foreach ($groups as $i => $g) { if ($g[0] < $end && $g[1] > $start && $g[0] < $g[1]) {
        $selected[] = $i;
    } }

    $first = $selected[0];
    $last = $selected[count($selected) - 1];
    $partial = $start > $groups[$first][0] || $end < $groups[$last][1];

    return $base + ['kind' => $partial ? 'uncertain' : 'observed', 'reason' => $partial ? 'Input interval cuts through a supplied span' : null,
        'issue' => null, 'outputInterval' => [$groups[$first][2], $groups[$last][3]], 'spanIndices' => range($first,$last)];
}

/**
 * @param list<list<int>> $spans @return array<string, mixed>
 */
function project_scalar_span(string $source,string $target,array $spans,int $start,int $end,string $direction = 'forward'): array
{
    return projectScalarSpan($source,$target,$spans,$start,$end,$direction);
}
