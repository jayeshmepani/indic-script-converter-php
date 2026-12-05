<?php

declare(strict_types=1);

require_once __DIR__ . '/src/UnicodeData.php';
require_once __DIR__ . '/src/Unicode.php';
require_once __DIR__ . '/src/TextInspection.php';
require_once __DIR__ . '/src/Validation/Semantics.php';
require_once __DIR__ . '/src/TransliterationCore.php';
require_once __DIR__ . '/src/Forward.php';
require_once __DIR__ . '/src/LatnIastToDeva.php';
require_once __DIR__ . '/src/LatnIastToGujr.php';
require_once __DIR__ . '/src/LatnIastTranscription.php';
require_once __DIR__ . '/src/BrahmicToLatnIast.php';
require_once __DIR__ . '/src/Transliteration.php';
require_once __DIR__ . '/src/DevaGujrConverter.php';
require_once __DIR__ . '/src/ListConverters.php';
require_once __DIR__ . '/src/Metrics/Jaccard.php';
require_once __DIR__ . '/src/Metrics/Ngrams.php';
require_once __DIR__ . '/src/Metrics/Constraints.php';
require_once __DIR__ . '/src/Metrics/Ranking.php';
require_once __DIR__ . '/src/Validation/Accuracy.php';
require_once __DIR__ . '/src/Validation/MultipleTesting.php';
require_once __DIR__ . '/src/Validation/Decision.php';
require_once __DIR__ . '/src/Validation/Normalization.php';
require_once __DIR__ . '/src/Validation/Aggregation.php';
require_once __DIR__ . '/src/Validation/Reliability.php';
require_once __DIR__ . '/src/Metrics/Dispersion.php';
require_once __DIR__ . '/src/Metrics/Herdan.php';
require_once __DIR__ . '/src/Metrics/Maas.php';
require_once __DIR__ . '/src/Metrics/Honore.php';
require_once __DIR__ . '/src/Metrics/Hdd.php';
require_once __DIR__ . '/src/Metrics/Mtld.php';
require_once __DIR__ . '/src/Metrics/Ndcg.php';
require_once __DIR__ . '/src/Metrics/Cosine.php';

require_once __DIR__ . '/src/Phonology/EditDistance.php';

require_once __DIR__ . '/src/Metrics/Pmi.php';

require_once __DIR__ . '/src/Metrics/G2.php';

require_once __DIR__ . '/src/Metrics/Cooccurrence.php';
