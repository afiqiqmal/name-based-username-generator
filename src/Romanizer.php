<?php

declare(strict_types=1);

namespace Afiqiqmal\UsernameGenerator;

use RuntimeException;
use Transliterator;

/**
 * Turns a name part in any script into lowercase ASCII letters and digits.
 */
final class Romanizer
{
    /**
     * Korean surnames in their customary spelling, not the Revised Romanization
     * ICU produces (김 is "kim", not "gim").
     */
    private const KOREAN_SURNAMES = [
        '김' => 'kim', '이' => 'lee', '리' => 'lee', '박' => 'park', '최' => 'choi', '정' => 'jung',
        '강' => 'kang', '조' => 'cho', '윤' => 'yoon', '장' => 'jang', '임' => 'lim', '림' => 'lim',
        '한' => 'han', '오' => 'oh', '서' => 'seo', '신' => 'shin', '권' => 'kwon', '황' => 'hwang',
        '안' => 'ahn', '송' => 'song', '류' => 'ryu', '유' => 'yoo', '홍' => 'hong', '전' => 'jeon',
        '고' => 'ko', '문' => 'moon', '양' => 'yang', '손' => 'son', '배' => 'bae', '백' => 'baek',
        '허' => 'heo', '노' => 'noh', '심' => 'shim', '하' => 'ha', '곽' => 'kwak', '성' => 'sung',
        '차' => 'cha', '주' => 'joo', '우' => 'woo', '구' => 'koo', '나' => 'na', '민' => 'min',
        '진' => 'jin', '지' => 'ji', '엄' => 'um', '채' => 'chae', '원' => 'won', '천' => 'chun',
        '방' => 'bang', '공' => 'kong', '현' => 'hyun', '변' => 'byun', '염' => 'yeom', '여' => 'yeo',
        '추' => 'choo', '도' => 'do', '소' => 'so', '석' => 'seok', '선' => 'sun', '설' => 'seol',
        '마' => 'ma', '길' => 'gil', '연' => 'yeon', '위' => 'wi', '표' => 'pyo', '명' => 'myung',
        '기' => 'ki', '반' => 'ban', '왕' => 'wang', '금' => 'keum', '옥' => 'ok', '육' => 'yook',
        '인' => 'in', '맹' => 'maeng', '제' => 'je', '모' => 'mo', '탁' => 'tak', '국' => 'kook',
        '남궁' => 'namgoong', '황보' => 'hwangbo', '제갈' => 'jegal', '선우' => 'sunwoo', '독고' => 'dokgo',
    ];

