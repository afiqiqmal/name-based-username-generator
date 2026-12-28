<?php

declare(strict_types=1);

namespace Afiqiqmal\UsernameGenerator;

use Normalizer;

/**
 * Splits a full name into given, middle and family parts, knowing about
 * titles, suffixes, family-name particles, patronymics and name order
 * across many cultures.
 */
final class NameParser
{
    /**
     * Leading honorifics and titles, compared lowercase without dots. Multi-word titles are listed first.
     * Words that are also common names (Pan, Pak, Tuan, Imam, Gen, Ma) are deliberately left out.
     */
    private const TITLES = [
        'yang amat berhormat', 'yang berbahagia', 'tuan haji', 'puan hajjah', 'puan hajah',
        'datuk wira', 'dato wira', 'datuk paduka', 'dato paduka',
        'tan sri', 'puan sri', 'toh puan', 'datuk seri', 'dato seri', 'datin seri', 'datuk sri', 'dato sri', 'datin sri', 'datin paduka', 'yang berhormat',
        'mr', 'mrs', 'ms', 'miss', 'mx', 'master', 'dr', 'doctor', 'prof', 'professor', 'sir', 'dame', 'lord', 'lady',
        'rev', 'reverend', 'fr', 'father', 'pastor', 'capt', 'captain', 'col', 'sgt', 'lt', 'maj', 'cpl',
        'haji', 'hajjah', 'hajah', 'hj', 'hjh', 'yb', 'yab', 'ybhg', 'ybrs', 'datuk', 'dato', 'datin', 'tun', 'ir', 'ts', 'encik', 'en', 'cik', 'puan', 'pn',
        'sheikh', 'shaikh', 'sheik', 'syeikh', 'ustaz', 'ustazah', 'ustadz', 'drs', 'dra',
        'herr', 'frau', 'monsieur', 'madame', 'mme', 'mlle', 'señor', 'senor', 'señora', 'senora', 'señorita', 'srta',
        'sr', 'sra', 'dott', 'dottssa', 'sig', 'sigra', 'signor', 'signora', 'bapak', 'ibu',
        'shri', 'shree', 'smt', 'kumari', 'gospodin', 'gospozha',
        // Thai: Mr, Mrs, Miss, Master (ด.ช.), Miss for girls (ด.ญ.)
        'นาย', 'นาง', 'นางสาว', 'ดช', 'ดญ',
    ];

    /** Thai titles, often written without a space before the name: "นายสมชาย". */
    private const THAI_TITLES = ['นางสาว', 'นาย', 'นาง'];

    /** Trailing suffixes and post-nominals, compared lowercase without dots. */
    private const SUFFIXES = [
        'jr', 'sr', 'snr', 'jnr', 'junior', 'senior', 'ii', 'iii', 'iv',
        'phd', 'md', 'dds', 'esq', 'cpa', 'mba', 'msc', 'bsc', 'jd', 'rn', 'obe', 'mbe', 'cbe', 'kbe',
        'mbbs', 'llb', 'llm', 'dphil', 'cfa', 'pmp', 'frcs', 'mrcp', '2nd', '3rd', '4th',
        // Indonesian degrees: S.H., S.E., S.Kom., M.M.…
        'sh', 'se', 'skom', 'spd', 'ssi', 'sked', 'sag', 'ssos', 'mm', 'mh', 'mkom', 'msi', 'mpd', 'mt',
    ];

    /** Lowercase particles that belong to the family name that follows them. */
    private const PARTICLES = [
        'van', 'von', 'der', 'den', 'de', 'del', 'della', 'delle', 'dello', 'degli', 'dei', 'di', 'da', 'das', 'do',
        'dos', 'du', 'des', 'dela', 'delos', 'la', 'le', 'lo', 'las', 'los', 'ter', 'ten', 'te', 'zu', 'zum', 'zur', 'af', 'av',
        'al', 'el', 'ben', 'bat', 'آل', 'st', 'saint', 'sainte', 'mac', 'ap', 'ó', 'ní', 'nic', 'ui', 't', 'und',
    ];

    /** Arabic particles that start a family or tribe name after the father's name: "bin Salman Al Saud". */
    private const TRIBE_PARTICLES = ['al', 'el', 'آل'];

