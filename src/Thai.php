<?php

declare(strict_types=1);

namespace Afiqiqmal\UsernameGenerator;

/**
 * Thai in the Royal Thai General System (RTGS), the spelling on Thai road signs: สมชาย is
 * "somchai", ประเสริฐ "prasoet". Thai script does not write every vowel, so the
 * vowels between consonants are inferred from the usual syllable shapes; a few rare spellings
 * come out differently from a dictionary.
 *
 * @internal
 */
final class Thai
{
    private const INITIAL = [
        'ก' => 'k', 'ข' => 'kh', 'ฃ' => 'kh', 'ค' => 'kh', 'ฅ' => 'kh', 'ฆ' => 'kh', 'ง' => 'ng', 'จ' => 'ch',
        'ฉ' => 'ch', 'ช' => 'ch', 'ซ' => 's', 'ฌ' => 'ch', 'ญ' => 'y', 'ฎ' => 'd', 'ฏ' => 't', 'ฐ' => 'th',
        'ฑ' => 'th', 'ฒ' => 'th', 'ณ' => 'n', 'ด' => 'd', 'ต' => 't', 'ถ' => 'th', 'ท' => 'th', 'ธ' => 'th',
        'น' => 'n', 'บ' => 'b', 'ป' => 'p', 'ผ' => 'ph', 'ฝ' => 'f', 'พ' => 'ph', 'ฟ' => 'f', 'ภ' => 'ph',
        'ม' => 'm', 'ย' => 'y', 'ร' => 'r', 'ล' => 'l', 'ว' => 'w', 'ศ' => 's', 'ษ' => 's', 'ส' => 's',
        'ห' => 'h', 'ฬ' => 'l', 'อ' => '', 'ฮ' => 'h',
    ];

    private const FINAL = [
        'ก' => 'k', 'ข' => 'k', 'ฃ' => 'k', 'ค' => 'k', 'ฅ' => 'k', 'ฆ' => 'k', 'ง' => 'ng', 'จ' => 't',
        'ฉ' => 't', 'ช' => 't', 'ซ' => 't', 'ฌ' => 't', 'ญ' => 'n', 'ฎ' => 't', 'ฏ' => 't', 'ฐ' => 't',
        'ฑ' => 't', 'ฒ' => 't', 'ณ' => 'n', 'ด' => 't', 'ต' => 't', 'ถ' => 't', 'ท' => 't', 'ธ' => 't',
        'น' => 'n', 'บ' => 'p', 'ป' => 'p', 'ผ' => 'p', 'ฝ' => 'p', 'พ' => 'p', 'ฟ' => 'p', 'ภ' => 'p',
        'ม' => 'm', 'ย' => 'i', 'ร' => 'n', 'ล' => 'n', 'ว' => 'o', 'ศ' => 't', 'ษ' => 't', 'ส' => 't',
        'ห' => '', 'ฬ' => 'n', 'อ' => '', 'ฮ' => '',
    ];

    /** Vowel signs written after the consonant they follow in speech. */
    private const FOLLOWING = ['ะ', 'ั', 'า', 'ำ', 'ิ', 'ี', 'ึ', 'ื', 'ุ', 'ู', '็', 'ๅ'];

    /** Vowel signs written before the consonant they follow in speech. */
    private const LEADING = ['เ', 'แ', 'โ', 'ใ', 'ไ'];

    /** Consonant pairs pronounced together: กร "kr", ปล "pl", ขว "khw". */
    private const CLUSTERS = [
        'กร', 'กล', 'กว', 'ขร', 'ขล', 'ขว', 'คร', 'คล', 'คว', 'ตร', 'ปร', 'ปล', 'พร', 'พล', 'ผล', 'บร', 'บล',
        'ฟร', 'ฟล', 'ดร',
    ];

    /** Pairs with one silent or changed letter: หม "m", ศร "s", ทร "s", จร "ch". */
    private const SPECIAL_CLUSTERS = [
        'หง' => 'ng', 'หญ' => 'y', 'หน' => 'n', 'หม' => 'm', 'หย' => 'y', 'หร' => 'r', 'หล' => 'l', 'หว' => 'w',
        'อย' => 'y', 'ศร' => 's', 'สร' => 's', 'ซร' => 's', 'ทร' => 's', 'จร' => 'ch',
    ];

    public static function romanize(string $word): string
    {
        $chars = mb_str_split(self::prepare($word));
        $tokens = self::tokenize($chars);

        return self::resolve($tokens);
    }