    /**
     * Common Arabic, Persian, Urdu, Hebrew and Indic names in their customary spelling. Arabic and
     * Hebrew script usually leave out vowels, so letter-by-letter transliteration gives "mhmd" for محمد.
     */
    private const COMMON_NAMES = [
        // Arabic and Persian
        'محمد' => 'muhammad', 'أحمد' => 'ahmad', 'علي' => 'ali', 'حسن' => 'hassan', 'حسين' => 'hussein',
        'عمر' => 'omar', 'عثمان' => 'othman', 'خالد' => 'khalid', 'يوسف' => 'yusuf', 'إبراهيم' => 'ibrahim',
        'عبدالله' => 'abdullah', 'عبد الله' => 'abdullah', 'عبدالرحمن' => 'abdulrahman', 'عبد الرحمن' => 'abdulrahman',
        'عبدالعزيز' => 'abdulaziz', 'عبد العزيز' => 'abdulaziz', 'مصطفى' => 'mustafa', 'محمود' => 'mahmoud',
        'سعيد' => 'saeed', 'سعد' => 'saad', 'فاطمة' => 'fatima', 'عائشة' => 'aisha', 'مريم' => 'maryam',
        'زينب' => 'zainab', 'خديجة' => 'khadija', 'نور' => 'nour', 'ليلى' => 'layla', 'سارة' => 'sara',
        'هدى' => 'huda', 'أمينة' => 'amina', 'سلمان' => 'salman', 'فيصل' => 'faisal', 'طارق' => 'tariq',
        'ياسر' => 'yasser', 'ناصر' => 'nasser', 'كريم' => 'karim', 'رشيد' => 'rashid', 'حمزة' => 'hamza',
        'بلال' => 'bilal', 'إسماعيل' => 'ismail', 'موسى' => 'musa', 'عيسى' => 'isa', 'هارون' => 'harun',
        'صالح' => 'saleh', 'جمال' => 'jamal', 'منصور' => 'mansour', 'زيد' => 'zaid', 'سليمان' => 'sulaiman',
        'عادل' => 'adel', 'وليد' => 'walid', 'هشام' => 'hisham', 'نبيل' => 'nabil', 'سامي' => 'sami',
        'رامي' => 'rami', 'أنس' => 'anas', 'آدم' => 'adam', 'ياسمين' => 'yasmin', 'رانيا' => 'rania',
        'دينا' => 'dina', 'منى' => 'mona', 'سلمى' => 'salma', 'حنان' => 'hanan', 'أبو' => 'abu', 'بكر' => 'bakr',
        'رضا' => 'reza', 'مهدي' => 'mehdi', 'زهرا' => 'zahra', 'حسيني' => 'hosseini', 'رضايي' => 'rezaei',
        'محمدي' => 'mohammadi', 'احمدي' => 'ahmadi', 'كريمي' => 'karimi', 'جعفر' => 'jafar', 'نادر' => 'nader',
        'موسوي' => 'mousavi', 'جعفري' => 'jafari', 'صادقي' => 'sadeghi', 'رحيمي' => 'rahimi', 'كاظمي' => 'kazemi',
        'تهراني' => 'tehrani', 'قاسمي' => 'ghasemi', 'نوري' => 'nouri', 'عباسي' => 'abbasi', 'اكبري' => 'akbari',
        'سارا' => 'sara', 'نازنين' => 'nazanin', 'امير' => 'amir', 'پريسا' => 'parisa', 'آرش' => 'arash',
        'كوروش' => 'kourosh', 'شيرين' => 'shirin', 'بهرام' => 'bahram', 'داريوش' => 'dariush', 'نسرين' => 'nasrin',
        'الهاشمي' => 'alhashemi', 'المصري' => 'almasri', 'الأحمد' => 'alahmad', 'العلي' => 'alali',
        // Urdu
        'عمران' => 'imran', 'خان' => 'khan', 'نواز' => 'nawaz', 'شريف' => 'sharif', 'بلاول' => 'bilawal',
        'بھٹو' => 'bhutto', 'عائشہ' => 'ayesha', 'قريشي' => 'qureshi', 'چودھری' => 'chaudhry', 'ملک' => 'malik',
        // Indic surnames whose usual spelling differs from the letters
        'ਸਿੰਘ' => 'singh', 'ਕੌਰ' => 'kaur', 'ਗਿੱਲ' => 'gill', 'ਸੰਧੂ' => 'sandhu', 'ਢਿੱਲੋਂ' => 'dhillon',
        'सिंह' => 'singh', 'वर्मा' => 'verma', 'अग्रवाल' => 'agarwal', 'चौधरी' => 'chaudhary', 'दीक्षित' => 'dixit',
        // Hebrew
        'דוד' => 'david', 'כהן' => 'cohen', 'לוי' => 'levi', 'משה' => 'moshe', 'יוסף' => 'yosef',
        'אברהם' => 'avraham', 'יצחק' => 'yitzhak', 'יעקב' => 'yaakov', 'שרה' => 'sarah', 'רחל' => 'rachel',
        'לאה' => 'leah', 'רבקה' => 'rivka', 'מרים' => 'miriam', 'דניאל' => 'daniel', 'שמואל' => 'shmuel',
        'אליהו' => 'eliyahu', 'נועה' => 'noa', 'תמר' => 'tamar', 'יונתן' => 'yonatan', 'מיכאל' => 'michael',
        'אורי' => 'ori', 'נועם' => 'noam', 'איתי' => 'itai', 'יעל' => 'yael', 'שירה' => 'shira',
        'אהרון' => 'aharon', 'בנימין' => 'binyamin', 'חיים' => 'chaim', 'אסתר' => 'esther', 'חנה' => 'hana',
        'מזרחי' => 'mizrahi', 'פרץ' => 'peretz', 'ביטון' => 'biton', 'דהן' => 'dahan', 'פרידמן' => 'friedman',
        'גולדברג' => 'goldberg', 'שפירא' => 'shapira', 'רוזנברג' => 'rosenberg', 'אזולאי' => 'azulay',
    ];

    /** Indic consonants written with ISO 15919 letters, spelt the way names are usually written. */
    private const INDIC_RULES = "ś > sh; Ś > Sh; ṣ > sh; Ṣ > Sh; ch > chh; c > ch; r\u{0325} > ri; ṁ > n; ṃ > m;";

    /**
     * Tamil ச is usually written "s" in names (சுரேஷ் is "suresh"), and க, ட, த, ப between
     * vowels are voiced (முருகன் is "murugan").
     */
    private const TAMIL_RULES = '$v = [aeiouāīūēōAEIOU]; ś > sh; Ś > Sh; ṣ > sh; Ṣ > Sh; c > s; $v { k } $v > g; $v { ṭ } $v > d; $v { t } $v > d; $v { p } $v > b;';

