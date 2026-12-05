<?php

declare(strict_types=1);

use function Lipimala\Metrics\chrf;
use function Lipimala\Metrics\conditionalEntropy;
use function Lipimala\Metrics\cooccurrenceAggregate;
use function Lipimala\Metrics\cooccurrenceClustering;
use function Lipimala\Metrics\cooccurrenceDegrees;
use function Lipimala\Metrics\cooccurrenceGraph;
use function Lipimala\Metrics\cooccurrenceLocalMove;
use function Lipimala\Metrics\cooccurrenceLouvain;
use function Lipimala\Metrics\cooccurrenceModularity;
use function Lipimala\Metrics\cooccurrencePmi;
use function Lipimala\Metrics\corpusBleu;
use function Lipimala\Metrics\jensenShannonDivergence;
use function Lipimala\Metrics\likelihoodRatioG2;
use function Lipimala\Metrics\mutualInformation;
use function Lipimala\Metrics\pointwiseMutualInformation;
use function Lipimala\Metrics\selfBleu;
use function Lipimala\Metrics\smoothedDistribution;
use function Lipimala\Metrics\surprisalPerplexity;
use function Lipimala\Metrics\transitionEntropy;
use function Lipimala\Metrics\transitionEntropyFromStates;
use function Lipimala\Metrics\weightedMeanVector;
use function Lipimala\Phonology\comparePhoneCandidates;
use function Lipimala\Phonology\weightedPhoneEditDistance;
use function Lipimala\projectScalarSpan;
use function Lipimala\validateScalarSpanPartition;
use function Lipimala\Validation\cliffsDelta;
use function Lipimala\Validation\exactPairedSignFlip;
use function Lipimala\Validation\multiclassConfusionMetrics;
use function Lipimala\Validation\pairedRankBiserial;
use function Lipimala\Validation\referenceMinMax;
use function Lipimala\Validation\referencePercentileClip;
use function Lipimala\Validation\referenceZScore;
use function Lipimala\Validation\spearmanExactIntegers;

require_once __DIR__ . '/../autoload.php';
require_once __DIR__ . '/../tools/latn_iast_transliteration_verification/example_latn_iast.php';
require_once __DIR__ . '/../tools/latn_iast_transliteration_verification/example_deva.php';
require_once __DIR__ . '/../tools/latn_iast_transliteration_verification/example_gujr.php';

use Lipimala\AynPolicy;
use Lipimala\BrahmicLanguage;
use Lipimala\BrahmicPlainEnglishOptions;
use Lipimala\BrahmicReadableStyle;
use Lipimala\BrahmicSchwaDeletionPolicy;
use Lipimala\BrahmicVowelLengthPolicy;
use Lipimala\DevanagariRomanizationProfile;
use Lipimala\FinalAPolicy;
use Lipimala\GlottalStopPolicy;
use Lipimala\GujaratiRomanizationProfile;
use Lipimala\IastPlainEnglishOptions;
use Lipimala\IastToDevanagariAmbiguousLPolicy;
use Lipimala\IastToDevanagariDigitPolicy;
use Lipimala\IastToDevanagariOmPolicy;
use Lipimala\IastToDevanagariOptions;
use Lipimala\IastToDevanagariPunctuationPolicy;
use Lipimala\IastToDevanagariUnknownLatinPolicy;
use Lipimala\IastToGujaratiAmbiguousLPolicy;
use Lipimala\IastToGujaratiDigitPolicy;
use Lipimala\IastToGujaratiOmPolicy;
use Lipimala\IastToGujaratiOptions;
use Lipimala\IastToGujaratiPunctuationPolicy;
use Lipimala\IastToGujaratiUnknownLatinPolicy;
use Lipimala\IndicScriptConversionOptions;
use Lipimala\IndicScriptDigitPolicy;
use Lipimala\IndicScriptUnknownPolicy;
use Lipimala\JnaPolicy;
use Lipimala\NyaPolicy;
use Lipimala\PlainEnglishRomanizationProfile;
use Lipimala\ScriptToIastOptions;
use Lipimala\TerminalAnusvaraPolicy;
use Lipimala\TransliterationProfile;
use Lipimala\TransliterationResult;
use Lipimala\Unicode;
use Lipimala\UnicodeData;
use Lipimala\UnicodeNormalizationForm;

use function Lipimala\embedExactSourceMetadata;
use function Lipimala\hasEmbeddedExactSource;
use function Lipimala\inspectGraphemeFrequencies;
use function Lipimala\inspectGraphemes;
use function Lipimala\inspectLfLines;
use function Lipimala\inspectMovingAverageTtr;
use function Lipimala\inspectScalarFrequencies;
use function Lipimala\inspectTokenStatistics;
use function Lipimala\inspectUnicodeScalars;
use function Lipimala\Metrics\adjacentCohesion;
use function Lipimala\Metrics\burrowsDelta;
use function Lipimala\Metrics\comparatorNovelty;
use function Lipimala\Metrics\constraintInformation;
use function Lipimala\Metrics\constraintSatisfaction;
use function Lipimala\Metrics\cosineSimilarity;
use function Lipimala\Metrics\hdD;
use function Lipimala\Metrics\herdanC;
use function Lipimala\Metrics\honoreR;
use function Lipimala\Metrics\jaccardSimilarity;
use function Lipimala\Metrics\lengthDispersion;
use function Lipimala\Metrics\maasASquared;
use function Lipimala\Metrics\mtld;
use function Lipimala\Metrics\ndcgAtK;
use function Lipimala\Metrics\ngramNovelty;
use function Lipimala\Metrics\ngramStatistics;
use function Lipimala\Metrics\precisionAtK;
use function Lipimala\Metrics\rougeN;
use function Lipimala\Metrics\rougeNBestReference;
use function Lipimala\Metrics\rougeNJackknifeRecall;
use function Lipimala\Metrics\rougeNPooledRecall;
use function Lipimala\Metrics\rougeNScores;
use function Lipimala\recoverEmbeddedExactSource;
use function Lipimala\stripExactSourceMetadata;
use function Lipimala\toCanonicalDevanagariFromGujarati;
use function Lipimala\toCanonicalGujaratiFromDevanagari;
use function Lipimala\toCanonicalIastFromDevanagari;
use function Lipimala\toCanonicalIastFromGujarati;
use function Lipimala\toDevanagari;
use function Lipimala\toDevanagariFromGujarati;
use function Lipimala\toDevanagariFromIast;
use function Lipimala\toExactDevanagariFromGujarati;
use function Lipimala\toExactGujaratiFromDevanagari;
use function Lipimala\toExactIastFromDevanagari;
use function Lipimala\toExactIastFromGujarati;
use function Lipimala\toGujarati;
use function Lipimala\toGujaratiFromDevanagari;
use function Lipimala\toGujaratiFromIast;
use function Lipimala\toHunterianFromDevanagari;
use function Lipimala\toHunterianFromGujarati;
use function Lipimala\toHunterianFromGujaratiList;
use function Lipimala\toHunterianFromGujaratiResult;
use function Lipimala\toPlainEnglish;
use function Lipimala\toPlainEnglishFromDevanagari;
use function Lipimala\toPlainEnglishFromGujarati;
use function Lipimala\toPlainEnglishFromGujaratiList;
use function Lipimala\toPlainEnglishFromGujaratiResult;
use function Lipimala\toPlainEnglishFromIast;
use function Lipimala\Validation\adjustPValues;
use function Lipimala\Validation\aggregateFeatureUtilities;
use function Lipimala\Validation\binaryClassificationMetrics;
use function Lipimala\Validation\blandAltman;
use function Lipimala\Validation\boundaryMetrics;
use function Lipimala\Validation\brierScore;
use function Lipimala\Validation\candidateDecision;
use function Lipimala\Validation\cohenKappa;
use function Lipimala\Validation\exactPatternMatch;
use function Lipimala\Validation\fleissKappa;
use function Lipimala\Validation\kendallTauB;
use function Lipimala\Validation\observed;
use function Lipimala\Validation\spearmanRho;
use function Lipimala\Validation\weightedCohenKappa;

use const Lipimala\Verification\DEVANAGARI_SMOKE_SAMPLES;
use const Lipimala\Verification\GUJARATI_SMOKE_SAMPLES;
use const Lipimala\Verification\TRANSLITERATION_SMOKE_SAMPLES;
use const Lipimala\Verification\VEDIC_ROUND_TRIP_CASES;

final class TestFailure extends RuntimeException {}

$assertions = 0;
$tests = 0;

function same(mixed $actual, mixed $expected, string $message = ''): void
{
    global $assertions;
    ++$assertions;
    if ($actual !== $expected) {
        throw new TestFailure(
            ($message !== '' ? $message . PHP_EOL : '')
            . 'Expected: ' . var_export($expected, true) . PHP_EOL
            . 'Actual:   ' . var_export($actual, true),
        );
    }
}

function truthy(bool $condition, string $message = ''): void
{
    same($condition, true, $message);
}

function throws(callable $callback, string $message = ''): void
{
    global $assertions;
    ++$assertions;

    try {
        $callback();
    } catch (Throwable) {
        return;
    }

    throw new TestFailure($message !== '' ? $message : 'Expected exception was not thrown.');
}

function test(string $name, callable $callback): void
{
    global $tests;
    ++$tests;

    try {
        $callback();
        echo '✓ ', $name, PHP_EOL;
    } catch (Throwable $throwable) {
        fwrite(STDERR, '✗ ' . $name . PHP_EOL . $throwable->getMessage() . PHP_EOL);
        exit(1);
    }
}

/**
 * @param list<string> $sources @param list<string> $expected
 */