    /**
     * Turkic words after the father's name, meaning "son of" or "daughter of": in
     * "İlham Heydər oğlu Əliyev", Heydər oğlu is the patronymic, not a middle name.
     */
    private const TURKIC_PATRONYMICS = ['oglu', 'oğlu', 'ogly', 'ogli', 'oğli', 'qizi', 'qızı', 'kizi', 'kızı', 'gizi', 'kyzy', 'qyzy', 'uly', 'uulu'];

    /** Lowercase words that mean "child of"; what follows is the father's name, not a family name. */
    private const PATRONYMIC_CONNECTORS = [
        'bin', 'binti', 'binte', 'bint', 'bte', 'bt', 'ibn', 'a/l', 'a/p', 's/o', 'd/o', 'w/o', 'anak', 'ak',
        'بن', 'بنت', 'ابن', 'בן', 'בת',
    ];

    /** Arabic prefixes that form one given name with the next word ("Abdul Rahman", "Abu Bakar"). */
    private const GIVEN_NAME_PREFIXES = ['abd', 'abdul', 'abdel', 'abdal', 'abdil', 'abdur', 'abu', 'abou', 'عبد', 'ابو', 'أبو'];

    /** Two-character surnames, in simplified and traditional Chinese and in Korean. */
    private const COMPOUND_SURNAMES = [
        '欧阳', '歐陽', '司马', '司馬', '诸葛', '諸葛', '上官', '东方', '東方', '皇甫', '尉迟', '尉遲', '公孙', '公孫',
        '慕容', '长孙', '長孫', '宇文', '司徒', '夏侯', '令狐', '轩辕', '軒轅', '端木', '独孤', '獨孤', '南宫', '南宮',
        '西门', '西門', '申屠', '闻人', '聞人', '澹台', '澹臺', '赫连', '赫連', '呼延', '拓跋', '百里', '东郭', '東郭',
        '남궁', '황보', '제갈', '선우', '독고', '사공', '서문', '동방',
    ];

    /**
     * Chinese (Mandarin pinyin, Wade-Giles, Hokkien, Cantonese, Hakka, Teochew) and Korean surnames
     * in Latin letters. A name starting with one of these and followed only by syllables, like
     * "Tan Wei Ming" or "Lee Kuan Yew", is written family name first. English words such as
     * Long, Young and King are left out.
     */
    private const ROMANIZED_SURNAMES = [
        'ang', 'au', 'aw', 'bai', 'cai', 'cao', 'chai', 'chan', 'chang', 'chau', 'cheah', 'chee', 'chen', 'cheng', 'cheong',
        'cheung', 'chew', 'chia', 'chiam', 'chin', 'chiu', 'choi', 'chong', 'chow', 'choy', 'chu', 'chua', 'chuah', 'chung',
        'dai', 'deng', 'ding', 'dong', 'du', 'fan', 'fang', 'feng', 'fong', 'foo', 'fu', 'fung', 'gan', 'gao', 'goh', 'gong',
        'guo', 'han', 'hau', 'he', 'heng', 'ho', 'hoh', 'hong', 'hou', 'hu', 'hua', 'huang', 'hui', 'hung', 'jiang', 'jin',
        'kang', 'kee', 'khoo', 'koay', 'koh', 'kok', 'kong', 'kuan', 'kuah', 'kwan', 'kwok', 'lai', 'lam', 'lau', 'law',
        'lee', 'leong', 'leow', 'leung', 'li', 'liang', 'liao', 'liew', 'lim', 'lin', 'ling', 'liu', 'loh', 'loke', 'loo',
        'low', 'lu', 'lui', 'luo', 'mah', 'mak', 'mok', 'neo', 'ng', 'ngai', 'oh', 'ong', 'ooi', 'pan', 'pang', 'peng',
        'phang', 'poh', 'quek', 'seah', 'see', 'seow', 'shen', 'shi', 'sia', 'siew', 'sim', 'soh', 'soo', 'song', 'su',
        'sun', 'sze', 'tai', 'tan', 'tang', 'tay', 'tee', 'teh', 'teng', 'teo', 'teoh', 'tham', 'thong', 'tian', 'tiong',
        'toh', 'tong', 'tsai', 'tsang', 'tse', 'tsui', 'tung', 'wan', 'wang', 'wee', 'wei', 'wong', 'woo', 'wu', 'xia',
        'xiao', 'xie', 'xu', 'xue', 'yan', 'yang', 'yao', 'yap', 'ye', 'yeap', 'yee', 'yeo', 'yeoh', 'yeong', 'yew', 'yim',
        'yip', 'yong', 'yu', 'yuan', 'yue', 'zeng', 'zhang', 'zhao', 'zheng', 'zhong', 'zhou', 'zhu',
        // Sabah and Sarawak (Foochow, Hakka) spellings
        'hii', 'kiu', 'kho', 'kong', 'kuek', 'lau', 'lok', 'ngu', 'pua', 'phua', 'sii', 'tie', 'ting', 'tiu', 'ung', 'yii',
        // Korean
        'ahn', 'bae', 'baek', 'byun', 'cha', 'chae', 'cho', 'choo', 'gil', 'ha', 'heo', 'hwang', 'jang', 'jeon', 'jeong',
        'jo', 'joo', 'jung', 'kim', 'ko', 'kwak', 'kwon', 'moon', 'nam', 'noh', 'park', 'ryu', 'seo', 'seong', 'shim',
        'shin', 'sung', 'um', 'yoo', 'yoon', 'namgoong', 'hwangbo', 'jegal', 'sunwoo',
    ];