    /** Russian, Belarusian, Serbian and Macedonian Cyrillic, spelt the way names appear in passports and the press. */
    private const CYRILLIC = [
        'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'yo', 'ж' => 'zh', 'з' => 'z',
        'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r',
        'с' => 's', 'т' => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'kh', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'shch',
        'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya', 'ў' => 'u',
        'ђ' => 'dj', 'ј' => 'j', 'љ' => 'lj', 'њ' => 'nj', 'ћ' => 'c', 'џ' => 'dz', 'ѓ' => 'gj', 'ќ' => 'kj', 'ѕ' => 'dz', 'ө' => 'o', 'ү' => 'u', 'һ' => 'h', 'қ' => 'q', 'ғ' => 'gh', 'ң' => 'ng', 'ә' => 'a', 'ұ' => 'u',
    ];

    /** Ukrainian differs from Russian for these letters (Ukrainian national transliteration). */
    private const UKRAINIAN = [
        'г' => 'h', 'ґ' => 'g', 'и' => 'y', 'і' => 'i', 'ї' => 'yi', 'є' => 'ye',
    ];

    private const ARMENIAN = [
        'ու' => 'u', 'և' => 'ev', 'ա' => 'a', 'բ' => 'b', 'գ' => 'g', 'դ' => 'd', 'ե' => 'e', 'զ' => 'z', 'է' => 'e',
        'ը' => 'y', 'թ' => 't', 'ժ' => 'zh', 'ի' => 'i', 'լ' => 'l', 'խ' => 'kh', 'ծ' => 'ts', 'կ' => 'k', 'հ' => 'h',
        'ձ' => 'dz', 'ղ' => 'gh', 'ճ' => 'ch', 'մ' => 'm', 'յ' => 'y', 'ն' => 'n', 'շ' => 'sh', 'ո' => 'o', 'չ' => 'ch',
        'պ' => 'p', 'ջ' => 'j', 'ռ' => 'r', 'ս' => 's', 'վ' => 'v', 'տ' => 't', 'ր' => 'r', 'ց' => 'ts', 'ւ' => 'v',
        'փ' => 'p', 'ք' => 'k', 'օ' => 'o', 'ֆ' => 'f',
    ];

    /** Latin letters ICU's Latin-ASCII leaves out: Azerbaijani Əliyev is "aliyev", Akan Kɔfi "kofi". */
    private const LATIN_EXTRA = [
        'ə' => 'a', 'Ə' => 'A', 'ǝ' => 'e', 'Ǝ' => 'E', 'ɔ' => 'o', 'Ɔ' => 'O', 'ɣ' => 'g', 'Ɣ' => 'G', 'ʒ' => 'z', 'Ʒ' => 'Z',
    ];

    /** ICU writes ヴィ as "vui". */
    private const KANA_V = [
        'ヴァ' => 'va', 'ヴィ' => 'vi', 'ヴェ' => 've', 'ヴォ' => 'vo',
        'ゔぁ' => 'va', 'ゔぃ' => 'vi', 'ゔぇ' => 've', 'ゔぉ' => 'vo',
    ];

    /** @var array<string, string>|null */
    private static ?array $commonNames = null;

    /** @var array<string, Transliterator> */
    private static array $transliterators = [];

    public function romanize(string $text): string
    {
        if (($known = $this->commonName($text)) !== null) {
            return $known;
        }

        $words = preg_split('/[\s\-‐]+/u', $text, flags: PREG_SPLIT_NO_EMPTY) ?: [];

        return implode('', array_map($this->romanizeWord(...), $words));
    }

    public function romanizeFamily(string $family, ChineseDialect $dialect = ChineseDialect::Mandarin): string
    {
        $dialectal = match ($dialect) {
            ChineseDialect::Mandarin => null,
            ChineseDialect::Hokkien => ChineseSurnames::HOKKIEN[$family] ?? null,
            ChineseDialect::Cantonese => ChineseSurnames::CANTONESE[$family] ?? null,
        };

        return self::KOREAN_SURNAMES[$family] ?? Japanese::SURNAMES[$family] ?? $dialectal ?? $this->romanize($family);
    }

    /** A given name, read as Japanese after a Japanese surname in kanji. */
    public function romanizeGiven(string $given, ?string $family): string
    {
        if ($family !== null && isset(Japanese::SURNAMES[$family], Japanese::GIVEN[$given])) {
            return Japanese::GIVEN[$given];
        }

        return $this->romanize($given);
    }