function assertCorpus(string $label, array $sources, array $expected, callable $convert): void
{
    same(count($sources), count($expected), "$label length");
    foreach ($sources as $index => $source) {
        same($convert($source), $expected[$index], "$label mismatch at index $index: " . json_encode($source, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}

$oracle = json_decode(file_get_contents(__DIR__ . '/oracle-data.json'), true, 512, JSON_THROW_ON_ERROR);
$directOracle = json_decode(file_get_contents(__DIR__ . '/direct-oracle.json'), true, 512, JSON_THROW_ON_ERROR);

test('PHP runtime is 8.3 or newer', static function (): void {
    truthy(PHP_VERSION_ID >= 80300, 'PHP 8.3+ is required.');
});

test('bundled Unicode database is Unicode 17.0.0', static function (): void {
    same(UnicodeData::VERSION, '17.0.0');
    same(Unicode::nfd('ṛ'), "r\u{0323}");
    same(Unicode::nfc("r\u{0323}"), 'ṛ');
});

test('default profiles are extendedIndic', static function (): void {
    same((new IastToDevanagariOptions)->profile, DevanagariRomanizationProfile::EXTENDED_INDIC);
    same((new IastToGujaratiOptions)->profile, GujaratiRomanizationProfile::EXTENDED_INDIC);
    same((new IastPlainEnglishOptions)->profile, PlainEnglishRomanizationProfile::EXTENDED_INDIC);
});

test('Gujarati direct Plain-English is source-aware', static function (): void {
    $cases = [
        'આજ' => 'aaj',
        'મારે' => 'maare',
        'ઓરડે' => 'orade',
        'નટવર' => 'natvar',
        'સમાચાર' => 'samaachaar',
        'ધર્મકુમાર' => 'dharmakumaar',
        'ગુલાબના' => 'gulaabnaa',
        'હીરની' => 'heernee',
        'અમૂલ્ય' => 'amoolya',
        'ધન્ય' => 'dhanya',
        'રૂમાલ' => 'roomaal',
        'શું' => 'shun',
        'ક્યાં' => 'kyaan',
    ];
    foreach ($cases as $source => $expected) {
        same(toPlainEnglishFromGujarati($source), $expected, $source);
    }
});

test('Gujarati direct Hunterian applies Gujarati schwa rules without Hindi v-to-w leakage', static function (): void {
    $cases = [
        'નટવર' => 'natvar',
        'સમાચાર' => 'samachar',
        'ધર્મકુમાર' => 'dharmakumar',
        'સર્વે' => 'sarve',
        'શોભતા' => 'shobhta',
        'રેશમી' => 'reshmi',
        'સૂંથણલી' => 'sunthanli',
    ];
    foreach ($cases as $source => $expected) {
        same(toHunterianFromGujarati($source), $expected, $source);
    }

    same(toHunterianFromGujarati('સર્વે swan twin'), 'sarve swan twin');
    same(toHunterianFromGujarati('દુઃખ'), 'dukh');
});

test('direct Brahmic transcription preserves pre-existing Latin spans exactly', static function (): void {
    $latin = 'cat chocolate camera JavaScript café Kṛṣṇa Kr̥ṣṇa John’s ‘quote’';
    same(toPlainEnglishFromGujarati("ગુજરાત {$latin}"), "gujaraat {$latin}");
    same(toHunterianFromGujarati("ગુજરાત {$latin}"), "gujarat {$latin}");
    same(toPlainEnglishFromDevanagari("भारत {$latin}"), "bhaarat {$latin}");
    same(toHunterianFromDevanagari("भारत {$latin}"), "bharat {$latin}");
});

test('Devanagari direct transcription applies Hindi schwa deletion with Sanskrit override', static function (): void {
    same(toPlainEnglishFromDevanagari('कानपुर'), 'kaanpur');
    same(toPlainEnglishFromDevanagari('सरकार'), 'sarkaar');
    same(toPlainEnglishFromDevanagari('अहमद'), 'ahmad');
    same(toPlainEnglishFromDevanagari('धर्म'), 'dharm');
    same(toPlainEnglishFromGujarati('ધર્મ'), 'dharm');
    same(toHunterianFromDevanagari('कानपुर'), 'kanpur');
    same(toHunterianFromDevanagari('सरकार'), 'sarkar');
    same(
        toPlainEnglishFromDevanagari('कानपुर', new BrahmicPlainEnglishOptions(language: BrahmicLanguage::SANSKRIT)),
        'kaanapura',
    );
    same(
        toPlainEnglishFromDevanagari('धर्म', new BrahmicPlainEnglishOptions(language: BrahmicLanguage::SANSKRIT)),
        'dharma',
    );
});

test('Brahmic direct options control schwa, vowel length, and terminal anusvara', static function (): void {
    same(
        toPlainEnglishFromGujarati('નટવર', new BrahmicPlainEnglishOptions(schwaDeletion: BrahmicSchwaDeletionPolicy::NONE)),
        'natavara',
    );
    same(
        toPlainEnglishFromGujarati('આજ', new BrahmicPlainEnglishOptions(vowelLength: BrahmicVowelLengthPolicy::COLLAPSE)),
        'aj',
    );
    same(
        toPlainEnglishFromGujarati('શું', new BrahmicPlainEnglishOptions(terminalAnusvara: TerminalAnusvaraPolicy::DROP)),
        'shu',
    );
});

test('Gujarati natural readable style applies morphology and phonology', static function (): void {
    $natural = new BrahmicPlainEnglishOptions(
        vowelLength: BrahmicVowelLengthPolicy::SMART,
        readableStyle: BrahmicReadableStyle::NATURAL,
    );
    $cases = [
        'જેટલાં' => 'jetla',
        'તેટલા' => 'tetla',
        'બ્રહ્માંડમાં' => 'brahmandma',
        'શ્વેતદ્વીપ' => 'shwetdweep',
        'સ્વરૂપ' => 'swaroop',
        'નારાયણઘાટે' => 'narayanghate',
        'સતયુગ' => 'satyug',
        'ઋતુ' => 'rutu',
        'શુકલપક્ષ' => 'shuklapaksh',
        'ચાર' => 'chaar',
        'માસ' => 'maas',
        'કાળ' => 'kaal',
        'આવીને' => 'aavine',
        'મન્વંતરમાં' => 'manvantarma',
        'દુર્વાસાના' => 'durvasana',
        'શાપથી' => 'shaapthi',
        'અક્ષરધામમાં' => 'akshardhamma',
        'કૃષ્ણ' => 'krishna',
        'કર્યું' => 'karyu',
    ];
    foreach ($cases as $source => $expected) {
        same(toPlainEnglishFromGujarati($source, $natural), $expected, $source);
    }

    same(
        toHunterianFromGujarati('શ્વેતદ્વીપ મન્વંતરમાં દુર્વાસાના', $natural),
        'shwetdweep manvantarma durvasana',
    );
    same(
        toPlainEnglishFromGujaratiList(['શ્વેતદ્વીપ', 'બ્રહ્માંડમાં', 'ઋતુ'], $natural),
        ['shwetdweep', 'brahmandma', 'rutu'],
    );
});

test('Gujarati natural readable style handles a full prose paragraph deterministically', static function (): void {
    $natural = new BrahmicPlainEnglishOptions(
        vowelLength: BrahmicVowelLengthPolicy::SMART,
        readableStyle: BrahmicReadableStyle::NATURAL,
    );
    $source = 'પછી તે ધર્મ જેટલાં બ્રહ્માંડ તેટલા સ્વરૂપ ધારણ કરીને દરેક બ્રહ્માંડમાં ગયા. તે શ્વેતદ્વીપ પાસે વિશ્વકર્મા દ્વારા વિષ્ણુપુર રચાવીને તેમાં રહે છે. ધર્મ એ વિષ્ણુપુરમાંથી મૂર્તિ સહિત સાબરમતીને કાંઠે (નારાયણઘાટે) આવીને દશ વર્ષ તપ કર્યું. તે સમયે વારાહ કલ્પ, સ્વયંભૂ, મન્વંતર, પ્રથમનો સતયુગ, પ્રભવ વર્ષ, ઉત્તરાયન કાળ, વસંત ઋતુ, ચૈત્ર માસ, શુકલપક્ષ, એકાદશી, બ્રાહ્મમુહૂર્ત અને રવિવારને દિવસે નર,નારાયણ, હરિ, કૃષ્ણ એ ચાર સ્વરૂપે પ્રગટ થાતા હવા.ચાક્ષુષ મન્વંતરમાં દુર્વાસાના શાપથી પ્રલય થયો. ત્યારે નરનારાયણ સ્વધામ-બ્રહ્મધામ પધાર્યા અને ધર્મ - મૂર્તિ અક્ષરધામમાં પધાર્યાં.';
    $expected = 'pachhi te dharm jetla brahmand tetla swaroop dharan karine darek brahmandma gaya. te shwetdweep paase vishwakarma dwaara vishnupur rachavine tema rahe chhe. dharm e vishnupurmathi murti sahit sabarmatine kanthe (narayanghate) aavine dash varsh tap karyu. te samaye varah kalp, swayambhu, manvantar, prathamno satyug, prabhav varsh, uttarayan kaal, vasant rutu, chaitra maas, shuklapaksh, ekadashi, brahmamuhurt ane ravivarne divase nar,narayan, hari, krishna e chaar swaroope pragat thaata hava.chakshush manvantarma durvasana shaapthi pralay thayo. tyaare narnarayan swadham-brahmadham padharya ane dharm - murti akshardhamma padharya.';
    same(toPlainEnglishFromGujarati($source, $natural), $expected);
});

test('Gujarati natural readable style is opt-in and canonical reverse stays unchanged', static function (): void {
    $natural = new BrahmicPlainEnglishOptions(
        vowelLength: BrahmicVowelLengthPolicy::SMART,
        readableStyle: BrahmicReadableStyle::NATURAL,
    );
    same(toPlainEnglishFromGujarati('શ્વેતદ્વીપ'), 'shvetadveep');
    same(toPlainEnglishFromGujarati('શ્વેતદ્વીપ', $natural), 'shwetdweep');
    same(toCanonicalIastFromGujarati('શ્વેતદ્વીપ'), 'śvetadvīpa');
    same(toPlainEnglishFromGujarati('ગુજરાત Shwetdweep', $natural), 'gujarat Shwetdweep');
});

test('natural readable style resolves compound schwa, suffixes, and Hindi infinitives', static function (): void {
    $natural = new BrahmicPlainEnglishOptions(
        vowelLength: BrahmicVowelLengthPolicy::SMART,
        readableStyle: BrahmicReadableStyle::NATURAL,
    );
    foreach ([
        'ગાંધીનગર' => 'gandhinagar',
        'ભાવનગર' => 'bhavnagar',
        'જામનગર' => 'jamnagar',
        'નારાયણઘાટે' => 'narayanghate',
        'વર્ષથી' => 'varshthi',
        'ધર્મથી' => 'dharmthi',
        'ઘરથી' => 'gharthi',
        'પરથી' => 'parthi',
        'પરત' => 'parat',
        'વર્ષમાં' => 'varshma',
        'કંઈ' => 'kai',
        'કંઈક' => 'kaik',
        'ક્યાં' => 'kyaan',
        'ત્યાં' => 'tyaan',
        'જ્યાં' => 'jyaan',
        'પધાર્યાં' => 'padharya',
        'કાળમાં' => 'kaalma',
        'મારી' => 'maari',
        'માટે' => 'maate',
        'રાત' => 'raat',
        'રાત્રે' => 'ratre',
        'ચારણ' => 'charan',
        'માર્ગ' => 'marg',
        'ગૃહ' => 'grih',
        'દીકરો' => 'dikro',
        'દીકરી' => 'dikri',
        'અમદાવાદ' => 'amdavad',
        'રાજકોટ' => 'rajkot',
        'નર્મદા' => 'narmada',
        'મિત્ર' => 'mitra',
        'ચક્ર' => 'chakra',
        'વિશ્વ' => 'vishwa',
        'મનુષ્ય' => 'manushya',
        'ચૈત્ર' => 'chaitra',
        'હું' => 'hu',
        'જોઈએ' => 'joie',
        'ગુજરાતી' => 'gujarati',
    ] as $source => $expected) {
        same(toPlainEnglishFromGujarati($source, $natural), $expected, $source);
    }

    $hindi = new BrahmicPlainEnglishOptions(
        language: BrahmicLanguage::HINDI,
        vowelLength: BrahmicVowelLengthPolicy::SMART,
        readableStyle: BrahmicReadableStyle::NATURAL,
    );
    foreach ([
        'देखना' => 'dekhna',
        'बोलना' => 'bolna',
        'लिखना' => 'likhna',
        'समझना' => 'samajhna',
        'सुनना' => 'sunana',
        'गणना' => 'ganana',
        'गन्ना' => 'ganna',
        'योजना' => 'yojna',
        'गांधीनगर' => 'gandhinagar',
        'अनगिनत' => 'anginat',
        'लड़का' => 'ladka',
        'लड़की' => 'ladki',
        'पढ़ना' => 'padhna',
        'थोड़ा' => 'thoda',
        'हूँ' => 'hoon',
        'चाहिए' => 'chahiye',
        'महल' => 'mahal',
        'जितना' => 'jitna',
        'अपना' => 'apna',
        'पहला' => 'pahla',
        'आदमी' => 'aadmi',
        'मित्र' => 'mitra',
        'धर्म' => 'dharm',
        'द्वार' => 'dwaar',
        'चार' => 'chaar',
        'गृह' => 'grih',
    ] as $source => $expected) {
        same(toPlainEnglishFromDevanagari($source, $hindi), $expected, $source);
    }

    same(toPlainEnglishFromDevanagari('गांधीनगर'), 'gaandheengar');
    same(toPlainEnglishFromDevanagari('लड़का'), 'larakaa');
    same(toPlainEnglishFromGujarati('ગૃહ'), 'griha');
});

test('natural readable presentation can capitalize sentences and override project spellings', static function (): void {
    $natural = new BrahmicPlainEnglishOptions(
        vowelLength: BrahmicVowelLengthPolicy::SMART,
        readableStyle: BrahmicReadableStyle::NATURAL,
        capitalizeSentenceStarts: true,
        readableWordOverrides: [
            'shwetdweep' => 'Shwetdweep',
            'dharm' => 'Dharm',
            'vishwakarma' => 'Vishwakarma',
        ],
    );

    same(
        toPlainEnglishFromGujarati('પછી ધર્મ ગયો. તે શ્વેતદ્વીપ પાસે વિશ્વકર્મા હતા.', $natural),
        'Pachhi Dharm gayo. Te Shwetdweep paase Vishwakarma hata.',
    );
    same(
        toPlainEnglishFromGujarati('ગુજરાત ExistingName. પછી', $natural),
        'Gujarat ExistingName. Pachhi',
    );
});

test('Brahmic SMART vowel length is contextual across Gujarati and Devanagari', static function (): void {
    $phrase = 'આજ મારે શ્વેતદ્વીપ સ્વરૂપ ધારણ કરીને ચાર માસ';
    same(
        toPlainEnglishFromGujarati($phrase, new BrahmicPlainEnglishOptions(
            vowelLength: BrahmicVowelLengthPolicy::COLLAPSE,
            readableStyle: BrahmicReadableStyle::NATURAL,
        )),
        'aj mare shwetdwip swarup dharan karine char mas',
    );
    same(
        toPlainEnglishFromGujarati($phrase, new BrahmicPlainEnglishOptions(
            vowelLength: BrahmicVowelLengthPolicy::DOUBLE,
            readableStyle: BrahmicReadableStyle::NATURAL,
        )),
        'aaj maare shwetdweep swaroop dhaaran kareene chaar maas',
    );
    same(
        toPlainEnglishFromGujarati($phrase, new BrahmicPlainEnglishOptions(
            vowelLength: BrahmicVowelLengthPolicy::SMART,
            readableStyle: BrahmicReadableStyle::NATURAL,
        )),
        'aaj maare shwetdweep swaroop dharan karine chaar maas',
    );

    $hindi = new BrahmicPlainEnglishOptions(
        language: BrahmicLanguage::HINDI,
        vowelLength: BrahmicVowelLengthPolicy::SMART,
        readableStyle: BrahmicReadableStyle::NATURAL,
    );
    foreach ([
        'श्वेतद्वीप' => 'shwetdweep',
        'स्वरूप' => 'swaroop',
        'सतयुग' => 'satyug',
        'ऋतु' => 'ritu',
        'शुकलपक्ष' => 'shuklapaksh',
        'चार' => 'chaar',
        'मास' => 'maas',
        'काल' => 'kaal',
        'धारण' => 'dharan',
        'ब्रह्मांड में' => 'brahmand men',
        'नारायणघाटे' => 'narayanghate',
    ] as $source => $expected) {
        same(toPlainEnglishFromDevanagari($source, $hindi), $expected, $source);
    }

    $gujaratiInDevanagari = new BrahmicPlainEnglishOptions(
        language: BrahmicLanguage::GUJARATI,
        vowelLength: BrahmicVowelLengthPolicy::SMART,
        readableStyle: BrahmicReadableStyle::NATURAL,
    );
    same(toPlainEnglishFromDevanagari('ऋतु', $gujaratiInDevanagari), 'rutu');

    $sanskrit = new BrahmicPlainEnglishOptions(
        language: BrahmicLanguage::SANSKRIT,
        vowelLength: BrahmicVowelLengthPolicy::SMART,
        readableStyle: BrahmicReadableStyle::NATURAL,
    );
    same(toPlainEnglishFromDevanagari('धर्म', $sanskrit), 'dharma');
    same(toPlainEnglishFromDevanagari('श्वेतद्वीप', $sanskrit), 'shvetadveepa');
    same(toPlainEnglishFromDevanagari('स्वरूप', $sanskrit), 'svaroopa');
});

test('SMART vowel length follows syllable shape instead of a stem list', static function (): void {
    $natural = new BrahmicPlainEnglishOptions(
        vowelLength: BrahmicVowelLengthPolicy::SMART,
        readableStyle: BrahmicReadableStyle::NATURAL,
    );
    foreach ([
        'નામ' => 'naam',
        'દૂધ' => 'doodh',
        'ફૂલ' => 'phool',
        'પાસે' => 'paase',
        'કાળજી' => 'kaalji',
        'નીચે' => 'neeche',
        'મા' => 'ma',
        'ના' => 'na',
        'કા' => 'ka',
        'આશીર્વાદ' => 'aashirvad',
        'ગુલાબ' => 'gulab',
        'પ્રદીપ' => 'pradeep',
        'ચાલીસ' => 'chalees',
        'માર્ગ' => 'marg',
        'ધારણ' => 'dharan',
        'કરીને' => 'karine',
    ] as $source => $expected) {
        same(toPlainEnglishFromGujarati($source, $natural), $expected, $source);
    }

    $hindi = new BrahmicPlainEnglishOptions(
        language: BrahmicLanguage::HINDI,
        vowelLength: BrahmicVowelLengthPolicy::SMART,
        readableStyle: BrahmicReadableStyle::NATURAL,
    );
    foreach ([
        'नाम' => 'naam',
        'दूध' => 'doodh',
        'नीचे' => 'neeche',
        'द्वार' => 'dwaar',
        'का' => 'ka',
        'माँ' => 'maan',
        'जाना' => 'jaana',
        'कहीं' => 'kaheen',
        'हूँ' => 'hoon',
        'रूप' => 'roop',
    ] as $source => $expected) {
        same(toPlainEnglishFromDevanagari($source, $hindi), $expected, $source);
    }
});

test('natural SMART keeps stem length across open endings and nasal codas', static function (): void {
    $natural = new BrahmicPlainEnglishOptions(
        vowelLength: BrahmicVowelLengthPolicy::SMART,
        readableStyle: BrahmicReadableStyle::NATURAL,
    );
    foreach ([
        'રૂપમાં' => 'roopama',
        'સ્વરૂપમાં' => 'swaroopama',
        'સ્વરૂપથી' => 'swaroopthi',
        'સ્વરૂપને' => 'swaroopne',
        'સ્વરૂપે' => 'swaroope',
        'શ્વેતદ્વીપમાં' => 'shwetdweepama',
        'શ્વેતદ્વીપથી' => 'shwetdweepthi',
        'મારેથી' => 'maarethi',
        'પાસેથી' => 'paasethi',
        'પાસેના' => 'paasena',
        'પાસેથીના' => 'paasethina',
        'નીચેથી' => 'neechethi',
        'ચારમાં' => 'chaarma',
        'નામમાં' => 'naamma',
        'કરીને' => 'karine',
        'એકાદશી' => 'ekadashi',
        'રાત્રે' => 'ratre',
        'દીકરો' => 'dikro',
        'મૂર્તિ' => 'murti',
        'કાંઠે' => 'kanthe',
    ] as $source => $expected) {
        same(toPlainEnglishFromGujarati($source, $natural), $expected, $source);
    }

    $hindi = new BrahmicPlainEnglishOptions(
        language: BrahmicLanguage::HINDI,
        vowelLength: BrahmicVowelLengthPolicy::SMART,
        readableStyle: BrahmicReadableStyle::NATURAL,
    );
    foreach ([
        'हूँगा' => 'hoonga',
        'देखूँगा' => 'dekhoonga',
        'देखूंगा' => 'dekhoonga',
        'राष्ट्रपति' => 'rashtrapati',
        'सप्ताह' => 'saptah',
        'चाहिए' => 'chahiye',
        'जाना' => 'jaana',
        'मूर्ति' => 'murti',
        'कांटे' => 'kante',
    ] as $source => $expected) {
        same(toPlainEnglishFromDevanagari($source, $hindi), $expected, $source);
    }

    same(toPlainEnglishFromDevanagari('राष्ट्रपति'), 'raashtrapati');
    $sanskrit = new BrahmicPlainEnglishOptions(
        language: BrahmicLanguage::SANSKRIT,
        vowelLength: BrahmicVowelLengthPolicy::SMART,
        readableStyle: BrahmicReadableStyle::NATURAL,
    );
    same(toPlainEnglishFromDevanagari('राष्ट्रपति', $sanskrit), 'raashtrapati');
});

test('Brahmic options preserve the 1.1 positional constructor shape', static function (): void {
    $options = new BrahmicPlainEnglishOptions(
        BrahmicLanguage::GUJARATI,
        BrahmicSchwaDeletionPolicy::LANGUAGE,
        BrahmicVowelLengthPolicy::COLLAPSE,
        TerminalAnusvaraPolicy::DROP,
        AynPolicy::APOSTROPHE,
        JnaPolicy::GYA,
        NyaPolicy::NA,
        GlottalStopPolicy::REMOVE,
        true,
        true,
        true,
        false,
        false,
        true,
    );

    same($options->useWForVAfterConsonants, true);
    same($options->readableStyle, BrahmicReadableStyle::LEGACY);
    same($options->capitalizeSentenceStarts, false);
    same($options->readableWordOverrides, []);
});

test('bulk Brahmic direct APIs are exported', static function (): void {
    same(toPlainEnglishFromGujaratiList(['આજ', 'નટવર']), ['aaj', 'natvar']);
    same(toHunterianFromGujaratiList(['સમાચાર', 'સર્વે']), ['samachar', 'sarve']);
});

test('direct result envelopes retain the exact Brahmic source', static function (): void {
    $plain = toPlainEnglishFromGujaratiResult('આજ મારે');
    same($plain->original, 'આજ મારે');
    same($plain->restoreOriginal(), 'આજ મારે');
    same($plain->rendered, 'aaj maare');
    same($plain->profile, TransliterationProfile::PLAIN_ENGLISH);

    $hunterian = toHunterianFromGujaratiResult('સમાચાર');
    same($hunterian->restoreOriginal(), 'સમાચાર');
    same($hunterian->rendered, 'samachar');
    same($hunterian->profile, TransliterationProfile::HUNTERIAN);
});

test('canonical Gujarati and legacy IAST Hunterian behavior remain unchanged', static function (): void {
    same(toCanonicalIastFromGujarati('સમાચાર'), 'samācāra');
    $hunterian = new IastPlainEnglishOptions(profile: PlainEnglishRomanizationProfile::HUNTERIAN);
    same(toPlainEnglishFromIast('Sarasvatī', $hunterian), 'Saraswati');
    same(toPlainEnglishFromIast('Rāma', $hunterian), 'Ram');
});

test('Unicode 18.0 Brahmic repertoire: rare Devanagari characters', static function (): void {
    same(toCanonicalIastFromDevanagari('ऩ'), 'ṉa');
    same(toCanonicalIastFromDevanagari('ऱ'), 'ṟa');
    same(toCanonicalIastFromDevanagari('क़'), 'qa');
    same(toCanonicalIastFromDevanagari('ख़'), 'xa');
    same(toCanonicalIastFromDevanagari('ग़'), 'ġa');
    same(toCanonicalIastFromDevanagari('ज़'), 'za');
    same(toCanonicalIastFromDevanagari('ड़'), 'ṛa');
    same(toCanonicalIastFromDevanagari('ढ़'), 'ṛha');
    same(toCanonicalIastFromDevanagari('फ़'), 'fa');
    same(toCanonicalIastFromDevanagari('य़'), 'ẏa');
    same(toCanonicalIastFromDevanagari('च़'), 'ċa');
    same(toPlainEnglishFromDevanagari('च़'), 'tsa');
    same(toHunterianFromDevanagari('च़'), 'tsa');
    same(toDevanagariFromIast('ċa'), 'च़');
    $preserve = new ScriptToIastOptions(inputNormalization: UnicodeNormalizationForm::PRESERVE);
    same(toCanonicalIastFromDevanagari('क़', $preserve), 'qa');
    same(toCanonicalIastFromDevanagari('ड़', $preserve), 'ṛa');
    same(toCanonicalIastFromDevanagari('ऀ'), "\u{0310}");
    same(toCanonicalIastFromDevanagari('॓'), "\u{0300}");
    same(toCanonicalIastFromDevanagari('॔'), "\u{0301}");
    same(toCanonicalIastFromDevanagari('ॕ'), 'ē');
    same(toPlainEnglishFromDevanagari('ऻ'), 'ooe');
    same(toPlainEnglishFromDevanagari('ॕ'), 'ee');
    same(toPlainEnglishFromDevanagari('ॴ'), 'ooe');
    same(toPlainEnglishFromDevanagari('॒॑᳚'), '');
    same(toPlainEnglishFromDevanagari('हाँ'), 'haan');
    same(toHunterianFromDevanagari('हाँ'), 'han');
    same(toPlainEnglishFromGujarati('હાઁ'), 'haan');
    same(toPlainEnglishFromDevanagari('़्'), '');
    same(toPlainEnglishFromGujarati('઼્ૺૻૼ૽૾૿'), '');
    same(toCanonicalIastFromDevanagari('कॎ'), 'ke');
    same(toCanonicalIastFromDevanagari('कॎे'), 'kai');
    same(toCanonicalIastFromDevanagari('कॎा'), 'ko');
    same(toCanonicalIastFromDevanagari('कॎो'), 'kau');
    same(toPlainEnglishFromDevanagari('कॎे'), 'kai');
    same(toHunterianFromDevanagari('कॎो'), 'kau');
    same(toCanonicalIastFromDevanagari('॰'), '॰');
    same(toCanonicalIastFromDevanagari('ॱ'), 'ॱ');
});

test('Unicode 18.0 Brahmic repertoire: Devanagari Extended vowels and sacred signs', static function (): void {
    same(toCanonicalIastFromDevanagari('ꣾ'), 'aĭ');
    same(toCanonicalIastFromDevanagari('कꣿ'), 'kaĭ');
    same(toPlainEnglishFromDevanagari('कꣿ'), 'kai');
    same(toPlainEnglishFromDevanagari('ꣾ'), 'ai');
    same(toHunterianFromDevanagari('ꣾ'), 'ai');
    same(toCanonicalIastFromDevanagari('ꣽ'), 'oṃ');
    same(toPlainEnglishFromDevanagari('ꣽ'), 'om');
    same(toPlainEnglishFromDevanagari('ॐ'), 'om');
    same(toPlainEnglishFromGujarati('ૐ'), 'om');
    same(toHunterianFromDevanagari('ॐ'), 'om');
    same(toCanonicalIastFromDevanagari('a꣼b'), 'a꣼b');
    same(toCanonicalIastFromDevanagari('a꣡'), 'a꣡');
    same(toPlainEnglishFromGujarati('a꣡'), 'a');
    same(toCanonicalIastFromDevanagari('ꣲ'), 'ṃꣲ');
    same(toCanonicalIastFromDevanagari('ꣴ'), 'ṃṃꣴ');
    same(toCanonicalIastFromDevanagari('ꣷ'), "ṃ'ꣷ");
    same(toPlainEnglishFromDevanagari('कꣲ'), 'kan');
    same(toHunterianFromDevanagari('कꣴ'), 'kann');
    same((bool) preg_match('/[ꣲ-ꣷ]/u', toPlainEnglishFromDevanagari('कꣲꣴꣷ')), false, 'special nasal signs do not leak into Plain');
    same(toCanonicalIastFromDevanagari('राम꣸'), 'rāma꣸');
    same(toPlainEnglishFromDevanagari('राम꣸'), 'raam꣸');
});

test('Unicode 18.0 Brahmic repertoire: Vedic Extensions keep their segments', static function (): void {
    same(toCanonicalIastFromDevanagari('क᳐'), 'ka᳐');
    same(toPlainEnglishFromDevanagari('क᳐'), 'ka');
    $preserveVedic = new BrahmicPlainEnglishOptions(preserveVedicAccentMarks: true);
    same(toCanonicalIastFromDevanagari('क⃰'), 'ka⃰');
    same(toPlainEnglishFromDevanagari('क⃰'), 'ka');
    same(toPlainEnglishFromDevanagari('क⃰', $preserveVedic), 'ka⃰');
    same(toPlainEnglishFromDevanagari('क॑', $preserveVedic), "ka\u{0301}");
    $visarga = toCanonicalIastFromDevanagari('देवः᳣');
    same(str_contains($visarga, 'ḥ'), true, 'visarga kept');
    same(str_contains($visarga, '᳣'), true, 'mark kept');
    same(str_contains(toPlainEnglishFromDevanagari('देवः᳣'), '᳣'), false, 'mark dropped in plain');
    same(toCanonicalIastFromDevanagari('ᳩ'), 'ṃᳩ');
    same(toCanonicalIastFromDevanagari('ᳺ'), 'ṃᳺ');
    same(toCanonicalIastFromDevanagari('ᳲ'), 'ḥᳲ');
    same(toCanonicalIastFromDevanagari('ᳵ'), 'ḫᳵ');
    same(toCanonicalIastFromDevanagari('ᳶ'), 'fᳶ');
    same(toCanonicalIastFromDevanagari('ॻ'), 'ɠa');
    same(toCanonicalIastFromDevanagari('ॼ'), 'ʄa');
    same(toCanonicalIastFromDevanagari('ॾ'), 'ɗa');
    same(toCanonicalIastFromDevanagari('ॿ'), 'ɓa');
    same(toCanonicalIastFromDevanagari('𑬊'), 'ɗa');
    same(toPlainEnglishFromDevanagari('ॻॼॾॿ'), 'gajadab');
    same(toDevanagariFromIast('ɠa'), 'ॻ');
    same(toDevanagariFromIast('ʄa'), 'ॼ');
    same(toCanonicalIastFromDevanagari('𑬀'), '𑬀');
    same(toCanonicalIastFromDevanagari('꠱'), '꠱');
    same(toCanonicalIastFromDevanagari('राम꠱'), 'rāma꠱');
    same(toPlainEnglishFromDevanagari('राम꠱'), 'raam꠱');
    same(toCanonicalIastFromDevanagari("क\u{200D}"), 'ka');
    same(toCanonicalIastFromDevanagari("क\u{200C}"), 'ka');
});

test('Unicode 18.0 Brahmic repertoire: Gujarati Arabic-transliteration marks', static function (): void {
    same(toCanonicalIastFromGujarati('કૺ'), 'k');
    same(toPlainEnglishFromGujarati('કૺ'), 'k');
    same(toHunterianFromGujarati('કૺ'), 'k');
    same(toCanonicalIastFromGujarati('અૺ'), 'a');
    same(toPlainEnglishFromGujarati('અૺ'), 'a');
    same(toCanonicalIastFromGujarati('કુૺ'), 'ku');
    same(toPlainEnglishFromGujarati('કુૺ'), 'ku');
    same(toCanonicalIastFromGujarati('નૻ'), 'nna');
    same(toCanonicalIastFromGujarati('ઇનૻ'), 'inna');
    same(toCanonicalIastFromGujarati('નૻૺ'), 'nn');
    same(toPlainEnglishFromGujarati('નૻ'), 'nna');
    same(toPlainEnglishFromGujarati('નૻૺ'), 'nn');
    same(toCanonicalIastFromGujarati('કૼ'), 'kā');
    same(toPlainEnglishFromGujarati('કૼ'), 'kaa');
    same(toHunterianFromGujarati('કૼ'), 'ka');
    same(toCanonicalIastFromGujarati('કુૼ'), 'kū');
    same(toPlainEnglishFromGujarati('કુૼ'), 'koo');
    same(toHunterianFromGujarati('કુૼ'), 'ku');
    same(toCanonicalIastFromGujarati('સ૾'), 'tha');
    same(toCanonicalIastFromGujarati('ઝ૾'), 'dha');
    same(toCanonicalIastFromGujarati('ઝ૿'), 'ẓa');
    same(toCanonicalIastFromGujarati('ક૽'), 'qa');
    same(toCanonicalIastFromGujarati('હ૽ૺ'), 'ħ');
    same(toPlainEnglishFromGujarati('સ૾'), 'tha');
    same(toHunterianFromGujarati('ઝ૿'), 'za');
    same(toCanonicalIastFromGujarati('ક૽ુ'), 'qu');
    same(toCanonicalIastFromGujarati('કુ૽'), 'qu');
    same(toCanonicalIastFromGujarati('વએઝા૾'), 'vaedhā');
    same(toCanonicalIastFromGujarati('ક૽ૺ'), 'q');
    same(toCanonicalIastFromGujarati('સ૾ૻ'), 'ththa');
    same(toCanonicalIastFromGujarati('સ૾ૻૺ'), 'thth');
    same(toCanonicalIastFromGujarati('અ૽'), 'ʿa');
    same(toCanonicalIastFromGujarati('ઇ૽'), 'ʿi');
    same(toCanonicalIastFromGujarati('ઉ૽'), 'ʿu');
    same(toCanonicalIastFromGujarati('અ૽ૼ'), 'ʿā');
    same(toCanonicalIastFromGujarati('અૼ૽'), 'ʿā');
    same(toPlainEnglishFromGujarati('અ૽'), "'a");
    same(toPlainEnglishFromGujarati('અ૽', new BrahmicPlainEnglishOptions(ayn: AynPolicy::DROP)), 'a');
    same(toPlainEnglishFromGujarati('અ૽', new BrahmicPlainEnglishOptions(ayn: AynPolicy::PRESERVE)), 'ʿa');
    same(toCanonicalIastFromGujarati('૰'), '૰');
    same(toCanonicalIastFromGujarati('૱'), '૱');
});

test('Latin/IAST → Devanagari matches the 497-case Dart oracle', static function () use ($oracle): void {
    $options = new IastToDevanagariOptions(
        digitPolicy: IastToDevanagariDigitPolicy::CONVERT_TO_SCRIPT,
        punctuationPolicy: IastToDevanagariPunctuationPolicy::INDIC_DANDA,
    );
    assertCorpus('deva', $oracle['latin'], $oracle['expectedDeva'], static fn(string $s): string => toDevanagariFromIast($s, $options));
});

test('Latin/IAST → Gujarati matches the 497-case Dart oracle', static function () use ($oracle): void {
    $options = new IastToGujaratiOptions(
        digitPolicy: IastToGujaratiDigitPolicy::CONVERT_TO_SCRIPT,
        punctuationPolicy: IastToGujaratiPunctuationPolicy::INDIC_DANDA,
    );
    assertCorpus('gujr', $oracle['latin'], $oracle['expectedGujr'], static fn(string $s): string => toGujaratiFromIast($s, $options));
});

test('Latin/IAST → plain English matches the 497-case Dart oracle', static function () use ($oracle): void {
    assertCorpus('plain', $oracle['latin'], $oracle['expectedPlain'], static fn(string $s): string => toPlainEnglishFromIast($s));
});

test('Devanagari → canonical IAST matches the 497-case Dart oracle', static function () use ($oracle): void {
    assertCorpus('deva reverse', $oracle['devaSource'], $oracle['expectedDevaReverse'], static fn(string $s): string => toCanonicalIastFromDevanagari($s));
});

test('Gujarati → canonical IAST matches the 497-case Dart oracle', static function () use ($oracle): void {
    assertCorpus('gujr reverse', $oracle['gujrSource'], $oracle['expectedGujrReverse'], static fn(string $s): string => toCanonicalIastFromGujarati($s));
});

test('all 22 Vedic Devanagari fixtures match exactly', static function (): void {
    $options = new IastToDevanagariOptions(
        digitPolicy: IastToDevanagariDigitPolicy::CONVERT_TO_SCRIPT,
        punctuationPolicy: IastToDevanagariPunctuationPolicy::INDIC_DANDA,
    );
    foreach (VEDIC_ROUND_TRIP_CASES as [$iast, $expected, $label]) {
        same(toDevanagariFromIast($iast, $options), $expected, $label);
    }
});

test('Devanagari profiles match Dart', static function (): void {
    $samples = ['ṛaka', 'ṛhaṇa', 'ḷa', 'laṛkā', 'xaṇḍa'];
    $expected = [
        DevanagariRomanizationProfile::STRICT_IAST->value => ['ऋअक', 'ऋहण', 'ऌअ', 'लऋका', 'xअण्ड'],
        DevanagariRomanizationProfile::ISO_15919_CORE->value => ['ड़क', 'ढ़ण', 'ळ', 'लड़का', 'ख़ण्ड'],
        DevanagariRomanizationProfile::EXTENDED_INDIC->value => ['ड़क', 'ढ़ण', 'ळ', 'लड़का', 'ख़ण्ड'],
    ];
    foreach (DevanagariRomanizationProfile::cases() as $profile) {
        $options = new IastToDevanagariOptions(profile: $profile);
        same(array_map(static fn(string $s): string => toDevanagariFromIast($s, $options), $samples), $expected[$profile->value], $profile->value);
    }
});

test('Gujarati profiles match Dart', static function (): void {
    $samples = ['ṛaka', 'ṛhaṇa', 'ḷa', 'laṛkā', 'xaṇḍa'];
    $expected = [
        GujaratiRomanizationProfile::STRICT_IAST->value => ['ઋઅક', 'ઋહણ', 'ઌઅ', 'લઋકા', 'xઅણ્ડ'],
        GujaratiRomanizationProfile::ISO_15919_CORE->value => ['ડ઼ક', 'ઢ઼ણ', 'ળ', 'લડ઼કા', 'ખ઼ણ્ડ'],
        GujaratiRomanizationProfile::EXTENDED_INDIC->value => ['ડ઼ક', 'ઢ઼ણ', 'ળ', 'લડ઼કા', 'ખ઼ણ્ડ'],
    ];
    foreach (GujaratiRomanizationProfile::cases() as $profile) {
        $options = new IastToGujaratiOptions(profile: $profile);
        same(array_map(static fn(string $s): string => toGujaratiFromIast($s, $options), $samples), $expected[$profile->value], $profile->value);
    }
});

test('digits, danda and OM options match Dart', static function (): void {
    same(toDevanagariFromIast('12345', new IastToDevanagariOptions(digitPolicy: IastToDevanagariDigitPolicy::CONVERT_TO_SCRIPT)), '१२३४५');
    same(toGujaratiFromIast('12345', new IastToGujaratiOptions(digitPolicy: IastToGujaratiDigitPolicy::CONVERT_TO_SCRIPT)), '૧૨૩૪૫');
    same(toDevanagariFromIast('End. Double end..', new IastToDevanagariOptions(punctuationPolicy: IastToDevanagariPunctuationPolicy::INDIC_DANDA)), 'एन्द्। दोउब्ले एन्द्।।');
    same(toGujaratiFromIast('End. Double end..', new IastToGujaratiOptions(punctuationPolicy: IastToGujaratiPunctuationPolicy::INDIC_DANDA)), 'એન્દ્। દોઉબ્લે એન્દ્।।');
    same(toDevanagariFromIast('oṃ namaḥ śivāya', new IastToDevanagariOptions(omPolicy: IastToDevanagariOmPolicy::USE_OM_SIGN)), 'ॐ नमः शिवाय');
    same(toGujaratiFromIast('oṃ namaḥ śivāya', new IastToGujaratiOptions(omPolicy: IastToGujaratiOmPolicy::USE_OM_SIGN)), 'ૐ નમઃ શિવાય');
});

test('plain-English policies and Hunterian samples match Dart', static function (): void {
    $base = ['Rāma', 'vrata', 'Kṛṣṇa', 'Lakṣmaṇa', 'yātrā'];
    $keep = new IastPlainEnglishOptions(finalA: FinalAPolicy::KEEP);
    $drop = new IastPlainEnglishOptions(finalA: FinalAPolicy::DROP);
    $jna = new IastPlainEnglishOptions(jna: JnaPolicy::JNA);
    same(array_map(static fn(string $s): string => toPlainEnglishFromIast($s, $keep), $base), ['Rama', 'vrata', 'Krishna', 'Lakshmana', 'yatra']);
    same(array_map(static fn(string $s): string => toPlainEnglishFromIast($s, $drop), $base), ['Ram', 'vrat', 'Krishn', 'Lakshman', 'yatra']);
    same(array_map(static fn(string $s): string => toPlainEnglishFromIast($s, $jna), ['jñāna', 'yajña']), ['jnan', 'yajn']);

    $hunterian = new IastPlainEnglishOptions(profile: PlainEnglishRomanizationProfile::HUNTERIAN);
    $samples = ['Rāma', 'Kṛṣṇa', 'Lakṣmaṇa', 'laṛkā', 'Rāmacandra', 'Gorakhapura', 'Sarasvatī', 'Īśvara', 'pañcāṅga', 'duḥkha', 'Devadatta', 'Jaideva', 'Kalyāṇapura', 'Nārāyaṇapura', 'Hariprasāda', 'Kṛṣṇadāsa'];
    $expected = ['Ram', 'Krishna', 'Lakshman', 'larka', 'Ramachandra', 'Gorakhapur', 'Saraswati', 'Ishwar', 'panchang', 'dukh', 'Devadatt', 'Jaidev', 'Kalyanapur', 'Narayanapur', 'Hariprasad', 'Krishnadas'];
    same(array_map(static fn(string $s): string => toPlainEnglishFromIast($s, $hunterian), $samples), $expected);
});

test('all forward option switches preserve source semantics', static function (): void {
    same(toDevanagariFromIast("a\u{036F}", new IastToDevanagariOptions(unknownLatinPolicy: IastToDevanagariUnknownLatinPolicy::PASS_THROUGH)), "अ\u{036F}");
    same(toDevanagariFromIast("a\u{036F}", new IastToDevanagariOptions(unknownLatinPolicy: IastToDevanagariUnknownLatinPolicy::BRACKET)), "अ[\u{036F}]");
    throws(static fn(): string => toDevanagariFromIast("a\u{036F}", new IastToDevanagariOptions(unknownLatinPolicy: IastToDevanagariUnknownLatinPolicy::THROW_ERROR)));
    same(toGujaratiFromIast("a\u{036F}", new IastToGujaratiOptions(unknownLatinPolicy: IastToGujaratiUnknownLatinPolicy::PASS_THROUGH)), "અ\u{036F}");
    same(toGujaratiFromIast("a\u{036F}", new IastToGujaratiOptions(unknownLatinPolicy: IastToGujaratiUnknownLatinPolicy::BRACKET)), "અ[\u{036F}]");
    throws(static fn(): string => toGujaratiFromIast("a\u{036F}", new IastToGujaratiOptions(unknownLatinPolicy: IastToGujaratiUnknownLatinPolicy::THROW_ERROR)));

    same(toDevanagariFromIast('ḷa ḷkāra', new IastToDevanagariOptions(ambiguousLPolicy: IastToDevanagariAmbiguousLPolicy::CONTEXT)), 'ळ ऌकार');
    same(toDevanagariFromIast('ḷa ḷkāra', new IastToDevanagariOptions(ambiguousLPolicy: IastToDevanagariAmbiguousLPolicy::PREFER_VOCALIC)), 'ळ ऌकार');
    same(toDevanagariFromIast('ḷa ḷkāra', new IastToDevanagariOptions(ambiguousLPolicy: IastToDevanagariAmbiguousLPolicy::PREFER_CONSONANT)), 'ळ ळ्कार');
    same(toGujaratiFromIast('ḷa ḷkāra', new IastToGujaratiOptions(ambiguousLPolicy: IastToGujaratiAmbiguousLPolicy::CONTEXT)), 'ળ ઌકાર');

    same(toDevanagariFromIast('aa ii uu rr ll'), 'अअ इइ उउ र्र् ल्ल्');
    same(toDevanagariFromIast('aa ii uu rr ll', new IastToDevanagariOptions(acceptAsciiLongVowels: true)), 'आ ई ऊ ॠ ॡ');
    same(toGujaratiFromIast('aa ii uu rr ll', new IastToGujaratiOptions(acceptAsciiLongVowels: true)), 'આ ઈ ઊ ૠ ૡ');

    same(toDevanagariFromIast('xaṇḍa', new IastToDevanagariOptions(acceptPlainXAsKha: false)), 'xअण्ड');
    same(toGujaratiFromIast('xaṇḍa', new IastToGujaratiOptions(acceptPlainXAsKha: false)), 'xઅણ્ડ');
    same(toDevanagariFromIast('weda', new IastToDevanagariOptions(acceptWAsVa: false)), 'wएद');
    same(toGujaratiFromIast('weda', new IastToGujaratiOptions(acceptWAsVa: false)), 'wએદ');
    same(toDevanagariFromIast('shakti', new IastToDevanagariOptions(acceptPlainSh: false)), 'sहक्ति');
    same(toGujaratiFromIast('shakti', new IastToGujaratiOptions(acceptPlainSh: false)), 'sહક્તિ');

    same(toDevanagariFromIast('agním'), 'अग्नि॑म्');
    same(toDevanagariFromIast('agním', new IastToDevanagariOptions(preserveVedicAccentMarks: false)), 'अग्निम्');
    same(toGujaratiFromIast('agním'), 'અગ્નિ॑મ્');
    same(toGujaratiFromIast('agním', new IastToGujaratiOptions(preserveVedicAccentMarks: false)), 'અગ્નિમ્');

    same(toDevanagariFromIast("  śiva   rāma\n kṛṣṇa  ", new IastToDevanagariOptions(collapseWhitespace: true)), 'शिव राम कृष्ण');
    same(toGujaratiFromIast("  śiva   rāma\n kṛṣṇa  ", new IastToGujaratiOptions(collapseWhitespace: true)), 'શિવ રામ કૃષ્ણ');
});

test('all plain-English option switches preserve source semantics', static function (): void {
    same(toPlainEnglishFromIast('ñāna', new IastPlainEnglishOptions(nya: NyaPolicy::NA)), 'nan');
    same(toPlainEnglishFromIast('ñāna', new IastPlainEnglishOptions(nya: NyaPolicy::NYA)), 'nyan');
    same(toPlainEnglishFromIast('ñāna', new IastPlainEnglishOptions(nya: NyaPolicy::GNA)), 'gnan');
    same(toPlainEnglishFromIast('ʔāgama'), 'agam');
    same(toPlainEnglishFromIast('ʔāgama', new IastPlainEnglishOptions(glottalStop: GlottalStopPolicy::APOSTROPHE)), "'agam");
    same(toPlainEnglishFromIast('candra chaya'), 'chandra chhaya');
    same(toPlainEnglishFromIast('candra chaya', new IastPlainEnglishOptions(convertCToCh: false)), 'candra chaya');
    same(toPlainEnglishFromIast('saṃkalpa oṃ'), 'sankalp om');
    same(toPlainEnglishFromIast('saṃkalpa oṃ', new IastPlainEnglishOptions(assimilateAnusvara: false)), 'samkalp om');
    same(toPlainEnglishFromIast("so'ham 'jñāna'"), "soham 'gyan'");
    same(toPlainEnglishFromIast("so'ham 'jñāna'", new IastPlainEnglishOptions(removeAvagraha: false)), "so'ham 'gyan'");
    same(toPlainEnglishFromIast("  śiva   rāma\n kṛṣṇa  ", new IastPlainEnglishOptions(collapseWhitespace: true)), 'shiv ram krishna');
    same(toPlainEnglishFromIast('Gorakhapura Hariprasāda', new IastPlainEnglishOptions(enableInternalSchwaSyncope: true)), 'Gorakhpur Hariprasd');
    same(toPlainEnglishFromIast('Sarasvatī'), 'Sarasvati');
    same(toPlainEnglishFromIast('Sarasvatī', new IastPlainEnglishOptions(useWForVAfterConsonants: true)), 'Saraswati');
    same(toPlainEnglishFromIast('agním agnìm'), 'agnim agnim');
    same(toPlainEnglishFromIast('agním agnìm', new IastPlainEnglishOptions(preserveVedicAccentMarks: true)), "agni\u{0301}m agni\u{0300}m");
    same(toPlainEnglishFromIast('vrata dharma', new IastPlainEnglishOptions(keepFinalAForWords: ['vrata'])), 'vrata dharma');
});

test('reverse options for unmapped characters, Vedic marks and normalization', static function (): void {
    same(toCanonicalIastFromDevanagari('वसोः॑ X €'), 'vasóḥ X €');
    same(toCanonicalIastFromDevanagari('वसोः॑ X €', new ScriptToIastOptions(preserveUnmapped: false)), 'vasóḥ');
    same(toCanonicalIastFromDevanagari('वसोः॑', new ScriptToIastOptions(preserveEncodedVedicMarks: false)), 'vasóḥ');
    same(toCanonicalIastFromDevanagari('क़', new ScriptToIastOptions(outputNormalization: UnicodeNormalizationForm::NFD)), 'qa');
    same(toCanonicalIastFromGujarati('વસોઃ॑ X €'), 'vasóḥ X €');
    same(toCanonicalIastFromGujarati('વસોઃ॑ X €', new ScriptToIastOptions(preserveUnmapped: false)), 'vasóḥ');
    same(toCanonicalIastFromGujarati('વસોઃ॑', new ScriptToIastOptions(preserveEncodedVedicMarks: false)), 'vasóḥ');
    same(toCanonicalIastFromGujarati('ક઼', new ScriptToIastOptions(outputNormalization: UnicodeNormalizationForm::NFD)), 'qa');
});

test('direct converter policies for digits, unknown characters and whitespace', static function (): void {
    same(toCanonicalGujaratiFromDevanagari('कृष्ण १२३ €'), 'કૃષ્ણ ૧૨૩ €');
    same(toCanonicalGujaratiFromDevanagari('कृष्ण १२३ €', new IndicScriptConversionOptions(digitPolicy: IndicScriptDigitPolicy::PRESERVE_SOURCE)), 'કૃષ્ણ १२३ €');
    throws(static fn(): string => toCanonicalGujaratiFromDevanagari('कृष्ण €', new IndicScriptConversionOptions(unknownPolicy: IndicScriptUnknownPolicy::THROW_ERROR)));
    same(toCanonicalGujaratiFromDevanagari("  कृष्ण   राम\n शिव  ", new IndicScriptConversionOptions(collapseWhitespace: true)), 'કૃષ્ણ રામ શિવ');
    same(toCanonicalDevanagariFromGujarati('કૃષ્ણ ૧૨૩ €'), 'कृष्ण १२३ €');
    same(toCanonicalDevanagariFromGujarati('કૃષ્ણ ૧૨૩ €', new IndicScriptConversionOptions(digitPolicy: IndicScriptDigitPolicy::PRESERVE_SOURCE)), 'कृष्ण ૧૨૩ €');
    throws(static fn(): string => toCanonicalDevanagariFromGujarati('કૃષ્ણ €', new IndicScriptConversionOptions(unknownPolicy: IndicScriptUnknownPolicy::THROW_ERROR)));
    same(toCanonicalDevanagariFromGujarati("  કૃષ્ણ   રામ\n શિવ  ", new IndicScriptConversionOptions(collapseWhitespace: true)), 'कृष्ण राम शिव');
});

test('exact Devanagari metadata round-trips every 497-case source key', static function (): void {
    $options = new IastToDevanagariOptions(embedExactSourceMetadata: true);
    foreach (TRANSLITERATION_SMOKE_SAMPLES as $index => $source) {
        $tagged = toDevanagariFromIast($source, $options);
        if ($source !== '') {
            truthy(hasEmbeddedExactSource($tagged), "metadata missing at $index");
        }

        same(toExactIastFromDevanagari($tagged), $source, "exact deva $index");
    }
});

test('exact Gujarati metadata round-trips every 497-case source key', static function (): void {
    $options = new IastToGujaratiOptions(embedExactSourceMetadata: true);
    foreach (TRANSLITERATION_SMOKE_SAMPLES as $index => $source) {
        $tagged = toGujaratiFromIast($source, $options);
        if ($source !== '') {
            truthy(hasEmbeddedExactSource($tagged), "metadata missing at $index");
        }

        same(toExactIastFromGujarati($tagged), $source, "exact gujr $index");
    }
});

test('metadata format is byte-for-byte compatible with Dart/Python/JavaScript, including isolated UTF-16 surrogate units', static function (): void {
    $source = base64_decode('S+G5m+G5o+G5h2EgLyBLcsyl4bmj4bmHYSAvIOG4q8SBbmEgLyDhuaPMgWFrdGkgLyDwkI2IIC8g7aCA', true);
    $rendered = base64_decode('4KSV4KWD4KS34KWN4KSjIC8g4KSV4KWD4KS34KWN4KSjIC8g4KSW4KS84KS+4KSoIC8g4KS34KWR4KSV4KWN4KSk4KS/IC8g8JCNiCAvIO2ggA==', true);
    $tagged = base64_decode('4KSV4KWD4KS34KWN4KSjIC8g4KSV4KWD4KS34KWN4KSjIC8g4KSW4KS84KS+4KSoIC8g4KS34KWR4KSV4KWN4KSk4KS/IC8g8JCNiCAvIO2ggPOggIHzoIGM86CBifOggZTzoICx86CAuvOggZPzoIG386CBgvOggaLzoIGI86CBrfOggY3zoIGl86CBkvOggbjzoIC186CBqPOggYHzoIGD86CBgfOggYHzoIGM86CBt/OggYHzoIGn86CBgfOggYXzoIGz86CBgfOggaPzoIGn86CBgfOggazzoIGB86CAsvOggY3zoIGl86CBkvOggbjzoIC186CBqPOggYHzoIGD86CBgfOggYHzoIGM86CBt/OggYHzoIGn86CBgfOggYPzoIGz86CBpfOggYHzoIGR86CBhvOggbXzoIGB86CBh/OggYXzoIGB86CBifOggYHzoIGB86CBtvOggYHzoIGD86CBgfOggYHzoIGZ86CBuPOggLTzoIGC86CBgfOggLLzoIGF86CBgfOggaHzoIG386CBgvOggLDzoIGB86CBh/OggavzoIGB86CBifOggYHzoIGB86CBtvOggYHzoIGD86CBgfOggYHzoIGB86CBjvOggajzoIGJ86CAs/OggbnzoIGB86CBgfOggYzzoIG386CBgfOggafzoIGB86CBgfOggYTzoIGZ86CAuvOggLTzoIGk86CBpvOggLXzoIC086CBpvOggLHzoIGl86CAuvOggLPzoICy86CAt/OggLnzoIGi86CBpPOggLXzoIGl86CBvw==', true);
    if ($source === false || $rendered === false || $tagged === false) {
        throw new TestFailure('Invalid embedded test vector.');
    }

    same(embedExactSourceMetadata($rendered, $source), $tagged);
    same(recoverEmbeddedExactSource($tagged), $source);
});

test('visible and metadata tampering invalidates exact recovery', static function (): void {
    $tagged = toDevanagariFromIast('Kṛṣṇa', new IastToDevanagariOptions(embedExactSourceMetadata: true));
    same(stripExactSourceMetadata($tagged), 'कृष्ण');
    $chars = Unicode::codePoints($tagged);
    $chars[0] = Unicode::ord('X');
    same(hasEmbeddedExactSource(Unicode::fromCodePoints($chars)), false);

    $tagged = toGujaratiFromIast('Kṛṣṇa', new IastToGujaratiOptions(embedExactSourceMetadata: true));
    $chars = Unicode::codePoints($tagged);
    $chars[count($chars) - 2] += 1;
    same(hasEmbeddedExactSource(Unicode::fromCodePoints($chars)), false);
});

test('exact round-trip envelope JSON round-trip', static function (): void {
    $result = toPlainEnglish('Kṛṣṇa ā́tman ḷa');
    $restored = TransliterationResult::fromJsonText($result->toJsonText());
    same($restored->toJson(), $result->toJson());
    same($restored->restoreOriginal(), 'Kṛṣṇa ā́tman ḷa');
});

test('Devanagari → Gujarati matches the 497-case direct JavaScript/Python oracle', static function () use ($oracle, $directOracle): void {
    assertCorpus('deva->gujr', $oracle['devaSource'], $directOracle['devaToGujr'], static fn(string $s): string => toCanonicalGujaratiFromDevanagari($s));
});

test('Gujarati → Devanagari matches the 497-case direct JavaScript/Python oracle', static function () use ($oracle, $directOracle): void {
    assertCorpus('gujr->deva', $oracle['gujrSource'], $directOracle['gujrToDeva'], static fn(string $s): string => toCanonicalDevanagariFromGujarati($s));
});

test('direct converter core, digits, Vedic and nukta mappings', static function (): void {
    same(toCanonicalGujaratiFromDevanagari('कृष्ण'), 'કૃષ્ણ');
    same(toCanonicalDevanagariFromGujarati('કૃષ્ણ'), 'कृष्ण');
    same(toCanonicalGujaratiFromDevanagari('१२३'), '૧૨૩');
    same(toCanonicalDevanagariFromGujarati('૧૨૩'), '१२३');
    same(toCanonicalGujaratiFromDevanagari('वसोः॑'), 'વસોઃ॑');
    same(toCanonicalDevanagariFromGujarati('વસોઃ॑'), 'वसोः॑');
    same(toCanonicalGujaratiFromDevanagari('क़ ख़ ग़ ज़ फ़'), 'ક઼ ખ઼ ગ઼ જ઼ ફ઼');
    same(toCanonicalDevanagariFromGujarati('ક઼ ખ઼ ગ઼ જ઼ ફ઼'), 'क़ ख़ ग़ ज़ फ़');
    same(toCanonicalGujaratiFromDevanagari('ॿक्ति'), 'બ઼ક્તિ');
    same(toCanonicalDevanagariFromGujarati('બ઼ક્તિ'), 'ॿक्ति');
    same(toCanonicalGujaratiFromDevanagari('ॹ'), 'ૹ');
    same(toCanonicalDevanagariFromGujarati('ૹ'), 'ॹ');
});

test('direct Devanagari → Gujarati exact metadata round-trips all 497 corpus items', static function (): void {
    $options = new IndicScriptConversionOptions(embedExactSourceMetadata: true);
    foreach (DEVANAGARI_SMOKE_SAMPLES as $index => $source) {
        $taggedGujarati = toCanonicalGujaratiFromDevanagari($source, $options);
        same(toExactDevanagariFromGujarati($taggedGujarati), $source, "direct d2g exact $index");
        same(toDevanagariFromGujarati($taggedGujarati), $source, "direct d2g smart $index");
    }
});

test('direct Gujarati → Devanagari exact metadata round-trips all 497 corpus items', static function (): void {
    $options = new IndicScriptConversionOptions(embedExactSourceMetadata: true);
    foreach (GUJARATI_SMOKE_SAMPLES as $index => $source) {
        $taggedDevanagari = toCanonicalDevanagariFromGujarati($source, $options);
        same(toExactGujaratiFromDevanagari($taggedDevanagari), $source, "direct g2d exact $index");
        same(toGujaratiFromDevanagari($taggedDevanagari), $source, "direct g2d smart $index");
    }
});

test('direct typed metadata rejects unrelated Latin-source metadata', static function (): void {
    $taggedLatin = toGujaratiFromIast('Kṛṣṇa', new IastToGujaratiOptions(embedExactSourceMetadata: true));
    throws(static fn(): string => toExactDevanagariFromGujarati($taggedLatin));
});

test('direct visible tampering invalidates exact recovery', static function (): void {
    $tagged = toCanonicalGujaratiFromDevanagari('कृष्ण', new IndicScriptConversionOptions(embedExactSourceMetadata: true));
    $tampered = str_replace('કૃષ્ણ', 'રામ', $tagged);
    throws(static fn(): string => toExactDevanagariFromGujarati($tampered));
});

test('perfection audit regressions', static function (): void {
    same(toDevanagariFromIast('æ'), 'ॲ');
    same(toDevanagariFromIast('kæ'), 'कॅ');
    same(toDevanagariFromIast('kævalya'), 'कॅवल्य');
    same(toDevanagariFromIast(toCanonicalIastFromDevanagari('ॲ')), 'ॲ');
    same(toGujaratiFromIast('æ'), 'ઍ');
    same(toGujaratiFromIast('kæ'), 'કૅ');

    same(toCanonicalIastFromDevanagari('ॹ'), 'zha');
    same(toDevanagariFromIast(toCanonicalIastFromDevanagari('ॹ')), 'ॹ');
    same(toCanonicalIastFromGujarati('ૹ'), 'zha');
    same(toGujaratiFromIast(toCanonicalIastFromGujarati('ૹ')), 'ૹ');
    same(toDevanagariFromIast('zha', new IastToDevanagariOptions(acceptPlainSh: false)), 'ॹ');
    same(toGujaratiFromIast('zha', new IastToGujaratiOptions(acceptPlainSh: false)), 'ૹ');

    same(toCanonicalIastFromGujarati('ઍ'), 'ê');
    same(toCanonicalIastFromGujarati('ઑ'), 'ô');
    same(toCanonicalDevanagariFromGujarati('ઍઑ'), 'ऍऑ');
    same(toCanonicalDevanagariFromGujarati('બૅન્ક'), 'बॅन्क');
    same(toCanonicalDevanagariFromGujarati('ઑફિસ'), 'ऑफिस');
    same(toGujaratiFromIast('ĕka'), 'એક');
    same(toGujaratiFromIast('ŏjas'), 'ઓજસ્');

    same(toDevanagari('oṃ', new IastToDevanagariOptions(omPolicy: IastToDevanagariOmPolicy::USE_OM_SIGN))->rendered, 'ॐ');
    same(toGujarati('oṃ', new IastToGujaratiOptions(omPolicy: IastToGujaratiOmPolicy::USE_OM_SIGN))->rendered, 'ૐ');

    same(toGujaratiFromIast('ɠa'), 'ગ઼');
    same(toGujaratiFromIast('ʄa'), 'જ઼');
    same(toGujaratiFromIast("\u{0AF0}"), '૰');
    same(toGujaratiFromIast("k\u{0AFA}"), 'કૺ');
    same(toGujaratiFromIast("n\u{0AFB}a"), 'નૻ');
    same(toGujaratiFromIast("k\u{0AFD}u"), 'ક૽ુ');

    same(toDevanagariFromIast('ē', new IastToDevanagariOptions(profile: DevanagariRomanizationProfile::STRICT_IAST, unknownLatinPolicy: IastToDevanagariUnknownLatinPolicy::PASS_THROUGH)), 'ē');
    same(toGujaratiFromIast('ē', new IastToGujaratiOptions(profile: GujaratiRomanizationProfile::STRICT_IAST, unknownLatinPolicy: IastToGujaratiUnknownLatinPolicy::BRACKET)), '[ē]');
    same(toDevanagariFromIast('kḹa', new IastToDevanagariOptions(ambiguousLPolicy: IastToDevanagariAmbiguousLPolicy::PREFER_CONSONANT)), 'कॣअ');

    $strict = new IndicScriptConversionOptions(unknownPolicy: IndicScriptUnknownPolicy::THROW_ERROR);
    same(toCanonicalGujaratiFromDevanagari("राम।राम॥क॑ख॒कॎकॎेकॎाकॎोॸ\u{0900}ꣾ", $strict), 'રામ।રામ॥ક॑ખ॒કેકૈકોકૌડઁઐ');
    same(toCanonicalDevanagariFromGujarati('રામ।રામ॥ક॑ખ॒', $strict), 'राम।राम॥क॑ख॒');
    same(toCanonicalIastFromDevanagari("क\u{FE0F}"), 'ka');
    same(toCanonicalIastFromGujarati("ક\u{FE0F}"), 'ka');

    same(toPlainEnglishFromDevanagari('गृह'), 'griha');
    same(toPlainEnglishFromGujarati('ગૃહ'), 'griha');
    same(toPlainEnglishFromIast('gṛha'), 'griha');
    same(toPlainEnglishFromIast('bṛhat'), 'brihat');

    same(toDevanagariFromIast('façade-mantra'), 'फ़सदे-मन्त्र');
    same(toDevanagariFromIast('naïve-vedānta'), 'नैवे-वेदान्त');
    same(toDevanagariFromIast('Łódź-kṣetra'), 'लो॑द्ज़्-क्षेत्र');
    same(toDevanagariFromIast("a\u{030F}"), 'अ᳚');

    $res = toDevanagari('Kṛṣṇa');
    $json = $res->toJson();
    same($json['schema'], 'indic-script-converter/1');
    $json['schema'] = 'exact round-trip-indic-transliteration/1';
    same(TransliterationResult::fromJson($json)->rendered, $res->rendered);
});

test('original scalar frequencies shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/scalar-frequencies.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $r = inspectScalarFrequencies($case['text']);
        same($r['original'], $case['text']); same($r['status'], 'observed');
        same($r['frequencies'], $case['frequencies']);
        same($r['scalarCount'], array_sum(array_column($case['frequencies'], 'count')));
    }

    $bad = inspectScalarFrequencies("\xFF");
    same($bad['status'], 'unavailable'); same($bad['frequencies'], null);
});

test('original grapheme frequencies shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/grapheme-frequencies.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $r = inspectGraphemeFrequencies($case['text']);
        same($r['original'], $case['text']); same($r['status'], 'observed');
        same($r['frequencies'], $case['frequencies']);
        same($r['graphemeCount'], array_sum(array_column($case['frequencies'], 'count')));
    }

    $bad = inspectGraphemeFrequencies("\xFF");
    same($bad['status'], 'unavailable'); same($bad['frequencies'], null);
});

