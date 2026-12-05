<?php

declare(strict_types=1);

namespace Lipimala\Metrics;

use InvalidArgumentException;

/**
 * Calculate distinct-n and repeat rate over supplied string units.
 *
 * @param list<string> $units
 *
 * @return array<string, mixed>
 */
function ngramStatistics(array $units, int $n): array
{
    foreach ($units as $unit) {
        if (! is_string($unit)) {
            throw new InvalidArgumentException('Expected an array of strings');
        }
    }

    if ($n <= 0 || $n > 9007199254740991) {
        throw new InvalidArgumentException('n must be a positive safe integer');
    }

    $units = array_values($units);
    $total = max(0, count($units) - $n + 1);
    $seen = [];
    for ($i = 0; $i < $total; ++$i) {
        $seen[serialize(array_slice($units, $i, $n))] = true;
    }

    $unique = count($seen);

    return ['n' => $n, 'unit' => 'caller-supplied string', 'total' => $total, 'unique' => $unique, 'kind' => $total > 0 ? 'observed' : 'unavailable', 'reason' => $total > 0 ? null : 'No n-grams available', 'distinctN' => $total > 0 ? (float) ($unique / $total) : null, 'repeatRate' => $total > 0 ? (float) (1 - $unique / $total) : null];
}

/**
 * @param list<string> $units
 *
 * @return array<string, mixed>
 */
function ngram_statistics(array $units, int $n): array
{
    return ngramStatistics($units, $n);
}

/**
 * Compare generated n-grams with an explicit reference.
 *
 * @param list<string> $generated
 * @param list<string> $reference
 *
 * @return array<string, mixed>
 */
function ngramNovelty(array $generated, array $reference, int $n): array
{
    foreach ([$generated, $reference] as $units) {
        foreach ($units as $unit) {
            if (! is_string($unit)) {
                throw new InvalidArgumentException('Expected two arrays of strings');
            }
        }
    }

    if ($n <= 0 || $n > 9007199254740991) {
        throw new InvalidArgumentException('n must be a positive safe integer');
    }

    $generated = array_values($generated);
    $reference = array_values($reference);
    $total = max(0, count($generated) - $n + 1);
    $referenceTotal = max(0, count($reference) - $n + 1);
    $reason = $total === 0 ? 'No generated n-grams available' : ($referenceTotal === 0 ? 'No reference n-grams available' : null);
    $novelCount = null;
    if ($reason === null) {
        $seen = [];
        for ($i = 0; $i < $referenceTotal; ++$i) {
            $seen[serialize(array_slice($reference, $i, $n))] = true;
        }

        $novelCount = 0;
        for ($i = 0; $i < $total; ++$i) {
            if (! isset($seen[serialize(array_slice($generated, $i, $n))])) {
                ++$novelCount;
            }
        }
    }

    return ['n' => $n, 'unit' => 'caller-supplied string', 'kind' => $reason === null ? 'observed' : 'unavailable', 'reason' => $reason, 'numerator' => $novelCount, 'denominator' => $total, 'referenceNgramCount' => $referenceTotal, 'value' => $novelCount === null ? null : (float) ($novelCount / $total)];
}

/**
 * @param list<string> $generated
 * @param list<string> $reference
 *
 * @return array<string, mixed>
 */
function ngram_novelty(array $generated, array $reference, int $n): array
{
    return ngramNovelty($generated, $reference, $n);
}

/**
 * Single-reference clipped n-gram recall over supplied units.
 *
 * @param list<string> $candidate
 * @param list<string> $reference
 *
 * @return array<string, mixed>
 */