    /** Vietnamese surnames in plain Latin letters: the given name is the last word ("Nguyen Van An"). */
    private const VIETNAMESE_SURNAMES = [
        'nguyen', 'tran', 'le', 'pham', 'hoang', 'huynh', 'phan', 'vu', 'vo', 'dang', 'bui', 'do', 'duong', 'ngo',
        'dinh', 'trinh', 'truong', 'mai', 'ly', 'ta', 'quach', 'luong', 'kieu', 'thai', 'trieu',
    ];

    public function parse(string $name, NameOrder $order = NameOrder::Auto): ParsedName
    {
        $name = $this->clean($name);

        // "John·Smith" / "ジョン・スミス": a foreign name written in CJK, always given name first.
        if (preg_match('/[·・•‧･]/u', $name) === 1) {
            $name = (string) preg_replace('/\s*[·・•‧･]\s*/u', ' ', $name);
            $order = $order === NameOrder::Auto ? NameOrder::GivenFirst : $order;
        }

        [$name, $reordered] = $this->resolveComma($name);
        if ($reordered && $order === NameOrder::Auto) {
            $order = NameOrder::GivenFirst;
        }

        $tokens = $this->stripTrailingConnectors($this->stripSuffixes($this->stripTitles($this->tokenize($name))));

        if ($tokens === []) {
            return new ParsedName('');
        }

        if ($order === NameOrder::Auto && ($romanized = $this->parseRomanizedEastAsian($tokens)) !== null) {
            return $romanized;
        }

        // "Иванов Иван Иванович": Russian, Ukrainian and Belarusian forms put the family name first
        // when the patronymic comes last.
        if ($order === NameOrder::Auto && count($tokens) === 3 && $this->isEastSlavicPatronymic($tokens[2]) && !$this->isEastSlavicPatronymic($tokens[1])) {
            return new ParsedName($tokens[1], [$tokens[2]], $tokens[0], order: NameOrder::FamilyFirst);
        }

        if ($order === NameOrder::Auto) {
            $order = $this->detectOrder($tokens);
        }

        return $order === NameOrder::FamilyFirst
            ? $this->parseFamilyFirst($tokens)
            : $this->parseGivenFirst($tokens);
    }