test('LF-separated line fields shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/lf-lines.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $r = inspectLfLines($case['text']);
        same($r['original'], $case['text']); same($r['status'], 'observed');
        same($r['lineCount'], $case['lines']); same($r['lfCount'], $case['lf']);
        same($r['separator'], 'U+000A');
    }

    $bad = inspectLfLines("\xFF");
    same($bad['status'], 'unavailable'); same($bad['lineCount'], null);
});

test('Unicode scalar inspection', static function (): void {
    same(inspectUnicodeScalars('कि𑬀'), [
        'original' => 'कि𑬀',
        'scalarStatus' => 'observed',
        'scalarCount' => 3,
        'scalars' => [0x915, 0x93F, 0x11B00],
    ]);

    same(inspectUnicodeScalars(''), ['original' => '', 'scalarStatus' => 'observed', 'scalarCount' => 0, 'scalars' => []]);
    same(inspectUnicodeScalars("a\u{0304}॑\u{E0001}")['scalars'], [0x61, 0x304, 0x951, 0xE0001]);
    foreach (["\xED\xA0\x80", "\xED\xBF\xBF", "\xFF"] as $text) {
        same(inspectUnicodeScalars($text), ['original' => $text, 'scalarStatus' => 'unavailable', 'scalarCount' => null, 'scalars' => null]);
        same(inspectGraphemes($text), ['original' => $text, 'status' => 'unavailable', 'count' => null, 'boundaries' => null, 'clusters' => null]);
    }
});