    private function romanizeWord(string $word): string
    {
        if (($known = $this->commonName($word)) !== null) {
            return $known;
        }

        if (preg_match('/\p{Cyrillic}/u', $word) === 1) {
            return $this->romanizeCyrillic($word);
        }

        if (preg_match('/\p{Armenian}/u', $word) === 1) {
            // Initial ե and ո are pronounced "ye" and "vo": Երևան is Yerevan.
            $word = (string) preg_replace(['/^ե/u', '/^ո(?!ւ)/u'], ['յե', 'վո'], mb_strtolower($word));

            return $this->latinOnly(strtr($word, self::ARMENIAN));
        }

        if (preg_match('/\p{Greek}/u', $word) === 1) {
            return $this->latinOnly(self::transliterator(':: Greek-Latin/UNGEGN; :: Latin-ASCII; :: Lower;')->transliterate($word) ?: '');
        }

        if (preg_match('/\p{Thai}/u', $word) === 1) {
            return $this->latinOnly(Thai::romanize($word));
        }

        $indic = preg_match('/[\p{Devanagari}\p{Bengali}\p{Gurmukhi}\p{Gujarati}\p{Oriya}\p{Tamil}\p{Telugu}\p{Kannada}\p{Malayalam}]/u', $word) === 1;
        $rules = match (true) {
            !$indic => '',
            preg_match('/\p{Tamil}/u', $word) === 1 => self::TAMIL_RULES,
            default => self::INDIC_RULES,
        };

        $latin = self::transliterator(':: Any-Latin; '.$rules.' :: Latin-ASCII; :: Lower;')->transliterate(strtr($word, self::LATIN_EXTRA + self::KANA_V));

        $latin = $this->latinOnly($latin === false ? '' : $latin);

        // Japanese long vowels are written single in names: さとう is "sato", ゆうき is "yuki" (いのうえ stays "inoue").
        if (preg_match('/[\p{Hiragana}\p{Katakana}]/u', $word) === 1) {
            return (string) preg_replace(['/ou(?![aeiou])/', '/uu(?![aeiou])/', '/oo(?![aeiou])/'], ['o', 'u', 'o'], $latin);
        }

        return $indic && $this->dropsFinalSchwa($word) ? (string) preg_replace('/(?<=..)a$/', '', $latin) : $latin;
    }

    private function romanizeCyrillic(string $word): string
    {
        $word = mb_strtolower($word);
        $map = preg_match('/[іїєґ]/u', $word) === 1 ? [...self::CYRILLIC, ...self::UKRAINIAN] : self::CYRILLIC;

        // Дмитрий is "dmitry" and Достоевский "dostoevsky", not "dmitriy".
        $word = (string) preg_replace('/[иы]й$/u', 'y', $word);

        return $this->latinOnly(self::transliterator(':: Any-Latin; :: Latin-ASCII; :: Lower;')->transliterate(strtr($word, $map)) ?: '');
    }

    private function latinOnly(string $text): string
    {
        return (string) preg_replace('/[^a-z0-9]+/', '', strtolower($text));
    }

    /**
     * Hindi, Bengali, Punjabi and Gujarati do not pronounce the vowel after a final single
     * consonant: राहुल is "rahul", not "rahula". After a consonant cluster it stays: कृष्ण is "krishna".
     */
    private function dropsFinalSchwa(string $word): bool
    {
        if (preg_match('/[\p{Devanagari}\p{Bengali}\p{Gurmukhi}\p{Gujarati}]/u', $word) !== 1) {
            return false;
        }

        // Last letter a consonant (optionally with a nukta), not preceded by a virama.
        return preg_match('/(?<![\x{094D}\x{09CD}\x{0A4D}\x{0ACD}])[\x{0915}-\x{0939}\x{0958}-\x{095F}\x{0995}-\x{09B9}\x{09DC}-\x{09DF}\x{0A15}-\x{0A39}\x{0A59}-\x{0A5E}\x{0A95}-\x{0AB9}][\x{093C}\x{09BC}\x{0A3C}\x{0ABC}]?$/u', $word) === 1;
    }

    private function commonName(string $text): ?string
    {
        if (self::$commonNames === null) {
            self::$commonNames = [];
            foreach (self::COMMON_NAMES as $name => $latin) {
                self::$commonNames[self::normalizeAbjad($name)] = $latin;
            }
        }

        return self::$commonNames[self::normalizeAbjad($text)] ?? null;
    }

    /** Removes vowel marks and unifies letter variants, so spelling variants of one name match. */
    private static function normalizeAbjad(string $text): string
    {
        $text = (string) preg_replace('/[\x{0591}-\x{05C7}\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', trim($text));

        return strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ی' => 'ي', 'ک' => 'ك', 'ۀ' => 'ه', 'ة' => 'ه']);
    }

    private static function transliterator(string $rules): Transliterator
    {
        return self::$transliterators[$rules] ??= Transliterator::createFromRules($rules)
            ?? throw new RuntimeException(sprintf('Could not create ICU transliterator "%s": %s', $rules, intl_get_error_message()));
    }
}