function rougeN(array $candidate, array $reference, int $n): array
{
    foreach ([$candidate, $reference] as $units) {
        foreach ($units as $unit) {
            if (! is_string($unit)) { throw new InvalidArgumentException('Expected two arrays of strings'); }
        }
    }

    if ($n <= 0 || $n > 9007199254740991) { throw new InvalidArgumentException('n must be a positive safe integer'); }

    $candidate = array_values($candidate);
    $reference = array_values($reference);
    $candidateCount = max(0, count($candidate) - $n + 1);
    $referenceCount = max(0, count($reference) - $n + 1);
    $counts = static function (array $units, int $total) use ($n): array {
        $result = [];
        for ($i = 0; $i < $total; ++$i) { $key = serialize(array_slice($units, $i, $n)); $result[$key] = ($result[$key] ?? 0) + 1; }

        return $result;
    };
    $c = $counts($candidate, $candidateCount);
    $ref = $counts($reference, $referenceCount);
    $overlap = 0;
    foreach ($ref as $key => $count) { $overlap += min($count, $c[$key] ?? 0); }

    return ['kind' => $referenceCount ? 'observed' : 'unavailable', 'value' => $referenceCount ? (float) ($overlap / $referenceCount) : null, 'reason' => $referenceCount ? null : 'No reference n-grams available', 'n' => $n, 'unit' => 'caller-supplied string', 'numerator' => $overlap, 'denominator' => $referenceCount, 'candidateNgramCount' => $candidateCount];
}

/**
 * @param list<string> $candidate
 * @param list<string> $reference
 *
 * @return array<string, mixed>
 */
function rouge_n(array $candidate, array $reference, int $n): array
{
    return rougeN($candidate, $reference, $n);
}

/**
 * Single-reference clipped n-gram precision, recall and F1.
 *
 * @param list<string> $candidate
 * @param list<string> $reference
 *
 * @return array<string, mixed>
 */
function rougeNScores(array $candidate, array $reference, int $n): array
{
    $base = rougeN($candidate, $reference, $n);
    $overlap = $base['numerator'];
    $candidateCount = $base['candidateNgramCount'];
    $referenceCount = $base['denominator'];
    $measure = static fn(int $numerator, int $denominator, string $reason): array => ['kind' => $denominator ? 'observed' : 'unavailable', 'value' => $denominator ? (float) ($numerator / $denominator) : null, 'reason' => $denominator ? null : $reason, 'numerator' => $numerator, 'denominator' => $denominator];
    $precision = $measure($overlap, $candidateCount, 'No candidate n-grams available');
    $recall = $measure($overlap, $referenceCount, 'No reference n-grams available');
    $f1 = $measure(2 * $overlap, $candidateCount + $referenceCount, 'No n-grams available');
    if (! $candidateCount || ! $referenceCount) { $f1['kind'] = 'unavailable'; $f1['value'] = null; $f1['reason'] = 'Precision or recall is unavailable'; }

    return ['n' => $n, 'unit' => 'caller-supplied string', 'overlapCount' => $overlap, 'candidateNgramCount' => $candidateCount, 'referenceNgramCount' => $referenceCount, 'precision' => $precision, 'recall' => $recall, 'f1' => $f1];
}

/**
 * @param list<string> $candidate
 * @param list<string> $reference
 *
 * @return array<string, mixed>
 */
function rouge_n_scores(array $candidate, array $reference, int $n): array
{
    return rougeNScores($candidate, $reference, $n);
}

/**
 * Best pairwise ROUGE-N recall; every reference must be evaluable.
 *
 * @param list<string> $candidate
 * @param list<list<string>> $references
 *
 * @return array<string, mixed>
 */
function rougeNBestReference(array $candidate, array $references, int $n): array
{
    rougeN($candidate, [], $n);
    $scores = [];
    foreach ($references as $ref) {
        if (! is_array($ref)) { throw new InvalidArgumentException('Expected an array of reference arrays'); }

        $scores[] = rougeN($candidate, $ref, $n);
    }

    $evaluated = 0;
    foreach ($scores as $score) { if ($score['kind'] === 'observed') { ++$evaluated; } }

    $reason = count($scores) === 0 ? 'No references supplied' : ($evaluated < count($scores) ? 'Reference n-grams unavailable' : null);
    $value = null;
    $indices = null;
    if ($reason === null) {
        $value = max(array_column($scores, 'value'));
        $indices = [];
        foreach ($scores as $i => $score) { if ($score['value'] === $value) { $indices[] = $i; } }
    }

    return ['kind' => $reason === null ? 'observed' : 'unavailable', 'value' => $value, 'reason' => $reason, 'n' => $n, 'unit' => 'caller-supplied string', 'policy' => 'maximum-pairwise-recall', 'referenceCount' => count($scores), 'evaluatedReferenceCount' => $evaluated, 'bestReferenceIndices' => $indices, 'pairwise' => $scores];
}