test('Unicode 18 extended grapheme break conformance', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/grapheme-break-test.txt'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as [$scalars, $expected]) {
        $text = Unicode::fromCodePoints($scalars);
        $result = inspectGraphemes($text);
        same($result['boundaries'], $expected);
        same(implode('', $result['clusters']), $text);
    }

    same(count($cases), 853);
    same(inspectGraphemes(str_repeat('🇮', 2049))['count'], 1025);
});

test('type-token ratio and entropy retain supplied tokens', static function (): void {
    $tokens = ['राम', 'राम', 'कृष्ण', 'શિવ'];
    same(inspectTokenStatistics($tokens), ['original' => $tokens, 'tokenCount' => 4, 'typeCount' => 3, 'status' => 'observed', 'typeTokenRatio' => 0.75, 'entropyBits' => 1.5, 'hapaxCount' => 2, 'dislegomenaCount' => 1, 'hapaxTypeRatio' => 2 / 3, 'hapaxTokenRatio' => 0.5, 'dislegomenaTypeRatio' => 1 / 3, 'yuleK' => 1250.0, 'simpsonConcentration' => 1 / 6, 'simpsonDiversity' => 1 - 1 / 6]);
    same(inspectTokenStatistics([]), ['original' => [], 'tokenCount' => 0, 'typeCount' => 0, 'status' => 'unavailable', 'typeTokenRatio' => null, 'entropyBits' => null, 'hapaxCount' => 0, 'dislegomenaCount' => 0, 'hapaxTypeRatio' => null, 'hapaxTokenRatio' => null, 'dislegomenaTypeRatio' => null, 'yuleK' => null, 'simpsonConcentration' => null, 'simpsonDiversity' => null]);
    throws(static fn(): array => inspectTokenStatistics([1]));
    same(inspectTokenStatistics(['a'])['typeTokenRatio'], 1.0);
    same(inspectTokenStatistics(['a'])['simpsonConcentration'], null);
    same(inspectTokenStatistics(['a', 'b', 'b', 'c', 'c', 'c', 'c'])['entropyBits'], 1.3787834934861753);
});