    /** Tone marks and repetition signs dropped, silent letters (marked ์) removed. */
    private static function prepare(string $word): string
    {
        $word = (string) preg_replace('/[\x{0E48}-\x{0E4B}\x{0E4D}\x{0E4E}ๆฯ]/u', '', $word);

        // จันทร์ is "chan", ศาสตร์ "sat", ลักษณ์ "lak": both letters before ์ are silent.
        $word = (string) preg_replace('/(?<=[ก-ฮ])([ก-ฮ]ร|[ษสศ]ณ)์/u', '', $word);

        // ศักดิ์ is "sak", วงศ์ "wong".
        $word = (string) preg_replace('/[ก-ฮ][ิุ]?์/u', '', $word);

        // วัตร is "wat", สมุทร "samut", มิตร "mit", เพชร "phet": a final ร after a closing consonant is silent.
        $word = (string) preg_replace('/(?<=[ัุ][ก-ฮ]|ิต|เพช)ร$/u', '', $word);

        // สมบัติ is "sombat", วุฒิ "wut": a final short i or u after a closed syllable is silent.
        $word = (string) preg_replace('/(?<=[ัาุ])([ตธฒ])[ิุ]$/u', '$1', $word);

        return strtr($word, ['๐' => '0', '๑' => '1', '๒' => '2', '๓' => '3', '๔' => '4', '๕' => '5', '๖' => '6', '๗' => '7', '๘' => '8', '๙' => '9']);
    }

    /**
     * Syllables that have a written vowel, and the consonants between them that don't.
     *
     * @param list<string> $chars
     * @return list<array{onset?: string, vowel?: string, final?: string, canFinal?: bool, needsFinal?: bool, consonant?: string, text?: string}>
     */
    private static function tokenize(array $chars): array
    {
        $tokens = [];
        $n = count($chars);
        $i = 0;

        while ($i < $n) {
            $c = $chars[$i];

            if ($c === 'ฤ' || $c === 'ฦ') {
                $tokens[] = ['onset' => $c === 'ฤ' ? 'r' : 'l', 'vowel' => $c === 'ฤ' ? 'i' : 'ue', 'canFinal' => true];
                $i++;
            } elseif (in_array($c, self::LEADING, true) && self::isConsonant($chars[$i + 1] ?? '')) {
                [$onset, $i] = self::onset($chars, $i + 1, true);
                [$vowel, $canFinal, $i] = self::leadingVowel($c, $chars, $i);
                $tokens[] = ['onset' => $onset, 'vowel' => $vowel, 'canFinal' => $canFinal];
            } elseif (self::isConsonant($c)) {
                [$onset, $j] = self::onset($chars, $i, false);
                $vowel = self::followingVowel($chars, $j);

                if ($vowel !== null) {
                    [$text, $canFinal, $needsFinal, $i] = $vowel;
                    $tokens[] = ['onset' => $onset, 'vowel' => $text, 'canFinal' => $canFinal, 'needsFinal' => $needsFinal];
                } elseif (($chars[$i + 1] ?? '') === 'ร' && ($chars[$i + 2] ?? '') === 'ร' && !self::bearsVowel($chars, $i + 3)) {
                    // กรรม "kam", วรรณ "wan": รร is the vowel a, and n when nothing follows.
                    $tokens[] = ['onset' => self::INITIAL[$c], 'vowel' => 'a', 'canFinal' => true, 'needsFinal' => true, 'final' => 'n'];
                    $i += 3;
                } elseif (($chars[$i + 1] ?? '') === 'ว' && self::isConsonant($chars[$i + 2] ?? '') && !self::bearsVowel($chars, $i + 3)) {
                    // สวน "suan", ควร "khuan": ว between consonants is the vowel ua.
                    $tokens[] = ['onset' => self::INITIAL[$c], 'vowel' => 'ua', 'canFinal' => true, 'needsFinal' => true];
                    $i += 2;
                } else {
                    $tokens[] = ['consonant' => $c];
                    $i++;
                }
            } else {
                $tokens[] = ['text' => in_array($c, self::FOLLOWING, true) ? '' : $c];
                $i++;
            }
        }

        return $tokens;
    }

    /**
     * Spells the syllables, and gives the consonants without a written vowel their vowel: the
     * first one closes the syllable before it, the others pair up as "o" syllables (สมพร "somphon")
     * with "a" for one left over (สมร "samon", กาญจนา "kanchana").
     *
     * @param list<array<string, mixed>> $tokens
     */
    private static function resolve(array $tokens): string
    {
        $out = '';
        $count = count($tokens);
        $i = 0;

        while ($i < $count) {
            $token = $tokens[$i];

            if (isset($token['text'])) {
                $out .= $token['text'];
                $i++;
                continue;
            }

            $syllable = null;
            if (isset($token['onset'])) {
                $syllable = $token;
                $i++;
            }

            $run = [];
            while ($i < $count && isset($tokens[$i]['consonant'])) {
                $run[] = $tokens[$i]['consonant'];
                $i++;
            }
            $atEnd = $i >= $count || isset($tokens[$i]['text']);

            if ($syllable !== null) {
                $takesFinal = $run !== [] && ($syllable['canFinal'] ?? false)
                    && (!$atEnd || count($run) % 2 === 1 || count($run) >= 4 || ($syllable['needsFinal'] ?? false));
                $final = $takesFinal ? self::FINAL[array_shift($run)] : ($syllable['final'] ?? '');
                $out .= $syllable['onset'].$syllable['vowel'].$final;
            }

            $out .= self::bareConsonants($run, $atEnd);
        }

        return $out;
    }