/**
 * @param list<string> $candidate
 * @param list<list<string>> $references
 *
 * @return array<string, mixed>
 */
function rouge_n_best_reference(array $candidate, array $references, int $n): array
{
    return rougeNBestReference($candidate, $references, $n);
}

/**
 * Pooled-reference ROUGE-N recall over fully evaluable references.
 *
 * @param list<string> $candidate
 * @param list<list<string>> $references
 *
 * @return array<string, mixed>
 */
function rougeNPooledRecall(array $candidate, array $references, int $n): array
{
    $base = rougeNBestReference($candidate, $references, $n);
    $numerator = 0;
    $denominator = 0;
    foreach ($base['pairwise'] as $score) { $numerator += $score['numerator']; $denominator += $score['denominator']; }

    return ['kind' => $base['kind'], 'value' => $base['kind'] === 'observed' ? (float) ($numerator / $denominator) : null, 'reason' => $base['reason'], 'n' => $n, 'unit' => 'caller-supplied string', 'policy' => 'pooled-reference-recall', 'numerator' => $numerator, 'denominator' => $denominator, 'referenceCount' => $base['referenceCount'], 'evaluatedReferenceCount' => $base['evaluatedReferenceCount'], 'pairwise' => $base['pairwise']];
}

/**
 * @param list<string> $candidate
 * @param list<list<string>> $references
 *
 * @return array<string, mixed>
 */
function rouge_n_pooled_recall(array $candidate, array $references, int $n): array
{
    return rougeNPooledRecall($candidate, $references, $n);
}

/**
 * Mean of leave-one-reference-out best pairwise ROUGE-N recalls.
 *
 * @param list<string> $candidate
 * @param list<list<string>> $references
 *
 * @return array<string, mixed>
 */
function rougeNJackknifeRecall(array $candidate, array $references, int $n): array
{
    $base = rougeNBestReference($candidate, $references, $n);
    $scores = $base['pairwise'];
    $reason = $base['reason'] ?? (count($scores) < 2 ? 'At least two references required' : null);
    $leaveOneOut = null;
    $value = null;
    if ($reason === null) {
        $first = -1.0; $second = -1.0; $bestIndex = -1;
        foreach ($scores as $i => $score) { $x = $score['value']; if ($x >= $first) { $second = $first; $first = $x; $bestIndex = $i; } elseif ($x > $second) { $second = $x; } }

        $leaveOneOut = [];
        $total = 0.0;
        foreach ($scores as $i => $score) { $x = $i === $bestIndex ? $second : $first; $leaveOneOut[] = $x; $total += $x; }

        $value = (float) ($total / count($scores));
    }

    return ['kind' => $reason === null ? 'observed' : 'unavailable', 'value' => $value, 'reason' => $reason, 'n' => $n, 'unit' => 'caller-supplied string', 'policy' => 'jackknife-mean-best-pairwise-recall', 'referenceCount' => $base['referenceCount'], 'evaluatedReferenceCount' => $base['evaluatedReferenceCount'], 'leaveOneOutScores' => $leaveOneOut, 'pairwise' => $scores];
}

/**
 * @param list<string> $candidate
 * @param list<list<string>> $references
 *
 * @return array<string, mixed>
 */
function rouge_n_jackknife_recall(array $candidate, array $references, int $n): array
{
    return rougeNJackknifeRecall($candidate, $references, $n);
}

/**
 * Unsmoothed corpus BLEU over caller-tokenized segments and multiple references.
 *
 * @param list<list<string>> $candidates
 * @param list<list<list<string>>> $references
 *
 * @return array<string, mixed>
 */
