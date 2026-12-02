# lipimala for PHP

[![Packagist version](https://img.shields.io/packagist/v/jayeshmepani/lipimala.svg?style=flat-square)](https://packagist.org/packages/jayeshmepani/lipimala)
[![PHP version](https://img.shields.io/packagist/php-v/jayeshmepani/lipimala?style=flat-square)](https://packagist.org/packages/jayeshmepani/lipimala)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg?style=flat-square)](LICENSE)

IAST-style transliteration for Devanagari and Gujarati, with canonical reverse conversion, direct script conversion, and Plain-English or Hunterian output.

## Install

```bash
composer require jayeshmepani/lipimala
```

Requires PHP 8.3 or newer. The package has no runtime dependencies and does not require `intl` or `mbstring`.

## Use

```php
<?php

use function Lipimala\toDevanagariFromIast;
use function Lipimala\toCanonicalIastFromGujarati;
use function Lipimala\toPlainEnglishFromDevanagari;
use function Lipimala\toPlainEnglishFromGujarati;
use function Lipimala\toCanonicalGujaratiFromDevanagari;

echo toDevanagariFromIast('Kṛṣṇa'); // कृष्ण
echo toCanonicalIastFromGujarati('કૃષ્ણ'); // kṛṣṇa
echo toPlainEnglishFromDevanagari('कानपुर'); // kaanpur
echo toPlainEnglishFromGujarati('આજ મારે'); // aaj maare
echo toCanonicalGujaratiFromDevanagari('कृष्ण'); // કૃષ્ણ
```

Use `toHunterianFromDevanagari()` and `toHunterianFromGujarati()` for simplified ASCII Hunterian: one letter per long vowel and no consonant dots. That is the map and signboard spelling, not the 1954 macron form (`jān`). See the [API reference](https://jayeshmepani.github.io/indic-script-converter/#hunterian-form). Array helpers such as `toDevanagariFromIastList()` convert lists of strings.

## Profiles and options

Forward conversion accepts `strictIast`, `iso15919Core`, or `extendedIndic` profiles. The default is `extendedIndic`. Options control normalization, unknown input, digits, punctuation, Vedic accents, whitespace, and exact-source metadata.

Direct Devanagari and Gujarati reading accepts `BrahmicPlainEnglishOptions`. Defaults stay the 1.1 output. `1.2.0` added an opt-in natural reading (hardened in `1.2.1` for Unicode 18, ISO 15919, Gujarati Khoja, and round-trip parity); for historical or metrical verse (Awadhi, Braj Bhasha, Prakrit), pass `BrahmicLanguage::SANSKRIT` or `BrahmicSchwaDeletionPolicy::NONE`. Examples are in the [API reference](https://jayeshmepani.github.io/indic-script-converter/#plain-examples).

## Analysis result states

Functions in `Lipimala\Validation` construct four result states: `observed`,
`notApplicable` (also `not_applicable`), `unavailable`, and `uncertain`.
Each returns `kind`, `value`, and `reason` fields. An observed value must be
non-null; zero, false, and the empty string remain valid. The other states carry
a null value and an optional textual reason. `N/A` means a measure does not
apply, `unavailable` means required evidence is missing, and `uncertain` means
the evidence does not determine an answer. Existing inspection result formats
are unchanged.

## Unicode scalar inspection

`Lipimala\inspectUnicodeScalars()` returns the original text, its scalar count,
and its Unicode scalar values in logical order. Input is inspected as supplied,
including combining marks and invisible metadata. For invalid UTF-8 or surrogate
values, the original bytes are retained and the scalar status is `unavailable`,
with a null count and values.

`Lipimala\inspectGraphemes()` returns Unicode 18.0 extended grapheme clusters
and their boundaries in scalar offsets. The clusters reconstruct the original
input. Malformed input is retained with an unavailable status.

`Lipimala\inspectTokenStatistics()` computes type-token ratio, unigram Shannon
entropy in bits, hapax and dislegomena counts and ratios, Yule's K, and Simpson
concentration and diversity from the supplied tokens. Empty input yields zero
counts and unavailable measures. Simpson measures are unavailable with fewer
than two tokens. Entropy uses a fixed-order binary64 approximation of the
base-2 logarithm shared across the four runtimes.
`Lipimala\inspectMovingAverageTtr()` computes moving-average TTR over a
caller-selected token window and reports unavailable if the window is too long.

## Preserve the original input

The rendered script may not encode the original Latin spelling, capitalization, or normalization. A result envelope keeps the source beside the rendered value:

```php
<?php

use function Lipimala\toDevanagari;

$result = toDevanagari('Kṛṣṇa');
echo $result->rendered;          // कृष्ण
echo $result->restoreOriginal(); // Kṛṣṇa
```

For a standalone string, set `embedExactSourceMetadata: true` in the conversion options and use an exact reverse function such as `toExactIastFromDevanagari()`. Unicode-tag metadata can be removed by systems that sanitize invisible characters.

## License

MIT. See [LICENSE](LICENSE).

Jaccard similarity compares sets of caller-supplied string units without implicit
normalization. It reports intersection and union counts and marks an empty union
as unavailable. Use `jaccardSimilarity` (Python: `jaccard_similarity`; PHP:
`Lipimala\Metrics\jaccardSimilarity`).

`ngramStatistics` (Python: `ngram_statistics`; PHP: `Lipimala\Metrics\ngramStatistics`)
calculates distinct-n and repeat rate over overlapping n-grams of caller-supplied
string units. It reports total and unique counts, compares units exactly without
normalization, and marks both rates unavailable when no n-gram can be formed.

`ngramNovelty` (Python: `ngram_novelty`; PHP: `Lipimala\Metrics\ngramNovelty`)
compares each overlapping generated n-gram with an explicit reference. It reports
novel and total generated counts, and returns unavailable if either side has no
n-grams. Units are compared as supplied, with no automatic normalization.

`constraintSatisfaction` (Python: `constraint_satisfaction`; PHP:
`Lipimala\Metrics\constraintSatisfaction`) reports the fraction of supplied
tested constraints that passed, together with counts and violations. It reports
unavailable if no constraints were tested and does not evaluate the rules itself.

`precisionAtK` (Python: `precision_at_k`; PHP: `Lipimala\Metrics\precisionAtK`)
computes precision over binary relevance judgments for the first k ranked items.
It reports unavailable if fewer than k items or any unjudged item appears in the
top k, and includes the relevant, retrieved and judged counts.

`binaryClassificationMetrics` (Python: `binary_classification_metrics`; PHP:
`Lipimala\Validation\binaryClassificationMetrics`) computes item-level binary
accuracy and positive-class precision, recall and F1 from supplied labels. Pairs
containing null are excluded and counted; undefined measures are unavailable.
F1 is unavailable when precision or recall is undefined.

`boundaryMetrics` (Python: `boundary_metrics`; PHP: `Lipimala\Validation\boundaryMetrics`)
compares unique caller-supplied Unicode scalar boundary offsets and returns
precision, recall, F1 and match counts. The caller must choose endpoint policy
and verify offsets against the same text. An empty side makes its corresponding
ratio and F1 unavailable; no text or segmentation is inferred.

`brierScore` (Python: `brier_score`; PHP: `Lipimala\Validation\brierScore`)
returns the mean squared probability error for supplied binary outcomes and
probabilities. Null pairs are excluded and counted; no evaluable pairs produces
an unavailable score. Brier score alone does not establish calibration.

`exactPatternMatch` (Python: `exact_pattern_match`; PHP:
`Lipimala\Validation\exactPatternMatch`) compares paired pattern strings exactly,
without normalization. It reports matches, evaluable and excluded counts; null
pairs are excluded, while empty strings are valid patterns. No evaluable pairs
produce an unavailable score. Callers choose their comparison and input policy.

`adjustPValues` (Python: `adjust_p_values`; PHP:
`Lipimala\Validation\adjustPValues`) computes Bonferroni or
Benjamini-Hochberg adjusted p-values for a declared family, retaining input
order. Supply every p-value in the family: null and nonfinite values are
rejected, and an empty family is unavailable. Statistical error control
depends on valid p-values, the chosen family and method assumptions.

`candidateDecision` (Python: `candidate_decision`; PHP:
`Lipimala\Validation\candidateDecision`) applies the roadmap's three-valued
rule to caller-supplied minimum costs for candidate readings. All zero costs
pass, all positive costs fail, and a mixture is uncertain; no candidates is
unavailable. Callers are responsible for supplying complete plausible readings
and their minimum costs against licensed templates. This function does not
generate pronunciations, templates or edit distances.

`lengthDispersion` (Python: `length_dispersion`; PHP:
`Lipimala\Metrics\lengthDispersion`) computes mean, median, population variance,
standard deviation, coefficient of variation, and length-histogram entropy for
caller-supplied nonnegative safe integer lengths. The caller defines the unit;
no tokenization is performed. Empty input is unavailable and CV is unavailable
when the mean is zero. Entropy uses the existing binary64 approximation.

`rougeN` (Python: `rouge_n`; PHP: `Lipimala\Metrics\rougeN`)
computes single-reference clipped n-gram recall over caller-supplied string units.
It returns overlap, reference and candidate n-gram counts; no reference n-grams
means unavailable. A candidate without n-grams has zero recall when reference
n-grams exist. The caller supplies tokenization and normalization. This does not
implement multi-reference aggregation or other ROUGE variants.

`rougeNScores` (Python: `rouge_n_scores`; PHP: `Lipimala\Metrics\rougeNScores`)
reports single-reference clipped n-gram precision, recall, and F1 with counts.
Precision or recall is unavailable when its denominator is zero; F1 is
unavailable when either is unavailable. The existing `rougeN` recall API is
unchanged. Multi-reference aggregation and other ROUGE variants remain separate.

`rougeNBestReference` (Python: `rouge_n_best_reference`; PHP:
`Lipimala\Metrics\rougeNBestReference`) takes the maximum single-reference
ROUGE-N recall, reporting each score and all tied best-reference indices.
No references, or any reference without n-grams, makes the aggregate
unavailable; the pairwise results remain visible. This policy does not perform
jackknife aggregation or pooled-reference scoring.

`rougeNPooledRecall` (Python: `rouge_n_pooled_recall`; PHP:
`Lipimala\Metrics\rougeNPooledRecall`) sums clipped n-gram overlap and
reference n-gram counts across references. It reports pairwise evidence, counts
and a declared pooled-reference policy. All references must be evaluable; no
references or a reference without n-grams makes the aggregate unavailable.
Tokenization and normalization are caller-supplied. This differs from maximum
pairwise recall and does not implement jackknifing.

`rougeNJackknifeRecall` (Python: `rouge_n_jackknife_recall`; PHP:
`Lipimala\Metrics\rougeNJackknifeRecall`) reports the mean of the best
pairwise ROUGE-N recalls for each leave-one-reference-out set, together with
each individual omitted-reference score and the pairwise evidence. At least two
evaluable references are required. Tokenization and normalization are supplied
by the caller. This score is distinct from the pooled and best-reference APIs.