    /**
     * A name whose parts come from separate given-name and family-name fields: which part is the
     * family name is not guessed. Titles and degrees are still removed, a family name written
     * "bin Ismail" is a father's name, and a Chinese, Korean, Japanese or Vietnamese given name
     * keeps all its syllables ("Wei Ming" with "Tan" is weiming.tan).
     */
    public function parseParts(string $given, string $family): ParsedName
    {
        $given = $this->partTokens($given);
        $family = $this->partTokens($family);

        if ($given === []) {
            return new ParsedName(implode(' ', $family));
        }

        // "bin Ismail", "a/l Muthu" in the family-name field.
        if ($family !== [] && $this->isConnector($family[0])) {
            $father = $this->fatherName(array_slice($family, 1));
            [$first, $middle] = $this->takeGiven($given);

            return $father === []
                ? new ParsedName($first, $middle)
                : new ParsedName($first, $middle, implode(' ', $father), patronymic: true);
        }

        if ($family !== []) {
            $tokens = [implode(' ', $family), ...$given];

            if (preg_match('/^[\p{Han}\p{Hangul}\p{Hiragana}\p{Katakana}ー ]+$/u', implode(' ', $given)) === 1) {
                return $this->parseFamilyFirst($tokens);
            }

            $romanized = count($family) === 1 ? $this->parseRomanizedEastAsian($tokens) : null;
            if ($romanized !== null && $romanized->order === NameOrder::FamilyFirst) {
                return $romanized;
            }
        }

        [$first, $middle] = $this->takeGiven($given);

        return new ParsedName($first, $middle, $family === [] ? null : implode(' ', $family));
    }

    /**
     * @return list<string>
     */
    private function partTokens(string $part): array
    {
        $part = (string) preg_replace('/\s*[·・•‧･,]\s*/u', ' ', $this->clean($part));

        return $this->stripTrailingConnectors($this->stripSuffixes($this->stripTitles($this->tokenize($part)), keep: 1));
    }

    private function clean(string $name): string
    {
        // Invalid bytes (a Latin-1 "é") would make every /u regex below return nothing.
        $name = mb_scrub($name, 'UTF-8');
        $name = Normalizer::normalize($name, Normalizer::FORM_C) ?: $name;

        // Nicknames: Robert "Bob" Smith, Robert (Bob) Smith, Robert 'Bob' Smith.
        $name = (string) preg_replace('/\([^)]*\)|\[[^\]]*\]|"[^"]*"|“[^”]*”|(?<=^|\s)[\'‘][^\'’\s]+[\'’](?=\s|$)/u', ' ', $name);

        // Every kind of whitespace (including the ideographic space U+3000) becomes one space.
        return trim((string) preg_replace('/[\s\x{3000}]+/u', ' ', $name));
    }

    /**
     * "Smith, John" becomes "John Smith"; "John Smith, PhD" drops the suffix.
     *
     * @return array{string, bool} the name, and whether it was reordered
     */
    private function resolveComma(string $name): array
    {
        if (!str_contains($name, ',')) {
            return [$name, false];
        }

        $parts = array_values(array_filter(
            array_map('trim', explode(',', $name)),
            fn (string $part): bool => $part !== '' && !$this->isAllSuffixes($part),
        ));

        if (count($parts) === 2) {
            return [$parts[1].' '.$parts[0], true];
        }

        return [implode(' ', $parts), false];
    }