function corpusBleu(array $candidates, array $references, int $maxOrder = 4): array
{
    if ($maxOrder <= 0 || $maxOrder > 9007199254740991) {
        throw new InvalidArgumentException('maxOrder must be a positive safe integer');
    }

    if (! array_is_list($candidates) || ! array_is_list($references) || count($candidates) !== count($references)) {
        throw new InvalidArgumentException('Candidates and references must be equally sized lists');
    }

    $c = 0;
    $r = 0;
    $longest = 0;
    foreach ($candidates as $i => $candidate) {
        if (! is_array($candidate) || ! array_is_list($candidate)) {
            throw new InvalidArgumentException('Expected candidate lists of strings');
        }

        foreach ($candidate as $token) {
            if (! is_string($token)) {
                throw new InvalidArgumentException('Expected candidate lists of strings');
            }
        }

        $refs = $references[$i];
        if (! is_array($refs) || ! array_is_list($refs) || count($refs) === 0) {
            throw new InvalidArgumentException('Each candidate requires at least one reference');
        }

        $lengths = [];
        foreach ($refs as $ref) {
            if (! is_array($ref) || ! array_is_list($ref)) {
                throw new InvalidArgumentException('Expected reference lists of strings');
            }

            foreach ($ref as $token) {
                if (! is_string($token)) {
                    throw new InvalidArgumentException('Expected reference lists of strings');
                }
            }

            $lengths[] = count($ref);
        }

        $length = count($candidate);
        usort($lengths, static fn($a, $b): int => (abs($a - $length) <=> abs($b - $length)) ?: ($a <=> $b));
        $r += $lengths[0];
        $c += $length;
        $longest = max($longest, $length);
    }

    $base = ['maxOrder' => $maxOrder, 'candidateLength' => $c, 'referenceLength' => $r, 'unit' => 'caller-supplied string', 'smoothing' => 'none'];
    if ($c === 0 || $maxOrder > $longest) {
        return $base + ['kind' => 'unavailable', 'value' => null, 'reason' => 'No candidate n-grams for at least one order', 'orders' => null, 'brevityPenalty' => null];
    }

    $counts = static function (array $units, int $n): array {
        $result = [];
        $counter = count($units);
        for ($i = 0; $i + $n <= $counter; $i++) {
            $key = serialize(array_slice($units, $i, $n));
            $result[$key] = ($result[$key] ?? 0) + 1;
        }

        return $result;
    };
    $orders = [];
    $sumLog = 0.0;
    $zero = false;
    for ($n = 1; $n <= $maxOrder; $n++) {
        $numerator = 0;
        $denominator = 0;
        foreach ($candidates as $i => $candidate) {
            $cand = $counts($candidate, $n);
            $maxima = [];
            foreach ($references[$i] as $ref) {
                foreach ($counts($ref, $n) as $key => $count) {
                    $maxima[$key] = max($maxima[$key] ?? 0, $count);
                }
            }

            foreach ($cand as $key => $count) {
                $numerator += min($count, $maxima[$key] ?? 0);
            }

            $denominator += max(0, count($candidate) - $n + 1);
        }

        $precision = $numerator / $denominator;
        if ($numerator === 0) {
            $zero = true;
        } else {
            $sumLog += log($precision);
        }

        $orders[] = ['n' => $n, 'numerator' => $numerator, 'denominator' => $denominator, 'precision' => $precision];
    }

    $bp = exp(min(0.0, 1.0 - $r / $c));

    return $base + ['kind' => 'observed', 'value' => $zero ? 0.0 : $bp * exp($sumLog / $maxOrder), 'reason' => null, 'orders' => $orders, 'brevityPenalty' => $bp];
}

/**
 * @param list<list<string>> $candidates @param list<list<list<string>>> $references @return array<string, mixed>
 */
function corpus_bleu(array $candidates, array $references, int $maxOrder = 4): array
{
    return corpusBleu($candidates, $references, $maxOrder);
}

/**
 * Single-reference chrF over caller-supplied character units, without smoothing.
 *
 * @param list<string> $candidate
 * @param list<string> $reference
 *
 * @return array<string, mixed>
 */