test('entropy matches cross-runtime binary64 vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/entropy-parity.txt'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as [$a, $b, $expected]) {
        $tokens = array_merge(array_fill(0, $a, 'a'), array_fill(0, $b, 'b'));
        same(inspectTokenStatistics($tokens)['entropyBits'], (float) $expected);
    }

    same(count($cases), 144);
});

test('moving average TTR uses exact token windows', static function (): void {
    $tokens = ['rain', 'rain', 'falls', 'softly'];
    same(inspectMovingAverageTtr($tokens, 2), ['original' => $tokens, 'windowSize' => 2, 'windowCount' => 3, 'status' => 'observed', 'movingAverageTtr' => 5 / 6]);
    same(inspectMovingAverageTtr($tokens, 1)['movingAverageTtr'], 1.0);
    same(inspectMovingAverageTtr($tokens, 4)['movingAverageTtr'], 0.75);
    same(inspectMovingAverageTtr($tokens, 5)['status'], 'unavailable');
    throws(static fn(): array => inspectMovingAverageTtr($tokens, 0));
});

test('four-way result semantics preserves valid falsy observations', static function (): void {
    foreach ([0, false, ''] as $value) {
        same(observed($value), ['kind' => 'observed', 'value' => $value, 'reason' => null]);
    }

    throws(static fn(): array => observed(null));
    foreach (['notApplicable' => 'N/A', 'not_applicable' => 'N/A', 'unavailable' => 'unavailable', 'uncertain' => 'uncertain'] as $name => $kind) {
        $fn = 'Lipimala\\Validation\\' . $name;
        same($fn(), ['kind' => $kind, 'value' => null, 'reason' => null]);
        same($fn('needs evidence'), ['kind' => $kind, 'value' => null, 'reason' => 'needs evidence']);
    }
});