    /**
     * @param list<string> $run
     */
    private static function bareConsonants(array $run, bool $atEnd): string
    {
        $out = '';

        // At the end of a word an odd one out comes first (สมร "samon"); before a vowel, last (วงศ์สวัสดิ์ "wongsawat").
        if ($atEnd && count($run) % 2 === 1) {
            $out .= self::INITIAL[array_shift($run)].'a';
        }

        while (count($run) >= 2) {
            $out .= self::INITIAL[array_shift($run)].'o'.self::FINAL[array_shift($run)];
        }

        if ($run !== []) {
            $out .= self::INITIAL[$run[0]].'a';
        }

        return $out;
    }

    /**
     * The first consonant or consonant pair of a syllable.
     *
     * @param list<string> $chars
     * @return array{string, int}
     */
    private static function onset(array $chars, int $i, bool $leading): array
    {
        $pair = $chars[$i].($chars[$i + 1] ?? '');

        if ($leading || self::bearsVowel($chars, $i + 2)) {
            if (isset(self::SPECIAL_CLUSTERS[$pair])) {
                return [self::SPECIAL_CLUSTERS[$pair], $i + 2];
            }
            if (in_array($pair, self::CLUSTERS, true)) {
                return [self::INITIAL[$chars[$i]].self::INITIAL[$chars[$i + 1]], $i + 2];
            }
        }

        return [self::INITIAL[$chars[$i]], $i + 1];
    }

    /**
     * @param list<string> $chars
     * @return array{string, bool, bool, int}|null the vowel, whether a final consonant may follow, whether one must, the next position
     */
    private static function followingVowel(array $chars, int $i): ?array
    {
        $next = $chars[$i + 1] ?? '';

        return match ($chars[$i] ?? '') {
            'ั' => $next === 'ว' ? ['ua', true, false, $i + 2] : ['a', true, true, $i + 1],
            'ะ' => ['a', false, false, $i + 1],
            'า', 'ๅ' => ['a', true, false, $i + 1],
            'ำ' => ['am', false, false, $i + 1],
            'ิ', 'ี' => ['i', true, false, $i + 1],
            'ึ' => ['ue', true, false, $i + 1],
            'ื' => ['ue', true, false, $next === 'อ' ? $i + 2 : $i + 1],
            'ุ', 'ู' => ['u', true, false, $i + 1],
            '็' => ['o', true, false, $i + 1],
            'อ' => in_array($next, self::FOLLOWING, true) ? null : ['o', true, false, $i + 1],
            default => null,
        };
    }

    /**
     * @param list<string> $chars
     * @return array{string, bool, int} the vowel, whether a final consonant may follow, the next position
     */
    private static function leadingVowel(string $lead, array $chars, int $i): array
    {
        $a = $chars[$i] ?? '';
        $b = $chars[$i + 1] ?? '';

        return match ($lead) {
            'เ' => match (true) {
                $a === 'า' && $b === 'ะ' => ['o', false, $i + 2],
                $a === 'า' => ['ao', false, $i + 1],
                $a === 'ี' && $b === 'ย' => ['ia', true, $i + 2],
                $a === 'ื' && $b === 'อ' => ['uea', true, $i + 2],
                $a === 'ิ' => ['oe', true, $i + 1],
                $a === 'อ' => ['oe', false, $i + 1],
                $a === 'ย' && !self::bearsVowel($chars, $i + 1) => ['oei', false, $i + 1],
                $a === 'ะ' => ['e', false, $i + 1],
                $a === '็' => ['e', true, $i + 1],
                default => ['e', true, $i],
            },
            'แ' => match ($a) {
                'ะ' => ['ae', false, $i + 1],
                '็' => ['ae', true, $i + 1],
                default => ['ae', true, $i],
            },
            'โ' => $a === 'ะ' ? ['o', false, $i + 1] : ['o', true, $i],
            // ไทย is "thai": a ย after ไ is silent.
            default => ['ai', false, $a === 'ย' && !self::bearsVowel($chars, $i + 1) ? $i + 1 : $i],
        };
    }

    /**
     * Whether the consonant at $i has a vowel sign after it.
     *
     * @param list<string> $chars
     */
    private static function bearsVowel(array $chars, int $i): bool
    {
        $c = $chars[$i] ?? '';

        return in_array($c, self::FOLLOWING, true)
            || ($c === 'อ' && !in_array($chars[$i + 1] ?? '', self::FOLLOWING, true));
    }

    private static function isConsonant(string $c): bool
    {
        return isset(self::INITIAL[$c]);
    }
}