function chrf(array $candidate, array $reference, int $maxOrder = 6, mixed $beta = 2.0): array
{
    if ($maxOrder <= 0 || $maxOrder > 9007199254740991) {
        throw new InvalidArgumentException('maxOrder must be a positive safe integer');
    }

    if ((! is_int($beta) && ! is_float($beta)) || ! is_finite((float) $beta) || $beta <= 0) {
        throw new InvalidArgumentException('beta must be a positive finite number');
    }

    $beta = (float) $beta;
    if (! array_is_list($candidate) || ! array_is_list($reference)) {
        throw new InvalidArgumentException('Expected two lists of strings');
    }

    rougeN($candidate, $reference, 1);
    $base = ['maxOrder' => $maxOrder, 'beta' => $beta, 'unit' => 'caller-supplied character unit', 'whitespace' => 'as supplied', 'smoothing' => 'none'];
    if ($maxOrder > min(count($candidate), count($reference))) {
        return $base + ['kind' => 'unavailable', 'value' => null, 'reason' => 'An n-gram order is unavailable', 'orders' => null, 'meanPrecision' => null, 'meanRecall' => null];
    }

    $orders = [];
    $p = 0.0;
    $r = 0.0;
    for ($n = 1; $n <= $maxOrder; $n++) {
        $score = rougeN($candidate, $reference, $n);
        $overlap = $score['numerator'];
        $ct = $score['candidateNgramCount'];
        $rt = $score['denominator'];
        $precision = $overlap / $ct;
        $recall = $overlap / $rt;
        $p += $precision;
        $r += $recall;
        $orders[] = ['n' => $n, 'overlap' => $overlap, 'candidateCount' => $ct, 'referenceCount' => $rt, 'precision' => $precision, 'recall' => $recall];
    }

    $p /= $maxOrder;
    $r /= $maxOrder;
    $inv = $beta > 1 ? 1 / $beta : $beta;
    $square = $inv * $inv;
    $weight = $beta > 1 ? 1 / (1 + $square) : $square / (1 + $square);
    $value = $p > 0 && $r > 0 ? $p * $r / ($weight * $p + (1 - $weight) * $r) : 0.0;

    return $base + ['kind' => 'observed', 'value' => $value, 'reason' => null, 'orders' => $orders, 'meanPrecision' => $p, 'meanRecall' => $r];
}

/**
 * Mean unsmoothed leave-one-out segment BLEU on supplied token sequences.
 *
 * @param list<list<string>> $segments
 *
 * @return array<string, mixed>
 */
function selfBleu(array $segments, int $maxOrder = 4): array
{
    corpusBleu([], [], $maxOrder);
    if (! array_is_list($segments)) {
        throw new InvalidArgumentException('Expected a list of token lists');
    }

    foreach ($segments as $segment) {
        if (! is_array($segment) || ! array_is_list($segment)) {
            throw new InvalidArgumentException('Expected a list of token lists');
        }

        foreach ($segment as $unit) { if (! is_string($unit)) {
            throw new InvalidArgumentException('Expected a list of token lists');
        } }
    }

    $base = ['maxOrder' => $maxOrder, 'unit' => 'caller-supplied string', 'smoothing' => 'none', 'segmentCount' => count($segments), 'referencePolicy' => 'leave-one-out'];
    if (count($segments) < 2) {
        return $base + ['kind' => 'unavailable', 'value' => null, 'reason' => 'At least two segments required', 'scores' => [], 'evaluatedCount' => 0];
    }

    $scores = [];
    $sum = 0.0;
    $evaluated = 0;
    foreach ($segments as $i => $segment) {
        $refs = array_merge(array_slice($segments, 0, $i), array_slice($segments, $i + 1));
        $score = corpusBleu([$segment], [$refs], $maxOrder);
        $scores[] = $score;
        if ($score['kind'] === 'observed') { $evaluated++; $sum += $score['value']; }
    }

    $complete = $evaluated === count($segments);

    return $base + ['kind' => $complete ? 'observed' : 'unavailable', 'value' => $complete ? $sum / count($segments) : null,
        'reason' => $complete ? null : 'At least one segment score is unavailable', 'scores' => $scores, 'evaluatedCount' => $evaluated];
}

/**
 * @param list<list<string>> $segments @return array<string, mixed>
 */
function self_bleu(array $segments, int $maxOrder = 4): array
{
    return selfBleu($segments, $maxOrder);
}