test('Jaccard shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/jaccard.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = jaccardSimilarity($case['left'], $case['right']);
        foreach (['kind', 'numerator', 'denominator'] as $key) {
            same($result[$key], $case[$key]);
        }

        same($result['value'], $case['value'] === null ? null : (float) $case['value']);
        same($result['reason'], $case['kind'] === 'unavailable' ? 'The union is empty' : null);
    }
});

test('n-gram statistics use shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/ngrams.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = ngramStatistics($case['units'], $case['n']);
        foreach (['n', 'total', 'unique', 'kind'] as $key) {
            same($result[$key], $case[$key]);
        }

        foreach (['distinctN', 'repeatRate'] as $key) {
            same($result[$key], $case[$key] === null ? null : (float) $case[$key]);
        }

        same($result['unit'], 'caller-supplied string');
        same($result['reason'], $case['total'] === 0 ? 'No n-grams available' : null);
    }

    throws(static fn(): array => ngramStatistics(['a'], 0));
    throws(static fn(): array => ngramStatistics(['a', 1], 1));
});

test('n-gram novelty uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/ngram-novelty.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = ngramNovelty($case['generated'], $case['reference'], $case['n']);
        foreach (['n', 'kind', 'numerator', 'denominator', 'referenceNgramCount', 'reason'] as $key) {
            same($result[$key], $case[$key]);
        }

        same($result['value'], $case['value'] === null ? null : (float) $case['value']);
        same($result['unit'], 'caller-supplied string');
    }

    throws(static fn(): array => ngramNovelty(['a'], ['a'], 0));
    throws(static fn(): array => ngramNovelty(['a'], [1], 1));
});

test('constraint satisfaction uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/constraints.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = constraintSatisfaction($case['passed'], $case['tested']);
        foreach (['kind', 'reason', 'violations'] as $key) {
            same($result[$key], $case[$key]);
        }

        same($result['value'], $case['value'] === null ? null : (float) $case['value']);
        same($result['numerator'], $case['passed']);
        same($result['denominator'], $case['tested']);
        same($result['unit'], 'constraint');
    }

    throws(static fn(): array => constraintSatisfaction(-1, 1));
    throws(static fn(): array => constraintSatisfaction(1, 0));
});

test('precision at k uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/precision-at-k.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = precisionAtK($case['judgments'], $case['k']);
        foreach (['kind', 'reason', 'numerator', 'denominator', 'retrievedCount', 'judgedCount'] as $key) {
            same($result[$key], $case[$key]);
        }

        same($result['value'], $case['value'] === null ? null : (float) $case['value']);
        same($result['unit'], 'ranked item');
    }

    throws(static fn(): array => precisionAtK([true], 0));
    throws(static fn(): array => precisionAtK([1], 1));
});

test('binary classification uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/binary-classification.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = binaryClassificationMetrics($case['expected'], $case['predicted']);
        $expected = $case['result'];
        foreach (['accuracy', 'precision', 'recall', 'f1'] as $metric) {
            if ($expected[$metric]['value'] !== null) {
                $expected[$metric]['value'] = (float) $expected[$metric]['value'];
            }
        }

        same($result, $expected);
    }

    throws(static fn(): array => binaryClassificationMetrics([true], []));
    throws(static fn(): array => binaryClassificationMetrics([1], [true]));
});

test('boundary metrics use shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/boundary-metrics.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = boundaryMetrics($case['reference'], $case['predicted']);
        $expected = $case['result'];
        foreach (['precision', 'recall', 'f1'] as $metric) {
            if ($expected[$metric]['value'] !== null) {
                $expected[$metric]['value'] = (float) $expected[$metric]['value'];
            }
        }

        same($result, $expected);
    }

    throws(static fn(): array => boundaryMetrics([1, 1], []));
    throws(static fn(): array => boundaryMetrics([-1], []));
    throws(static fn(): array => boundaryMetrics([true], []));
});

test('Brier score uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/brier-score.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = brierScore($case['expected'], $case['probabilities']);
        foreach (['kind', 'reason', 'denominator', 'totalItems', 'excludedItems'] as $key) {
            same($result[$key], $case[$key]);
        }

        same($result['value'], $case['value'] === null ? null : (float) $case['value']);
        same($result['numerator'], (float) $case['numerator']);
        same($result['unit'], 'item');
    }

    foreach ([-0.01, 1.01, NAN, INF, true] as $value) {
        throws(static fn(): array => brierScore([true], [$value]));
    }

    throws(static fn(): array => brierScore([1], [0.5]));
    throws(static fn(): array => brierScore([true], []));
});

test('exact pattern matching uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/exact-pattern-match.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $expected = $case['result'];
        if ($expected['value'] !== null) { $expected['value'] = (float) $expected['value']; }

        same(exactPatternMatch($case['reference'], $case['predicted']), $expected);
    }

    throws(static fn(): array => exactPatternMatch(['a'], []));
    throws(static fn(): array => exactPatternMatch([1], ['1']));
});

test('p-value adjustments use shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/multiple-testing.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = adjustPValues($case['values'], $case['method']);
        same($result['familySize'], count($case['values']));
        same($result['method'], $case['method']);
        if ($case['expected'] === null) {
            same($result['kind'], 'unavailable');
            same($result['value'], null);
        } else {
            same($result['kind'], 'observed');
            foreach ($case['expected'] as $i => $expected) {
                if (abs($result['value'][$i] - $expected) >= 1e-14) { throw new RuntimeException('Incorrect adjusted p-value'); }
            }
        }
    }

    foreach ([-0.1, 1.1, NAN, INF, true, null] as $bad) {
        throws(static fn(): array => adjustPValues([$bad], 'bonferroni'));
    }

    throws(static fn(): array => adjustPValues([0.5], 'unknown'));
});

test('candidate decisions use shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/candidate-decision.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        same(candidateDecision($case['costs']), $case['result']);
    }

    foreach ([-0.1, NAN, INF, true, null] as $bad) {
        throws(static fn(): array => candidateDecision([$bad]));
    }
});

test('length dispersion uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/dispersion.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = lengthDispersion($case['lengths']);
        same($result['kind'], $case['kind']);
        same($result['count'], count($case['lengths']));
        foreach (['mean', 'median', 'variance', 'standardDeviation', 'coefficientOfVariation', 'histogramEntropyBits', 'cvReason'] as $key) {
            if (is_int($case[$key]) || is_float($case[$key])) {
                if (abs($result[$key] - $case[$key]) >= 1e-14) { throw new RuntimeException('Incorrect dispersion result'); }
            } else { same($result[$key], $case[$key]); }
        }
    }

    foreach ([-1, 1.5, true, 9007199254740992] as $bad) {
        throws(static fn(): array => lengthDispersion([$bad]));
    }
});

test('ROUGE-N uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/rouge-n.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $expected = $case['result'];
        if ($expected['value'] !== null) { $expected['value'] = (float) $expected['value']; }

        same(rougeN($case['candidate'], $case['reference'], $case['n']), $expected);
    }

    throws(static fn(): array => rougeN([], [], 0));
    throws(static fn(): array => rougeN([1], [], 1));
});

test('ROUGE-N scores use shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/rouge-n-scores.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $expected = $case['result'];
        foreach (['precision', 'recall', 'f1'] as $key) {
            if ($expected[$key]['value'] !== null) { $expected[$key]['value'] = (float) $expected[$key]['value']; }
        }

        same(rougeNScores($case['candidate'], $case['reference'], $case['n']), $expected);
    }

    throws(static fn(): array => rougeNScores([], [], 0));
    throws(static fn(): array => rougeNScores([1], [], 1));
});

test('best-reference ROUGE-N uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/rouge-n-best.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $expected = $case['result'];
        if ($expected['value'] !== null) { $expected['value'] = (float) $expected['value']; }

        foreach ($expected['pairwise'] as &$score) { if ($score['value'] !== null) { $score['value'] = (float) $score['value']; } }

        unset($score);
        same(rougeNBestReference($case['candidate'], $case['references'], $case['n']), $expected);
    }

    throws(static fn(): array => rougeNBestReference([], [], 0));
    throws(static fn(): array => rougeNBestReference([], [null], 1));
});

test('pooled-reference ROUGE-N uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/rouge-n-pooled.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $expected = $case['result'];
        if ($expected['value'] !== null) { $expected['value'] = (float) $expected['value']; }

        foreach ($expected['pairwise'] as &$score) { if ($score['value'] !== null) { $score['value'] = (float) $score['value']; } }

        unset($score);
        same(rougeNPooledRecall($case['candidate'], $case['references'], $case['n']), $expected);
    }

    throws(static fn(): array => rougeNPooledRecall([], [], 0));
    throws(static fn(): array => rougeNPooledRecall([], [null], 1));
});

test('jackknife ROUGE-N uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/rouge-n-jackknife.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $expected = $case['result'];
        if ($expected['value'] !== null) { $expected['value'] = (float) $expected['value']; }

        if ($expected['leaveOneOutScores'] !== null) { $expected['leaveOneOutScores'] = array_map(floatval(...), $expected['leaveOneOutScores']); }

        foreach ($expected['pairwise'] as &$score) { if ($score['value'] !== null) { $score['value'] = (float) $score['value']; } }

        unset($score);
        same(rougeNJackknifeRecall($case['candidate'], $case['references'], $case['n']), $expected);
    }

    throws(static fn(): array => rougeNJackknifeRecall([], [], 0));
    throws(static fn(): array => rougeNJackknifeRecall([], [null], 1));
});

test('Herdan C shared examples', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/herdan.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = herdanC($case['tokens']);
        same($result['tokenCount'], $case['n']);
        same($result['typeCount'], $case['v']);
        same($result['kind'], $case['expected'] === null ? 'unavailable' : 'observed');
        if ($case['expected'] === null) {
            same($result['value'], null);
        } elseif (abs($result['value'] - $case['expected']) > 1e-14) {
            throw new RuntimeException('Herdan score differs from fixture');
        }
    }

    throws(static fn(): array => herdanC(['a', 1]));
});

test('Maas a² shared examples', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/maas.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = maasASquared($case['tokens']);
        same($result['tokenCount'], $case['n']);
        same($result['typeCount'], $case['v']);
        same($result['kind'], $case['expected'] === null ? 'unavailable' : 'observed');
        if ($case['expected'] === null) {
            same($result['value'], null);
        } elseif (abs($result['value'] - $case['expected']) > 1e-14) {
            throw new RuntimeException('Maas score differs from fixture');
        }
    }

    throws(static fn(): array => maasASquared(['a', 1]));
});

test('Honoré R shared examples', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/honore.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = honoreR($case['tokens']);
        same($result['tokenCount'], $case['n']);
        same($result['typeCount'], $case['v']);
        same($result['hapaxCount'], $case['v1']);
        same($result['kind'], $case['expected'] === null ? 'unavailable' : 'observed');
        if ($case['expected'] === null) {
            same($result['value'], null);
        } elseif (abs($result['value'] - $case['expected']) > 1e-12) {
            throw new RuntimeException('Honoré score differs from fixture');
        }
    }

    throws(static fn(): array => honoreR(['a', 1]));
});

test('HD-D shared examples', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/hdd.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = hdD($case['tokens'], $case['sampleSize']);
        same($result['tokenCount'], $case['n']);
        same($result['typeCount'], $case['v']);
        same($result['sampleSize'], $case['sampleSize']);
        same($result['kind'], $case['value'] === null ? 'unavailable' : 'observed');
        if ($case['value'] === null) {
            same($result['value'], null);
            same($result['expectedTypes'], null);
        } elseif (abs($result['value'] - $case['value']) > 1e-14 || abs($result['expectedTypes'] - $case['expected']) > 1e-14) {
            throw new RuntimeException('HD-D score differs from fixture');
        }
    }

    throws(static fn(): array => hdD(['a'], 0));
    throws(static fn(): array => hdD(['a'], 9007199254740992));
    throws(static fn(): array => hdD(['a', 2], 1));
});

test('MTLD shared examples', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/mtld.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = mtld($case['tokens']);
        same($result['kind'], $case['kind']);
        same($result['forwardCompleteFactors'], $case['fc']);
        same($result['reverseCompleteFactors'], $case['rc']);
        foreach (['forwardPartialFactor' => 'fp', 'reversePartialFactor' => 'rp', 'forwardValue' => 'fv', 'reverseValue' => 'rv', 'value' => 'value'] as $key => $expected) {
            if ($case[$expected] === null) {
                same($result[$key], null);
            } elseif (abs($result[$key] - $case[$expected]) > 1e-12) {
                throw new RuntimeException('MTLD differs from fixture');
            }
        }
    }

    throws(static fn(): array => mtld(['a', 1]));
});

test('NDCG shared examples', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/ndcg.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = ndcgAtK($case['judgments'], $case['k']);
        same($result['kind'], $case['kind']);
        same($result['reason'], $case['reason']);
        foreach (['dcg', 'idealDcg', 'value'] as $key) {
            if ($case[$key] === null) {
                same($result[$key], null);
            } elseif (abs($result[$key] - $case[$key]) > 1e-14 * max(1, abs($case[$key]))) {
                throw new RuntimeException('NDCG differs from fixture');
            }
        }
    }

    throws(static fn(): array => ndcgAtK([1], 0));
    throws(static fn(): array => ndcgAtK([53], 1));
    throws(static fn(): array => ndcgAtK([2 => 1], 1));
});

test('cosine shared examples', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/cosine.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = cosineSimilarity($case['left'], $case['right']);
        same($result['dimension'], count($case['left']));
        if ($case['value'] === null) {
            same($result['kind'], 'unavailable');
            same($result['value'], null);
        } else {
            same($result['kind'], 'observed');
            if (abs($result['value'] - $case['value']) > 1e-14) {
                throw new RuntimeException('Cosine differs from fixture');
            }
        }
    }

    throws(static fn(): array => cosineSimilarity([1], []));
    throws(static fn(): array => cosineSimilarity([INF], [1]));
    throws(static fn(): array => cosineSimilarity([true], [1]));
});

test('comparator novelty shared examples', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/comparator.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = comparatorNovelty($case['target'], $case['comparators']);
        same($result['kind'], $case['kind']);
        same($result['reason'], $case['reason']);
        same($result['comparatorCount'], count($case['comparators']));
        foreach (['maximumSimilarity' => 'maximum', 'rawDistance' => 'raw', 'boundedNovelty' => 'bounded'] as $key => $expected) {
            if ($case[$expected] === null) {
                same($result[$key], null);
            } elseif (abs($result[$key] - $case[$expected]) > 1e-14) {
                throw new RuntimeException('Comparator differs from fixture');
            }
        }
    }

    throws(static fn(): array => comparatorNovelty([1], [[1, 2]]));
    throws(static fn(): array => comparatorNovelty([1], [null]));
});