    private function isAllSuffixes(string $part): bool
    {
        foreach (explode(' ', $part) as $word) {
            if (!in_array($this->key($word), self::SUFFIXES, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<string>
     */
    private function tokenize(string $name): array
    {
        $tokens = [];

        foreach (explode(' ', $name) as $i => $token) {
            // A title written without a space: "Dr.John", "Hj.Ahmad", "นายสมชาย".
            if (preg_match('/^([^.]+)\.(\p{L}.*)$/u', $token, $match) === 1 && in_array($this->key($match[1]), self::TITLES, true)) {
                $tokens[] = $match[1].'.';
                $token = $match[2];
            } elseif ($i === 0) {
                foreach (self::THAI_TITLES as $title) {
                    if (str_starts_with($token, $title)) {
                        if (mb_strlen($token) - mb_strlen($title) >= 2) {
                            $tokens[] = $title;
                            $token = substr($token, strlen($title));
                        }
                        break;
                    }
                }
            }

            if ($this->key($token) !== '') {
                $tokens[] = $token;
            }
        }

        return $tokens;
    }

    /**
     * @param list<string> $tokens
     * @return list<string>
     */
    private function stripTitles(array $tokens): array
    {
        $stripped = true;

        while ($stripped && count($tokens) > 1) {
            $stripped = false;

            foreach (self::TITLES as $title) {
                $words = count(explode(' ', $title));
                if (count($tokens) <= $words) {
                    continue;
                }

                $candidate = implode(' ', array_map($this->key(...), array_slice($tokens, 0, $words)));
                if ($candidate === $title) {
                    $tokens = array_slice($tokens, $words);
                    $stripped = true;
                    break;
                }
            }
        }

        return $tokens;
    }

    /**
     * @param list<string> $tokens
     * @return list<string>
     */
    private function stripSuffixes(array $tokens, int $keep = 2): array
    {
        // "John Smith Jr" becomes "John Smith"; a name is never cut below two words (one for a part).
        while (count($tokens) > $keep && in_array($this->key(end($tokens)), self::SUFFIXES, true)) {
            array_pop($tokens);
        }

        return $tokens;
    }

    /**
     * "Ahmad Ismail bin" (an unfinished form field) becomes "Ahmad Ismail".
     *
     * @param list<string> $tokens
     * @return list<string>
     */
    private function stripTrailingConnectors(array $tokens): array
    {
        // "Wang Bin", "Li Bin": a Chinese given name, not a connector.
        if (count($tokens) === 2 && in_array($this->fold((string) transliterator_transliterate('Any-Latin', $tokens[0])), self::ROMANIZED_SURNAMES, true)) {
            return $tokens;
        }

        while (count($tokens) > 1 && $this->isConnector(end($tokens))) {
            array_pop($tokens);
        }

        return $tokens;
    }

    private function isConnector(string $token): bool
    {
        return in_array($this->key($token, keepSlash: true), self::PATRONYMIC_CONNECTORS, true);
    }

    /** Ivanovich, Ivanovna, Іванівна, Ильич: a Russian, Ukrainian or Belarusian patronymic. */
    private function isEastSlavicPatronymic(string $token): bool
    {
        return preg_match('/(ович|евич|ьич|овна|евна|ична|івна|ївна|ovich|evich|ovna|evna|ivna|ichna)$/iu', $token) === 1;
    }

    /**
     * @param list<string> $tokens
     */
    private function detectOrder(array $tokens): NameOrder
    {
        // Chinese, Japanese and Korean put the family name first.
        if (preg_match('/[\p{Han}\p{Hangul}\p{Hiragana}\p{Katakana}]/u', $tokens[0]) === 1) {
            return NameOrder::FamilyFirst;
        }

        // Vietnamese: letters only Vietnamese uses (ơ, ư, and the stacked diacritics of U+1EA0–U+1EF9),
        // except ẹ and ọ, which Yoruba uses too (Adéyẹmí).
        if (count($tokens) > 1 && $this->hasVietnameseLetters($tokens)) {
            return NameOrder::FamilyFirst;
        }

        return NameOrder::GivenFirst;
    }

    /**
     * Chinese, Korean and Vietnamese names written in plain Latin letters:
     * "Tan Wei Ming", "Lee Kuan Yew", "Kim Min-jun", "Nguyen Van An", and the Malaysian and
     * Singaporean habit of an English name in front: "Jason Tan Wei Ming".
     *
     * @param list<string> $tokens
     */
    private function parseRomanizedEastAsian(array $tokens): ?ParsedName
    {
        if (count($tokens) < 2 || preg_match('/[^\p{Latin}\s\-\'’.]/u', implode(' ', $tokens)) === 1) {
            return null;
        }

        // "Ahmad bin Ali" is Malay; "Wang Bin" is Chinese (Bin is a given name).
        foreach (array_slice($tokens, 1, -1) as $token) {
            if ($this->isConnector($token)) {
                return null;
            }
        }

        $keys = array_map($this->fold(...), $tokens);

        // Vietnamese: family name, middle names, then the given name. Recognised by a Vietnamese surname,
        // or by the middle names Văn and Thị after any surname ("Lam Van Hung", "Ho Thi Lan").
        $vietnameseMiddle = count($tokens) > 2 && in_array($keys[1], ['van', 'thi'], true)
            && (in_array($keys[0], self::ROMANIZED_SURNAMES, true) || in_array($keys[0], self::VIETNAMESE_SURNAMES, true));
        if ((in_array($keys[0], self::VIETNAMESE_SURNAMES, true) || $vietnameseMiddle) && $this->allSyllables(array_slice($tokens, 1))) {
            return $this->parseFamilyFirst($tokens);
        }

        // Letters only Vietnamese uses: leave it to the Vietnamese rule in detectOrder().
        if ($this->hasVietnameseLetters($tokens)) {
            return null;
        }

        // Only syllables may follow the family name: check once, not again after every candidate.
        $lastOther = 0;
        foreach ($tokens as $i => $token) {
            if (!$this->allSyllables([$token])) {
                $lastOther = $i;
            }
        }

        foreach ($keys as $i => $key) {
            if ($i < $lastOther || !in_array($key, self::ROMANIZED_SURNAMES, true)) {
                continue;
            }

            $rest = array_slice($tokens, $i + 1);
            if ($rest === []) {
                continue;
            }

            // "Tan Wei Ming": the given name is every syllable after the family name.
            if ($i === 0) {
                return new ParsedName(implode(' ', $rest), family: $tokens[0], order: NameOrder::FamilyFirst);
            }

            // "Jason Tan Wei Ming": English given name, family name, Chinese given name as a middle name.
            return new ParsedName(
                $tokens[0],
                [...array_slice($tokens, 1, $i - 1), implode(' ', $rest)],
                $tokens[$i],
            );
        }

        return null;
    }

    /**
     * Whether every word is a single Chinese, Korean or Vietnamese syllable in Latin letters
     * (wei, ming, kuan, yew, hock, min-jun, nguyen). English names like Smith or Jason are not.
     *
     * @param list<string> $tokens
     */
    private function allSyllables(array $tokens): bool
    {
        $syllable = '/^(?:(?:ch|sh|zh|tsz|ts|sz|ng|hs|kh|th|ph|tr|gw|kw|[bcdfghjklmnpqrstvwxyz])[wy]?)?'
            .'[aeiouy][aeiouyw]{0,3}(?:ng|nh|ch|ck|n|m|p|t|k|c|h|r)?$|^(?:ng|m|tsz|sze)$/';

        foreach ($tokens as $token) {
            foreach (preg_split('/[\-\'’]/u', $token, flags: PREG_SPLIT_NO_EMPTY) ?: [] as $part) {
                if (preg_match($syllable, $this->fold($part)) !== 1) {
                    return false;
                }
            }
        }

        return $tokens !== [];
    }

    /**
     * @param list<string> $tokens
     */
    private function hasVietnameseLetters(array $tokens): bool
    {
        return preg_match('/[ơưƠƯ\x{1EA0}-\x{1EB7}\x{1EBA}-\x{1ECB}\x{1ECE}-\x{1EF9}]/u', implode(' ', $tokens)) === 1;
    }

    /**
     * Family Middle Given: "Nguyễn Văn An", "山田 太郎", "王小明", "김민준".
     *
     * @param list<string> $tokens
     */
    private function parseFamilyFirst(array $tokens): ParsedName
    {
        if (count($tokens) === 1) {
            return $this->splitUnspacedCjk($tokens[0]);
        }

        $family = array_shift($tokens);

        // "王 小 明", "김 민 준": a given name written one character at a time.
        $singleCharacters = array_filter($tokens, fn (string $t): bool => preg_match('/^[\p{Han}\p{Hangul}]$/u', $t) !== 1) === [];
        if (count($tokens) > 1 && $singleCharacters) {
            return new ParsedName(implode('', $tokens), family: $family, order: NameOrder::FamilyFirst);
        }

        $given = array_pop($tokens);

        return new ParsedName($given, $tokens, $family, order: NameOrder::FamilyFirst);
    }

    /**
     * "王小明" → 王 + 小明, "欧阳娜娜" → 欧阳 + 娜娜. Only Chinese characters and Hangul are split:
     * Japanese surnames vary in length, so Japanese names need a space between the parts.
     */
    private function splitUnspacedCjk(string $token): ParsedName
    {
        $length = mb_strlen($token);

        // "山田太郎", "佐藤健": a known Japanese surname, followed by a known given name or at least two characters.
        foreach ([3, 2] as $surnameLength) {
            $surname = mb_substr($token, 0, $surnameLength);
            $given = mb_substr($token, $surnameLength);
            if ($given !== '' && isset(Japanese::SURNAMES[$surname]) && (isset(Japanese::GIVEN[$given]) || mb_strlen($given) >= 2)) {
                return new ParsedName($given, family: $surname, order: NameOrder::FamilyFirst);
            }
        }

        if ($length < 2 || $length > 4 || preg_match('/^(\p{Han}+|\p{Hangul}+)$/u', $token) !== 1) {
            return new ParsedName($token, order: NameOrder::FamilyFirst);
        }

        $surnameLength = $length > 2 && in_array(mb_substr($token, 0, 2), self::COMPOUND_SURNAMES, true) ? 2 : 1;

        return new ParsedName(
            mb_substr($token, $surnameLength),
            family: mb_substr($token, 0, $surnameLength),
            order: NameOrder::FamilyFirst,
        );
    }

    /**
     * Given Middle Family: "José María García", "Ludwig van Beethoven", "Ahmad bin Abdullah".
     *
     * @param list<string> $tokens
     */
    private function parseGivenFirst(array $tokens): ParsedName
    {
        foreach ($tokens as $i => $token) {
            if ($i > 0 && $i < count($tokens) - 1 && $this->isConnector($token)) {
                $given = $this->takeGiven(array_slice($tokens, 0, $i));

                return new ParsedName(
                    $given[0],
                    $given[1],
                    implode(' ', $this->fatherName(array_slice($tokens, $i + 1))),
                    patronymic: true,
                );
            }
        }

        if (count($tokens) === 1) {
            return new ParsedName($tokens[0]);
        }

        // The family name is the last word plus any particles before it, leaving at least one given name.
        $start = count($tokens) - 1;
        while ($start > 1 && in_array($this->key($tokens[$start - 1]), self::PARTICLES, true)) {
            $start--;
        }

        $family = implode(' ', array_slice($tokens, $start));
        [$given, $middle] = $this->takeGiven(array_slice($tokens, 0, $start));

        return new ParsedName($given, $this->withoutTurkicPatronymic($middle), $family);
    }

    /**
     * The father's name after "bin", "binti", "a/l"…, without titles, and without the
     * grandfather's or tribe name that may follow: "bin Ali bin Abu Bakar" is Ali,
     * "bin Salman Al Saud" is Salman.
     *
     * @param list<string> $tokens
     * @return list<string>
     */
    private function fatherName(array $tokens): array
    {
        $tokens = $this->stripTitles($tokens);

        foreach ($tokens as $i => $token) {
            if ($i > 0 && ($this->isConnector($token) || in_array($this->key($token), self::TRIBE_PARTICLES, true))) {
                return array_slice($tokens, 0, $i);
            }
        }

        return $tokens;
    }

    /**
     * @param list<string> $middle
     * @return list<string>
     */
    private function withoutTurkicPatronymic(array $middle): array
    {
        foreach ($middle as $i => $word) {
            if ($i > 0 && in_array($this->key($word), self::TURKIC_PATRONYMICS, true)) {
                array_splice($middle, $i - 1, 2);

                return $middle;
            }
        }

        return $middle;
    }

    /**
     * @param list<string> $tokens
     * @return array{string, list<string>} the given name and the middle names
     */
    private function takeGiven(array $tokens): array
    {
        $given = array_shift($tokens);

        // "Abdul Rahman Yaacob": "Abdul Rahman" is one given name.
        if ($tokens !== [] && in_array($this->key($given), self::GIVEN_NAME_PREFIXES, true)) {
            $given .= ' '.array_shift($tokens);
        }

        return [$given, $tokens];
    }

    /** Lowercase ASCII letters only: "Lê" → "le", "Văn" → "van". */
    private function fold(string $word): string
    {
        static $transliterator = null;
        $transliterator ??= \Transliterator::create('Latin-ASCII; Lower()');

        return (string) preg_replace('/[^a-z]+/', '', (string) $transliterator->transliterate($word));
    }

    private function key(string $word, bool $keepSlash = false): string
    {
        $pattern = $keepSlash ? '/[^\p{L}\p{N}\/]+/u' : '/[^\p{L}\p{N}]+/u';

        return mb_strtolower((string) preg_replace($pattern, '', $word));
    }
}