test('adjacent cohesion shared examples', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/cohesion.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = adjacentCohesion($case['vectors']);
        same($result['kind'], $case['kind']);
        same($result['reason'], $case['reason']);
        same($result['denominator'], $case['denominator']);
        foreach (['value', 'numerator'] as $key) {
            if ($case[$key] === null) {
                same($result[$key], null);
            } elseif (abs($result[$key] - $case[$key]) > 1e-14) {
                throw new RuntimeException('Cohesion differs from fixture');
            }
        }
    }

    throws(static fn(): array => adjacentCohesion([[1], [1, 2]]));
    throws(static fn(): array => adjacentCohesion([null]));
});

test('reference z-score uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/reference-z-score.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = referenceZScore($case['value'], $case['mean'], $case['sd']);
        same($result['kind'], $case['expected'] === null ? 'unavailable' : 'observed');
        if ($case['expected'] === null) {
            same($result['value'], null);
        } elseif (abs($result['value'] - $case['expected']) > 1e-14) {
            throw new RuntimeException('Z-score differs from fixture');
        }
    }

    foreach ([true, null, NAN, INF] as $bad) {
        throws(static fn(): array => referenceZScore($bad, 0, 1));
    }

    throws(static fn(): array => referenceZScore(1, 0, -1));
});

test('weighted aggregation uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/weighted-aggregation.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = aggregateFeatureUtilities($case['features'], $case['mandatoryConstraints']);
        foreach ($case['expected'] as $key => $value) {
            same($result[$key], is_int($value) ? (float) $value : $value);
        }
    }
});

test('weighted aggregation rejects invalid inputs', static function (): void {
    foreach ([
        ['kind' => 'observed', 'weight' => -1, 'value' => 0.5],
        ['kind' => 'observed', 'weight' => 1, 'value' => true],
        ['kind' => 'observed', 'weight' => 1, 'value' => NAN],
        ['kind' => 'unavailable', 'weight' => 1, 'value' => 0],
        ['kind' => 'uncertain', 'weight' => 1],
    ] as $feature) {
        throws(static fn(): array => aggregateFeatureUtilities([$feature]));
    }

    throws(static fn(): array => aggregateFeatureUtilities([], ['invalid']));
});

test('reference min/max uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/reference-min-max.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = referenceMinMax($case['input'], $case['minimum'], $case['maximum']);
        foreach ($case['expected'] as $key => $value) {
            same($result[$key], is_int($value) && $key !== 'differenceScale' ? (float) $value : $value);
        }
    }
});

test('reference min/max rejects invalid bounds and values', static function (): void {
    foreach ([[1, 2, 0], [true, 0, 2], [1, NAN, 2], [1, 0, INF]] as $values) {
        throws(static fn(): array => referenceMinMax(...$values));
    }
});

test('Cohen kappa uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/cohen-kappa.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $expected = $case['expected'];
        foreach (['value', 'coverage', 'observedAgreement', 'expectedAgreement', 'numerator', 'denominator'] as $key) {
            if ($expected[$key] !== null) {
                $expected[$key] = (float) $expected[$key];
            }
        }

        same(cohenKappa($case['raterA'], $case['raterB']), $expected);
    }
});

test('Cohen kappa rejects invalid ratings', static function (): void {
    throws(static fn(): array => cohenKappa(['a'], []));
    throws(static fn(): array => cohenKappa([null], [7]));
});

test('weighted Cohen kappa uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/weighted-cohen-kappa.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = weightedCohenKappa($case['raterA'], $case['raterB'], $case['order'], $case['weighting']);
        foreach ($case['expected'] as $key => $expected) {
            if (is_int($expected) || is_float($expected)) {
                if (! is_float($result[$key]) || abs($result[$key] - $expected) > 1e-14) {
                    throw new RuntimeException('Weighted kappa differs from fixture: ' . $case['name']);
                }
            } else {
                same($result[$key], $expected);
            }
        }

        same($result['categoryOrder'], $case['order']);
        same($result['weighting'], $case['weighting']);
        same($result['nominal']['evaluatedItems'], $case['evaluatedItems']);
    }
});

test('weighted Cohen kappa rejects invalid scales', static function (): void {
    throws(static fn(): array => weightedCohenKappa(['unknown'], ['low'], ['low', 'high'], 'linear'));
    throws(static fn(): array => weightedCohenKappa([], [], ['low', 'low'], 'linear'));
    throws(static fn(): array => weightedCohenKappa([], [], ['low', 'high'], 'other'));
});

test('Fleiss kappa uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/fleiss-kappa.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = fleissKappa($case['counts']);
        same($result['kind'], $case['kind']);
        same($result['ratingsPerItem'], $case['ratings']);
        foreach (['itemAgreements', 'categoryProportions'] as $key) {
            same(count($result[$key]), count($case[$key]));
            foreach ($case[$key] as $i => $expected) {
                if (abs($result[$key][$i] - $expected) > 1e-14) { throw new RuntimeException('Fleiss evidence mismatch'); }
            }
        }

        foreach (['value' => 'value', 'observedAgreement' => 'observed', 'expectedAgreement' => 'expected'] as $field => $key) {
            if ($case[$key] === null) { same($result[$field], null); } elseif (abs($result[$field] - $case[$key]) > 1e-14) { throw new RuntimeException('Fleiss fixture mismatch'); }
        }
    }
});

test('Fleiss rejects invalid counts', static function (): void {
    foreach ([[[]], [[2], [1]], [[1, -1]], [[true, 1]], [[1.5, 1]], [[9007199254740991, 1]]] as $counts) {
        throws(static fn(): array => fleissKappa($counts));
    }
});

test('Spearman rho uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/spearman-rho.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = spearmanRho($case['x'], $case['y']);
        foreach (['ranksX', 'ranksY'] as $key) {
            same($result[$key], array_map(static fn($x): float => (float) $x, $case[$key]));
        }

        same($result['excludedItems'], $case['excluded']);
        if ($result['value'] !== null && ($result['value'] < -1 || $result['value'] > 1)) { throw new RuntimeException('Spearman result outside [-1, 1]'); }

        if ($case['value'] === null) { same($result['value'], null); } elseif (abs($result['value'] - $case['value']) > 1e-14) { throw new RuntimeException('Spearman fixture mismatch'); }
    }
});

test('Spearman rejects invalid observations', static function (): void {
    foreach ([[[1], []], [[null], [true]], [[INF], [1]]] as [$x, $y]) {
        throws(static fn(): array => spearmanRho($x, $y));
    }
});

test('Kendall tau-b uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/kendall-tau-b.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = kendallTauB($case['x'], $case['y']);
        same(array_map(static fn(string $key): int => $result[$key], ['concordant', 'discordant', 'tiesXOnly', 'tiesYOnly', 'tiesBoth']), $case['counts']);
        same($result['excludedItems'], $case['excluded']);
        if ($result['value'] !== null && ($result['value'] < -1 || $result['value'] > 1)) { throw new RuntimeException('Kendall result outside [-1, 1]'); }

        if ($case['value'] === null) { same($result['value'], null); } elseif (abs($result['value'] - $case['value']) > 1e-14) { throw new RuntimeException('Kendall fixture mismatch'); }
    }
});

test('Kendall rejects invalid observations', static function (): void {
    foreach ([[[1], []], [[null], [true]], [[INF], [1]]] as [$x, $y]) {
        throws(static fn(): array => kendallTauB($x, $y));
    }
});

test('Bland–Altman uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/bland-altman.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $result = blandAltman($case['x'], $case['y']);
        same($result['excludedItems'], $case['excluded']);
        if ($case['points'] === null) { same($result['points'], null); } else {
            same(count($result['points']), count($case['points']));
            foreach ($case['points'] as $i => $point) {
                foreach ($point as $field => $expected) {
                    if (abs($result['points'][$i][$field] - $expected) > 1e-14) { throw new RuntimeException('Bland–Altman point mismatch'); }
                }
            }
        }

        if ($case['value'] === null) { same($result['value'], null); } else { foreach ($case['value'] as $field => $expected) {
            if (abs($result['value'][$field] - $expected) > 1e-14) { throw new RuntimeException('Bland–Altman fixture mismatch'); }
        } }
    }
});

test('Bland–Altman rejects invalid observations', static function (): void {
    foreach ([[[1], []], [[null], [true]], [[INF], [1]]] as [$x, $y]) {
        throws(static fn(): array => blandAltman($x, $y));
    }
});

test('exact integer ranks use shared vectors', static function (): void {
    $exactRankCases = json_decode(file_get_contents(__DIR__.'/exact-ranks.json'), true, flags: JSON_THROW_ON_ERROR);
    foreach ($exactRankCases as $case) {
        foreach (['spearman' => 'Lipimala\\Validation\\spearmanExactIntegers', 'kendall' => 'Lipimala\\Validation\\kendallExactIntegers'] as $key => $function) {
            $value = $function($case['x'], $case['y'])['value'];
            if ($case[$key] === null ? $value !== null : abs($value - $case[$key]) >= 1e-14) {
                throw new RuntimeException('Exact integer rank fixture failed: '.$case['name']);
            }
        }
    }

    foreach (['01', '-0', '+1', "1\n", '', 1] as $invalid) {
        try {
            spearmanExactIntegers([$invalid], ['1']);

            throw new RuntimeException('Invalid exact integer was accepted');
        } catch (InvalidArgumentException) {}
    }

});

test('reference percentile clipping uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/reference-percentile.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = referencePercentileClip($c['input'], $c['reference'], $c['lower'], $c['upper']);
        if ($r['referenceMinimum'] != $c['bounds'][0] || $r['referenceMaximum'] != $c['bounds'][1] || ($c['value'] === null ? $r['value'] !== null : $r['value'] === null || abs($r['value'] - $c['value']) > 1e-14) || $r['clipped'] !== $c['clipped']) {
            throw new RuntimeException('Reference percentile fixture mismatch: '.$c['name']);
        }
    }

    foreach ([[1, [], .1, .9], [1, [1], .9, .1], [1, [true], .1, .9]] as $args) {
        throws(static fn(): array => referencePercentileClip(...$args));
    }
});

test('exact decimal ranks use shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/exact-decimal-ranks.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        foreach (['spearman' => 'Lipimala\\Validation\\spearmanExactDecimals', 'kendall' => 'Lipimala\\Validation\\kendallExactDecimals'] as $key => $function) {
            $value = $function($case['x'], $case['y'])['value'];
            if ($case[$key] === null ? $value !== null : $value === null || abs($value - $case[$key]) >= 1e-14) {
                throw new RuntimeException('Exact decimal rank fixture failed: '.$case['name']);
            }
        }
    }

    foreach (['01', '+1', '.1', '1.', '1e2', "1\n", '', 1] as $invalid) {
        throws(static fn(): array => spearmanExactDecimals([$invalid], ['1']));
    }
});

test('weighted phone edit uses shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/weighted-phone-edit.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = weightedPhoneEditDistance($c['source'], $c['target'], $c['ins'], $c['del'], $c['subs'], $c['threshold']);
        if ($r['cost'] != $c['cost'] || $r['normalizedCost'] != $c['normalized'] || $r['withinThreshold'] !== $c['within'] || $r['trace'] != $c['trace']) {
            throw new RuntimeException('Weighted phone edit fixture mismatch: '.$c['name']);
        }

        if (($r['cost'] === null) !== ($c['cost'] === null)) { throw new RuntimeException('Weighted phone edit unavailable mismatch'); }
    }

    foreach ([[[''], [], 1, 1, [], 0], [[], [], -1, 1, [], 0], [[], [], 1, 1, [['a', 'a', 0]], 0], [[], [], 1, 1, [['a', 'b', 1], ['a', 'b', 2]], 0]] as $args) {
        throws(static fn(): array => weightedPhoneEditDistance(...$args));
    }
});

test('candidate-template minima use shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/phone-candidates.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = comparePhoneCandidates($c['candidates'], $c['templates'], 1, 1, $c['subs'], 0);
        same($c['kind'], $r['kind']);
        same($c['decision'], $r['decision']['value'] ?? null);
        same($c['indices'], array_column($r['candidates'], 'templateIndex'));
        foreach ($r['candidates'] as $i => $v) { same((float) $c['costs'][$i], $v['result']['cost']); }
    }
});

test('PMI shared cases and invalid tables', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/pmi.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = pointwiseMutualInformation($c['joint'], $c['x'], $c['y'], $c['total']);
        if ($c['value'] === null) { same($r['value'], null); } else { truthy(abs($r['value'] - $c['value']) < 1e-12); }

        same($r['jointCount'], $c['joint']);
        same($r['smoothing'], 'none');
    }

    foreach ([[2, 1, 2, 3], [0, 8, 8, 10], [-1, 1, 1, 2], [0, 0, 0, 9007199254740992]] as $c) {
        throws(static fn(): array => pointwiseMutualInformation(...$c));
    }
});

test('G² shared tables and invalid counts', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/g2.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = likelihoodRatioG2(...$c['counts']);
        if ($c['value'] === null) { same($r['value'], null); } else { truthy(abs($r['value'] - $c['value']) <= max(1e-20, abs($c['value']) * 1e-10), $c['name']); }

        same($r['degenerate'], $c['degenerate']);
        same($r['observed'], [array_slice($c['counts'],0,2), array_slice($c['counts'],2)]);
    }

    foreach ([[-1, 0, 0, 0], [9007199254740992, 0, 0, 0], [9007199254740991, 1, 0, 0], [1.5, 1, 1, 1], [true, 1, 1, 1]] as $c) {
        throws(static fn(): array => likelihoodRatioG2(...$c));
    }
});

test('shared undirected window cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/cooccurrence.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = cooccurrenceGraph($c['units'],$c['window']);
        same(array_map(static fn(array $n): array => [$n['unit'], $n['count']],$r['nodes']),$c['nodes']);
        same(array_map(static fn(array $e): array => [$e['source'], $e['target'], $e['count']],$r['edges']),$c['edges']);
        same($r['totalPairs'],$c['total']); same($r['directed'],false);
        $d = cooccurrenceDegrees($c['units'], $c['window']);
        same(array_map(static fn(array $n): array => [$n['degree'], $n['weightedDegree']], $d['nodes']), $c['degrees']);
        same($d['graph'], $r); same($d['selfLoopContribution'], 2);
    }

    foreach ([0, -1, 1.5, true, 9007199254740992] as $w) { throws(static fn(): array => cooccurrenceGraph([],$w)); }

    throws(static fn(): array => cooccurrenceGraph(['a', 1],1));
    throws(static fn(): array => cooccurrenceGraph(["\xFF"],1));
});

test('unweighted clustering shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/cooccurrence-clustering.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = cooccurrenceClustering($c['units'],$c['window']);
        same(array_column($r['nodes'],'neighborCount'),$c['neighbors']);
        same(array_column($r['nodes'],'closedPairs'),$c['closed']);
        same(array_column($r['nodes'],'possiblePairs'),$c['possible']);
        foreach ($r['nodes'] as $i => $node) {
            if ($c['values'][$i] === null) { same($node['value'],null); } else { truthy(abs($node['value'] - $c['values'][$i]) < 1e-15); }
        }

        same($r['weighting'],'unweighted'); same($r['selfLoops'],'excluded');
    }
});

test('symmetric oriented graph PMI shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/cooccurrence-pmi.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = cooccurrencePmi($c['units'],$c['window']);
        same($r['sampleCount'],$c['sample']); same($r['kind'],$c['sample'] ? 'observed' : 'unavailable');
        same(count($r['edges']),count($c['edges']));
        foreach ($c['edges'] as $i => $v) {
            $e = $r['edges'][$i];$p = $e['pmi'];
            same([$e['source'], $e['target'], $e['pairCount']],array_slice($v,0,3));
            same([$p['jointCount'], $p['xCount'], $p['yCount'], $p['totalCount']],[$v[3], $v[4], $v[5], $c['sample']]);
            truthy(abs($p['value'] - $v[6]) < 1e-12);
        }
    }
});

test('weighted modularity shared cases and invalid labels', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/cooccurrence-modularity.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = cooccurrenceModularity($c['units'],$c['window'],$c['labels']);
        if ($c['value'] === null) { same($r['value'],null); } else { truthy(abs($r['value'] - $c['value']) < 1e-12); }

        same(count($r['communities']),count($c['groups']));
        foreach ($c['groups'] as $i => $v) { $g = $r['communities'][$i];
            same([$g['label'], $g['nodeCount'], $g['internalWeight'], $g['weightedDegree']],array_slice($v,0,4));
            if ($v[4] === null) { same($g['contribution'],null); } else { truthy(abs($g['contribution'] - $v[4]) < 1e-12); }
        }
    }

    foreach ([[], [-1, 0], [0, true], [0, 9007199254740992]] as $labels) { throws(static fn(): array => cooccurrenceModularity(['a', 'b'],1,$labels)); }
});

test('deterministic local move shared cases and invalid limits', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/cooccurrence-local-move.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = cooccurrenceLocalMove($c['units'],$c['window'],$c['maxPasses']);
        same($r['partition'],$c['partition']);same([$r['passes'], $r['moveCount'], $r['converged']],[$c['passes'], $c['moves'], $c['converged']]);
        foreach (['initialModularity', 'finalModularity'] as $key) {
            if ($c[$key] === null) { same($r[$key],null); } else { truthy(abs($r[$key] - $c[$key]) < 1e-12); }
        }

        same($r['phase'],'local move only');
    }

    foreach ([0, -1, true, 1.5, 9007199254740992] as $limit) { throws(static fn(): array => cooccurrenceLocalMove([],1,$limit)); }
});

test('partition contraction shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/cooccurrence-aggregate.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = cooccurrenceAggregate($c['units'],$c['window'],$c['labels']);
        same(array_map(static fn(array $n): array => [$n['label'], $n['memberNodeIds'], $n['tokenCount']],$r['nodes']),$c['nodes']);
        same(array_map(static fn(array $e): array => [$e['source'], $e['target'], $e['count']],$r['edges']),$c['edges']);
        same($r['nodeToAggregate'],$c['mapping']);same($r['totalPairs'],$c['total']);
        if ($c['modularity'] === null) { same($r['partitionModularity'],null); } else { truthy(abs($r['partitionModularity'] - $c['modularity']) < 1e-12); }
    }

    throws(static fn(): array => cooccurrenceAggregate(['a', 'b'],1,[0]));
});

test('multilevel local moves and contraction shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/cooccurrence-louvain.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = cooccurrenceLouvain($c['units'], $c['window'], $c['maxPasses'], $c['maxLevels']);
        same($r['partition'], $c['partition']); same($r['levels'], $c['levels']); same($r['converged'], $c['converged']);
        same($r['finalModularity'], cooccurrenceModularity($c['units'], $c['window'], $c['partition'])['value']);
        if ($r['initialModularity'] !== null) { truthy($r['finalModularity'] + 1e-12 >= $r['initialModularity']); }
    }

    throws(static fn(): array => cooccurrenceLouvain(['a'], 1, 0, 1));
    throws(static fn(): array => cooccurrenceLouvain(['a'], 1, 1, 0));
});

test('weighted vector means shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/weighted-mean-vector.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = weightedMeanVector($c['vectors'], $c['weights']);
        same($r['reason'], $c['reason']);
        if ($c['value'] === null) { same($r['value'], null); } else { foreach ($c['value'] as $i => $x) { truthy($x == 0 ? $r['value'][$i] == 0 : abs($r['value'][$i] / $x - 1) < 1e-12); } }
    }

    foreach ([[[[1]], []], [[[1], [1, 2]], [1, 1]], [[[true]], [1]], [[[1]], [-1]], [[[NAN]], [1]]] as [$v, $w]) { throws(static fn(): array => weightedMeanVector($v, $w)); }
});

test('conditional entropy shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/conditional-entropy.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = conditionalEntropy($c['counts']); same($r['rowTotals'],$c['rows']);
        if ($c['value'] === null) { same($r['value'],null); } else { truthy(abs($r['value'] - $c['value']) < 1e-12); }
    }

    foreach ([[[1], [1, 2]], [[-1]], [[true]], [[9007199254740991, 1]]] as $x) { throws(static fn(): array => conditionalEntropy($x)); }
});

test('mutual information shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/mutual-information.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = mutualInformation($c['counts']);
        same($r['rowTotals'], $c['rows']); same($r['columnTotals'], $c['columns']);
        same($r['kind'], $c['value'] === null ? 'unavailable' : 'observed');
        if ($c['value'] === null) { same($r['value'], null); } else { truthy(abs($r['value'] - $c['value']) < 1e-12); }
    }

    foreach ([[[1], [1, 2]], [[-1]], [[true]], [[9007199254740991, 1]]] as $x) { throws(static fn(): array => mutualInformation($x)); }
});

test('Jensen–Shannon divergence shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/jensen-shannon.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = jensenShannonDivergence($c['p'], $c['q']);
        same($r['kind'], $c['value'] === null ? 'unavailable' : 'observed');
        if ($c['value'] === null) { same($r['value'], null); } else { truthy(abs($r['value'] - $c['value']) < 1e-12); }
    }

    foreach ([[[1], [1, 2]], [[-1], [1]], [[true], [1]], [[9007199254740991], [1]]] as [$p, $q]) { throws(static fn(): array => jensenShannonDivergence($p, $q)); }
});

test('surprisal and perplexity shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/surprisal-perplexity.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = surprisalPerplexity($c['p']);
        foreach ($c['s'] as $i => $value) { if ($value === null) { same($r['surprisalBits'][$i],null); } else { truthy(abs($r['surprisalBits'][$i] - $value) < 1e-12); } }

        if ($c['value'] === null) { same($r['value'],null); same($r['reason'],$c['reason']); } else { truthy(abs($r['value'] / $c['value'] - 1) < 1e-12); }
    }

    foreach ([[-1], [1.1], [true], [NAN], [INF]] as $x) { throws(static fn(): array => surprisalPerplexity($x)); }
});

test('first-order transition entropy shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/transition-entropy.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = transitionEntropy($c['counts']); same($r['rowTotals'],$c['rows']);
        foreach ($c['starts'] as $i => $v) { if ($v === null) { same($r['startProportions'][$i],null); } else { truthy(abs($r['startProportions'][$i] - $v) < 1e-12); } }

        foreach ($c['prob'] as $i => $row) { foreach ($row as $j => $v) { if ($v === null) { same($r['transitionProbabilities'][$i][$j],null); } else { truthy(abs($r['transitionProbabilities'][$i][$j] - $v) < 1e-12); } } }

        if ($c['value'] === null) { same($r['value'],null); } else { truthy(abs($r['value'] - $c['value']) < 1e-12); }
    }

    foreach ([[[1, 2]], [[-1]], [[true]]] as $x) { throws(static fn(): array => transitionEntropy($x)); }
});

test('constraint information shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/constraint-information.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ($cases as $c) {
        $r = constraintInformation($c['valid'],$c['total']); same($r['feasibility'],$c['feasibility']);
        if ($c['value'] === null) { same($r['value'],null); } elseif ($c['value'] == 0) { truthy($r['value'] == 0); } else { truthy(abs($r['value'] / $c['value'] - 1) < 1e-12); }
    }

    foreach ([[1, 0], [-1, 1], [true, 1], [1, 9007199254740992]] as $x) { throws(static fn(): array => constraintInformation(...$x)); }
});

test('Burrows delta shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/burrows-delta.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ($cases as $c){ $r = burrowsDelta($c['left'],$c['right']); if ($c['value'] === null){same($r['value'],null);same($r['reason'],$c['reason']);} elseif ($c['value'] == 0 || $c['value'] < 1e-300){truthy($r['value'] == $c['value']);} else {truthy(abs($r['value'] / $c['value'] - 1) < 1e-12);} }

    foreach ([[[1], []], [[true], [1]], [[INF], [1]]] as [$a,$b]) { throws(static fn(): array => burrowsDelta($a,$b)); }
});

test('state transition entropy shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/state-transition-entropy.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ($cases as $c){ $r = transitionEntropyFromStates($c['units']); same($r['states'],$c['states']); same($r['edges'],$c['edges']); if ($c['value'] === null){same($r['value'],null);} else {truthy(abs($r['value'] - $c['value']) < 1e-12);} }

    foreach ([[1], ["\xff"]] as $bad) { throws(static fn(): array => transitionEntropyFromStates($bad)); }
});

test('multiclass confusion shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/multiclass-confusion.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ($cases as $c){ $r = multiclassConfusionMetrics($c['matrix']); same($r['totalCount'],$c['total']);same($r['correctCount'],$c['correct']);same(count($r['classes']),count($c['classes']));
        foreach ($c['classes'] as $i => $expected){foreach ($expected as $key => $v){if ($v === null){same($r['classes'][$i][$key],null);} else {truthy(abs($r['classes'][$i][$key] - $v) < 1e-12);}}}

        foreach (['micro', 'macro'] as $key){$v = $c[$key];if ($v === null){same($r[$key.'F1']['value'],null);} else {truthy(abs($r[$key.'F1']['value'] - $v) < 1e-12);}}
    }

    foreach ([[[1, 2]], [[-1]], [[true]], [[9007199254740992]]] as $bad){throws(static fn(): array => multiclassConfusionMetrics($bad));}
});

test('smoothed distribution shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__.'/smoothed-distribution.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ($cases as $c){$r = smoothedDistribution($c['weights'],$c['alpha']);same($r['kind'],$c['kind']);same($r['reason'],$c['reason']);same($r['underflowIndices'],$c['underflow']);foreach ($c['prob'] as $i => $v){if ($v === null){same($r['probabilities'][$i],null);} elseif ($v < 1e-300){truthy($r['probabilities'][$i] == $v);} else {truthy(abs($r['probabilities'][$i] - $v) < 1e-12);}}}

    foreach ([[[-1], 0], [[true], 0], [[1], -1], [[NAN], 0], [[1], INF]] as [$w,$a]){throws(static fn(): array => smoothedDistribution($w,$a));}
});

test('corpus BLEU shared vectors', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/corpus-bleu.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $r = corpusBleu($case['candidates'], $case['references'], $case['maxOrder']);
        foreach (['kind', 'candidateLength', 'referenceLength'] as $key) { same($r[$key], $case[$key]); }

        foreach (['value', 'brevityPenalty'] as $key) {
            if ($case[$key] === null) { same($r[$key], null); } elseif (abs($r[$key] - $case[$key]) > 1e-14) { throw new RuntimeException('BLEU mismatch: ' . $case['name']); }
        }

        same($r['orders'] === null ? null : array_column($r['orders'], 'numerator'), $case['numerators']);
        same($r['orders'] === null ? null : array_column($r['orders'], 'denominator'), $case['denominators']);
    }

    throws(static fn(): array => corpusBleu([['a']], [[]], 1));
    throws(static fn(): array => corpusBleu([], [], 0));
});

test('single-reference chrF shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/chrf.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $r = chrf($case['candidate'], $case['reference'], $case['maxOrder'], $case['beta']);
        same($r['kind'], $case['kind']);
        foreach (['value', 'meanPrecision', 'meanRecall'] as $key) {
            if ($case[$key] === null) { same($r[$key], null); } elseif (abs($r[$key] - $case[$key]) > 1e-14) { throw new RuntimeException('chrF mismatch: ' . $case['name']); }
        }

        same($r['orders'] === null ? null : array_column($r['orders'], 'overlap'), $case['overlaps']);
    }

    foreach ([0, -1, true, INF, NAN] as $beta) { throws(static fn(): array => chrf([], [], 1, $beta)); }

    throws(static fn(): array => chrf([], [], 0));
    throws(static fn(): array => chrf([1], [], 1));
});

test('Self-BLEU shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/self-bleu.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $r = selfBleu($case['segments'], $case['maxOrder']);
        same($r['kind'], $case['kind']);
        same($r['evaluatedCount'], $case['evaluatedCount']);
        if ($case['value'] === null) { same($r['value'], null); } elseif (abs($r['value'] - $case['value']) > 1e-14) { throw new RuntimeException('Self-BLEU mismatch: ' . $case['name']); }

        same(count($r['scores']), count($case['individual']));
        foreach ($r['scores'] as $i => $score) {
            $value = $case['individual'][$i];
            if ($value === null) { same($score['value'], null); } elseif (abs($score['value'] - $value) > 1e-14) { throw new RuntimeException('Self-BLEU individual mismatch'); }
        }
    }

    throws(static fn(): array => selfBleu([], 0));
    throws(static fn(): array => selfBleu([[1]], 1));
});

test('exact paired sign flips use shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/paired-sign-flip.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $r = exactPairedSignFlip($case['differences']);
        foreach (['kind', 'observedSum', 'extremeCount', 'assignmentCount'] as $key) { same($r[$key], $case[$key]); }

        if ($case['value'] === null) { same($r['value'], null); } else { same($r['value'], (float) $case['value']); }
    }

    foreach ([[true], [1.5], [9007199254740992], [9007199254740991, 1], array_fill(0, 21, 0)] as $bad) {
        throws(static fn(): array => exactPairedSignFlip($bad));
    }
});

test('paired rank-biserial shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/paired-rank-biserial.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $r = pairedRankBiserial($case['differences']);
        foreach ($case as $key => $value) {
            if ($key === 'differences') { continue; }

            if ($key === 'value' && $value !== null) { same($r[$key], (float) $value); } else { same($r[$key], $value); }
        }
    }

    foreach ([[true], [1.5], [9007199254740992]] as $bad) { throws(static fn(): array => pairedRankBiserial($bad)); }
});

test('directional exact sign flips use shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/paired-sign-flip-alternatives.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $r = exactPairedSignFlip($case['differences'], $case['inputAlternative']);
        foreach (['kind', 'alternative', 'observedSum', 'extremeCount', 'assignmentCount'] as $key) { same($r[$key], $case[$key]); }

        if ($case['value'] === null) { same($r['value'], null); } else { same($r['value'], (float) $case['value']); }
    }

    throws(static fn(): array => exactPairedSignFlip([], 'invalid'));
});

test('Cliff delta shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/cliffs-delta.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $r = cliffsDelta($case['first'], $case['second']);
        foreach ($case as $key => $value) {
            if ($key === 'first' || $key === 'second') { continue; }

            if ($key === 'value' && $value !== null) { same($r[$key], (float) $value); } else { same($r[$key], $value); }
        }
    }

    foreach ([[true], [1.5], [9007199254740992]] as $bad) { throws(static fn(): array => cliffsDelta($bad, [])); }
});

test('scalar span partitions use shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/scalar-span-partition.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $r = validateScalarSpanPartition($case['source'], $case['target'], $case['spans']);
        foreach (['kind', 'valid', 'sourceScalarCount', 'targetScalarCount', 'issue'] as $key) { same($r[$key], $case[$key]); }

        same($r['source'],$case['source']); same($r['target'],$case['target']);
    }

    foreach ([[[0, 1, 0]], [[0, -1, 0, 1]], [[0, true, 0, 1]], [[0, 9007199254740992, 0, 1]]] as $bad) {
        throws(static fn(): array => validateScalarSpanPartition('', '', $bad));
    }

    $r = validateScalarSpanPartition("\xff", 'a', []); same($r['kind'],'unavailable'); same($r['valid'],null);
});

test('scalar span projection uses shared cases', static function (): void {
    $cases = json_decode(file_get_contents(__DIR__ . '/scalar-span-projection.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($cases as $case) {
        $r = projectScalarSpan($case['source'], $case['target'], $case['spans'], $case['start'], $case['end'], $case['direction']);
        foreach (['kind', 'outputInterval', 'spanIndices', 'issue'] as $key) { same($r[$key], $case[$key]); }
    }

    foreach ([[0, 0], [-1, 1], [0, 2]] as [$a,$b]) { throws(static fn(): array => projectScalarSpan('a','x',[[0, 1, 0, 1]],$a,$b)); }

    throws(static fn(): array => projectScalarSpan('a','x',[[0, 1, 0, 1]],0,1,'bad'));
    $r = projectScalarSpan("\xff",'x',[],0,1); same($r['kind'],'unavailable'); same($r['issue']['code'],'invalid-scalar-input');
});

echo PHP_EOL, "Result: $tests tests passed; $assertions assertions passed.", PHP_EOL;
