<?php

declare(strict_types=1);

namespace Afiqiqmal\UsernameGenerator;

use Closure;
use Generator;
use InvalidArgumentException;
use Afiqiqmal\UsernameGenerator\Exceptions\UsernameUnavailableException;
use Random\Randomizer;

/**
 * Generates usernames from a person's real name.
 *
 * Configuration methods return a new instance; the original is never changed.
 */
final class UsernameGenerator
{
    public const DEFAULT_PATTERNS = [
        '{first}{sep}{last}',
        '{f}{sep}{last}',
        '{first}{sep}{l}',
        '{first}{sep}{m}{sep}{last}',
        '{last}{sep}{first}',
        '{first}{sep}{middle}',
        '{first}',
        '{last}{sep}{f}',
        '{initials}',
    ];

    /**
     * For names with "bin", "binti", "a/l", "s/o"…: what follows is the father's name, so the
     * person's own given names come first ("Ahmad Hakim bin Ismail" → ahmad.hakim).
     */
    public const DEFAULT_PATRONYMIC_PATTERNS = [
        '{first}{sep}{middle}',
        '{first}{sep}{last}',
        '{f}{sep}{middle}',
        '{middle}{sep}{first}',
        '{first}{sep}{m}',
        '{middle}',
        '{first}',
        '{first}{sep}{l}',
        '{initials}',
    ];

    public const DEFAULT_RESERVED = [
        'admin', 'administrator', 'root', 'system', 'sysadmin', 'superuser', 'support', 'help', 'info', 'contact',
        'api', 'www', 'mail', 'email', 'webmaster', 'postmaster', 'hostmaster', 'moderator', 'mod', 'staff',
        'official', 'security', 'billing', 'owner', 'me', 'self', 'user', 'users', 'guest', 'anonymous',
        'null', 'undefined', 'none', 'test', 'login', 'logout', 'register', 'signup', 'settings', 'account',
    ];

    /**
     * Words a username must not start or end with, in English, Malay, Indonesian, Hokkien,
     * Cantonese and Tamil. Each part between separators and digits is checked ("fuckyou",
     * "john.dick", "a.nal" are caught; "susan.allen" and "katarzyna.zielinski" are not), except
     * words that are in the person's own name: Dick Smith and Hancock keep their names.
     */
    public const DEFAULT_BLOCKED_WORDS = [
        'fuck', 'shit', 'cunt', 'bitch', 'whore', 'slut', 'cock', 'dick', 'pussy', 'penis', 'vagina', 'anal',
        'anus', 'asshole', 'rape', 'rapist', 'nazi', 'hitler', 'nigger', 'nigga', 'faggot', 'retard', 'porn',
        'sexy', 'tits', 'boobs', 'wank', 'bastard', 'dildo', 'horny', 'orgasm', 'jizz', 'milf', 'kkk',
        'pukimak', 'puki', 'kimak', 'lancau', 'butoh', 'pantat', 'pundek', 'babi', 'bangsat', 'bodoh', 'celaka',
        'kontol', 'memek', 'ngentot', 'jembut', 'pelacur', 'sundal', 'haramjadah', 'keparat',
        'chibai', 'kanina', 'lanjiao', 'diulei', 'punda', 'thevidiya',
    ];

    /**
     * Malay and Muslim name prefixes and hereditary titles that people usually leave out of
     * usernames: "Mohd Faizal" goes by Faizal, "Wan Nur Aina" by Nur Aina.
     */
    public const NAME_PREFIXES = [
        'muhammad', 'muhamad', 'muhammed', 'mohammad', 'mohamad', 'mohammed', 'mohamed', 'mohd', 'muhd', 'md', 'mhd',
        'wan', 'nik', 'syed', 'sayed', 'sharifah', 'syarifah', 'tengku', 'tunku', 'engku', 'ku', 'raja', 'megat',
        'puteri', 'putri', 'che', 'abang', 'awang', 'dayang', 'awangku', 'dayangku', 'pengiran', 'tuan',
    ];

    private const SEPARATORS = ['', '.', '_', '-'];

    /** Particles written in lowercase inside a name: "Ludwig van Beethoven", "Maria da Silva". */
    private const LOWERCASE_PARTICLES = [
        'van', 'von', 'der', 'den', 'de', 'del', 'della', 'delle', 'dello', 'degli', 'dei', 'di', 'da', 'das', 'do',
        'dos', 'du', 'des', 'la', 'le', 'lo', 'las', 'los', 'ter', 'ten', 'te', 'zu', 'zum', 'zur', 'und', 'y', 'e', "'t", '’t',
    ];

    /** How many candidates one batch availability check receives. */
    private const BATCH_SIZE = 10;

    /** @var list<string> */
    private array $patterns = self::DEFAULT_PATTERNS;

    /** @var list<string> */
    private array $patronymicPatterns = self::DEFAULT_PATRONYMIC_PATTERNS;

    /** @var list<string> */
    private array $reserved = self::DEFAULT_RESERVED;

    private string $separator = '';

    private int $minLength = 3;

    private int $maxLength = 20;

    private int $maxAttempts = 100;

    private string $fallback = 'user';

    private bool $skipNamePrefixes = false;

    private NameOrder $order = NameOrder::Auto;

    private ChineseDialect $chineseDialect = ChineseDialect::Mandarin;

    /** @var list<string> */
    private array $blockedWords = self::DEFAULT_BLOCKED_WORDS;

    /** @var (Closure(string): bool)|null */
    private ?Closure $taken = null;

    /** @var (Closure(list<string>): iterable<string>)|null */
    private ?Closure $takenIn = null;

    public function __construct(
        private readonly NameParser $parser = new NameParser(),
        private readonly Romanizer $romanizer = new Romanizer(),
        private readonly Randomizer $randomizer = new Randomizer(),
    ) {
    }

    public static function make(): self
    {
        return new self();
    }

    /**
     * Turns the part of an email address before the @ into a name: "john.smith+news@x.com" → "John Smith".
     */
    public static function nameFromEmail(string $email): string
    {
        $local = explode('+', explode('@', trim($email), 2)[0], 2)[0];
        $words = preg_split('/[._\-\d]+/', $local, flags: PREG_SPLIT_NO_EMPTY) ?: [];

        return implode(' ', array_map(static fn (string $w): string => ucfirst(strtolower($w)), $words));
    }

    /**
     * Placeholders: {first} {last} {middle} (all middle names, joined by the separator) {f} {l} {m} {initials} {sep}.
     * A pattern is skipped when a placeholder it uses is empty for the name.
     * Also used for patronymic names, unless patronymicPatterns() is called afterwards.
     *
     * @param list<string> $patterns
     */
    public function patterns(array $patterns): self
    {
        $this->assertPatterns($patterns);

        return $this->with('patterns', array_values($patterns))->with('patronymicPatterns', array_values($patterns));
    }

    /**
     * Patterns for names with "bin", "binti", "a/l", "s/o"…, where {last} is the father's name.
     *
     * @param list<string> $patterns
     */
    public function patronymicPatterns(array $patterns): self
    {
        $this->assertPatterns($patterns);

        return $this->with('patronymicPatterns', array_values($patterns));
    }

    /** The separator put where a pattern has {sep}: "", ".", "_" or "-". */
    public function separator(string $separator): self
    {
        if (!in_array($separator, self::SEPARATORS, true)) {
            throw new InvalidArgumentException(sprintf('Separator must be one of "", ".", "_", "-"; got "%s".', $separator));
        }

        return $this->with('separator', $separator);
    }

    /** The shortest and longest usernames to generate. */
    public function length(int $min, int $max): self
    {
        if ($min < 1) {
            throw new InvalidArgumentException(sprintf('Minimum length must be at least 1; got %d.', $min));
        }

        if ($max < $min) {
            throw new InvalidArgumentException(sprintf('Maximum length (%d) must not be less than minimum length (%d).', $max, $min));
        }

        return $this->with('minLength', $min)->with('maxLength', $max);
    }

    public function minLength(int $length): self
    {
        return $this->length($length, $this->maxLength);
    }

    public function maxLength(int $length): self
    {
        return $this->length($this->minLength, $length);
    }

    /** How many candidates to check before giving up with an exception. */
    public function maxAttempts(int $attempts): self
    {
        if ($attempts < 1) {
            throw new InvalidArgumentException(sprintf('Maximum attempts must be at least 1; got %d.', $attempts));
        }

        return $this->with('maxAttempts', $attempts);
    }

    /**
     * Usernames that are never generated. Replaces the default list.
     *
     * @param list<string> $words
     */
    public function reserved(array $words): self
    {
        return $this->with('reserved', array_values(array_map('strtolower', $words)));
    }

    /** The base used when nothing usable is left of the name (emoji, symbols only). */
    public function fallback(string $base): self
    {
        $base = $this->romanizer->romanize($base);
        if ($base === '') {
            throw new InvalidArgumentException('Fallback must contain at least one letter or digit.');
        }

        return $this->with('fallback', $base);
    }

    /** Leave out prefixes such as Mohd, Muhammad, Wan, Nik, Syed and Tengku (see NAME_PREFIXES). */
    public function skipNamePrefixes(bool $skip = true): self
    {
        return $this->with('skipNamePrefixes', $skip);
    }

    public function order(NameOrder $order): self
    {
        return $this->with('order', $order);
    }

    /**
     * How Chinese surnames in Chinese characters are spelled: 陈 is "chen" in Mandarin (the
     * default), "tan" in Hokkien and "chan" in Cantonese. Given names stay in pinyin.
     */
    public function chineseDialect(ChineseDialect $dialect): self
    {
        return $this->with('chineseDialect', $dialect);
    }

    /**
     * Words usernames must not contain. Replaces DEFAULT_BLOCKED_WORDS; an empty list turns the
     * check off. Only letters a-z count.
     *
     * @param list<string> $words
     */
    public function blockedWords(array $words): self
    {
        $words = array_map(static fn (string $w): string => (string) preg_replace('/[^a-z]/', '', strtolower($w)), $words);

        return $this->with('blockedWords', array_values(array_unique(array_filter($words, static fn (string $w): bool => $w !== ''))));
    }

    /**
     * Tell the generator which usernames already exist, one at a time.
     *
     * @param callable(string): bool $taken returns true when the username is already used
     */
    public function taken(callable $taken): self
    {
        return $this->with('taken', $taken(...));
    }

    /**
     * Tell the generator which usernames already exist, several at a time (one database query
     * for up to ten candidates).
     *
     * @param callable(list<string>): iterable<string> $takenIn returns the given usernames that are already used
     */
    public function takenIn(callable $takenIn): self
    {
        return $this->with('takenIn', $takenIn(...));
    }

    /**
     * The name a person goes by, for a profile or a greeting, in its own script: titles, middle
     * names, the father's name and prefixes such as Muhammad are left out, and words written all
     * in capitals or all in lowercase are capitalized.
     *
     * "Muhammad Amirul Hakim bin Zulkifli" is "Amirul Hakim", "DR. JOHN QUINCY SMITH" "John Smith",
     * "Tan Wei Ming" stays "Tan Wei Ming" and "王小明" "王小明".
     *
     * @param string|array{given?: ?string, family?: ?string} $name
     */
    public function displayName(string|array $name): string
    {
        $parsed = $this->withoutPrefixes($this->parse($name));
        $parts = $this->displayParts($parsed);
        $compact = count($parts) === 2 && preg_match('/^[\p{Han}\p{Hangul}]+$/u', implode('', array_column($parts, 0))) === 1;

        $words = [];
        foreach ($parts as [$text]) {
            foreach (explode(' ', $text) as $word) {
                $words[] = $this->capitalize($word, $words === []);
            }
        }

        return implode($compact ? '' : ' ', $words);
    }

    /**
     * Initials in Latin capitals, for an avatar: "Amirul Hakim bin Zulkifli" is "AH", "John Quincy
     * Smith" "JS" ("JQS" with a length of 3), "Tan Wei Ming" "TW", "김민준" "KM".
     *
     * @param string|array{given?: ?string, family?: ?string} $name
     */
    public function initials(string|array $name, int $length = 2): string
    {
        if ($length < 1) {
            throw new InvalidArgumentException(sprintf('Initials length must be at least 1; got %d.', $length));
        }

        $parsed = $this->withoutPrefixes($this->parse($name));
        $parts = match (true) {
            $parsed->given === '' => [],
            $parsed->patronymic || $parsed->family === null => [[$parsed->given, 'given'], ...array_map(fn (string $m): array => [$m, 'middle'], $parsed->middle)],
            default => $this->displayParts($parsed, withMiddle: true),
        };

        $letters = [];
        foreach ($parts as [$text, $role]) {
            $latin = match ($role) {
                'family' => $this->romanizer->romanizeFamily($text, $this->chineseDialect),
                'given' => $this->romanizer->romanizeGiven($text, $parsed->family),
                default => $this->romanizer->romanize($text),
            };
            if ($latin !== '') {
                $letters[] = strtoupper($latin[0]);
            }
        }

        if (count($letters) > $length) {
            // Own given names in order; otherwise the first and the last part, as in "JS".
            $letters = $parsed->patronymic || $parsed->family === null || $length === 1
                ? array_slice($letters, 0, $length)
                : [...array_slice($letters, 0, $length - 1), end($letters)];
        }

        return implode('', $letters);
    }

    /**
     * An available email address for the name at the domain, such as "ahmad.hakim@example.com".
     * The taken and takenIn callbacks are given whole addresses.
     *
     * @param string|array{given?: ?string, family?: ?string} $name
     * @throws UsernameUnavailableException when every address within the attempt limit is taken
     */
    public function email(string|array $name, string $domain): string
    {
        $domain = self::emailDomain($domain);

        return $this->forEmail($domain)->generate($name).'@'.$domain;
    }

    /**
     * Up to $count available email addresses for the name at the domain, best first.
     *
     * @param string|array{given?: ?string, family?: ?string} $name
     * @return list<string>
     */
    public function suggestEmails(string|array $name, string $domain, int $count = 5): array
    {
        $domain = self::emailDomain($domain);

        return array_map(
            static fn (string $local): string => $local.'@'.$domain,
            $this->forEmail($domain)->suggest($name, $count),
        );
    }

    /**
     * Checks a username someone typed against the rules generated usernames follow: the length,
     * reserved words, letters a-z, digits and ".", "_", "-" (not at either end, not two together),
     * and the taken callbacks. When it can't be used, suggests available ones like it, then ones
     * from the name.
     *
     * @param string|array{given?: ?string, family?: ?string}|null $name
     */
    public function check(string $username, string|array|null $name = null, int $suggestions = 5): UsernameCheck
    {
        if ($suggestions < 0) {
            throw new InvalidArgumentException(sprintf('Suggestions must be 0 or more; got %d.', $suggestions));
        }

        $username = mb_strtolower(trim($username));
        $allowed = $name === null ? [] : $this->allowedWords($this->parse($name));
        $problems = $this->problems($username, $allowed);
        $available = $problems === [] && iterator_to_array($this->free([$username]), false) !== [];

        if ($problems === [] && !$available) {
            $problems[] = sprintf('"%s" is already taken.', $username);
        }

        $list = [];
        if (!$available && $suggestions > 0) {
            foreach ($this->available($this->similar($username, $name, $allowed)) as $candidate) {
                // A number that check() reads as a letter can spell a word: "naz1" is "nazi".
                if ($this->offensive($candidate, $allowed, typed: true) && !$this->offensive($candidate, $allowed)) {
                    continue;
                }
                $list[] = $candidate;
                if (count($list) === $suggestions) {
                    break;
                }
            }
        }

        return new UsernameCheck($username, $available, $problems, $list);
    }

    /**
     * @param string|array{given?: ?string, family?: ?string} $name a full name, or its parts from
     *     separate form fields: then which part is the family name is not guessed
     */
    public function parse(string|array $name): ParsedName
    {
        $parsed = is_array($name)
            ? $this->parser->parseParts(...self::parts($name))
            : $this->parser->parse($name, $this->order);

        return $this->skipNamePrefixes ? $this->withoutPrefixes($parsed) : $parsed;
    }

    /**
     * The first available username for the name.
     *
     * @param string|array{given?: ?string, family?: ?string} $name
     * @throws UsernameUnavailableException when every candidate within the attempt limit is taken
     */
    public function generate(string|array $name): string
    {
        foreach ($this->available($this->candidates($name)) as $username) {
            return $username;
        }

        throw UsernameUnavailableException::for(
            is_array($name) ? trim(implode(' ', self::parts($name))) : $name,
            $this->maxAttempts,
        );
    }

    /**
     * Up to $count available usernames for the name, best first.
     *
     * @param string|array{given?: ?string, family?: ?string} $name
     * @return list<string>
     */
    public function suggest(string|array $name, int $count = 5): array
    {
        if ($count < 1) {
            throw new InvalidArgumentException(sprintf('Count must be at least 1; got %d.', $count));
        }

        $suggestions = [];
        foreach ($this->available($this->candidates($name)) as $username) {
            $suggestions[] = $username;
            if (count($suggestions) === $count) {
                break;
            }
        }

        return $suggestions;
    }

    /**
     * Usernames for many names at once, such as the rows of an import, each different from the
     * others and from those taken. The keys are kept: pass rows keyed by ID to get usernames keyed
     * by ID.
     *
     * @template TKey of array-key
     * @param iterable<TKey, string|array{given?: ?string, family?: ?string}> $names
     * @return array<TKey, string>
     * @throws UsernameUnavailableException when every candidate for a name is taken
     */
    public function generateMany(iterable $names): array
    {
        $used = [];
        $generator = clone $this;

        if ($this->takenIn !== null) {
            $takenIn = $this->takenIn;
            $generator->takenIn = static function (array $candidates) use ($takenIn, &$used): array {
                $inBatch = array_values(array_filter($candidates, static fn (string $c): bool => isset($used[$c])));
                $rest = array_values(array_diff($candidates, $inBatch));

                return $rest === [] ? $inBatch : [...$inBatch, ...$takenIn($rest)];
            };
        } else {
            $taken = $this->taken;
            $generator->taken = static function (string $candidate) use ($taken, &$used): bool {
                return isset($used[$candidate]) || ($taken !== null && $taken($candidate));
            };
        }

        $usernames = [];
        foreach ($names as $key => $name) {
            $usernames[$key] = $username = $generator->generate($name);
            $used[$username] = true;
        }

        return $usernames;
    }

    /**
     * @param array<mixed> $name
     * @return array{string, string}
     */
    private static function parts(array $name): array
    {
        foreach ($name as $key => $value) {
            if ($key !== 'given' && $key !== 'family') {
                throw new InvalidArgumentException(sprintf('Unknown name part "%s"; the parts are "given" and "family".', $key));
            }
            if ($value !== null && !is_string($value)) {
                throw new InvalidArgumentException(sprintf('Name part "%s" must be a string or null; got %s.', $key, get_debug_type($value)));
            }
        }

        return [$name['given'] ?? '', $name['family'] ?? ''];
    }

    /**
     * @param iterable<string> $candidates
     * @return Generator<int, string>
     */
    private function available(iterable $candidates): Generator
    {
        $attempts = 0;
        $batch = [];
        $size = $this->takenIn === null ? 1 : self::BATCH_SIZE;

        foreach ($candidates as $candidate) {
            if (++$attempts > $this->maxAttempts) {
                break;
            }

            $batch[] = $candidate;
            if (count($batch) === $size) {
                yield from $this->free($batch);
                $batch = [];
            }
        }

        yield from $this->free($batch);
    }

    /**
     * @param list<string> $candidates
     * @return Generator<int, string>
     */
    private function free(array $candidates): Generator
    {
        if ($candidates === []) {
            return;
        }

        $used = [];
        if ($this->takenIn !== null) {
            foreach (($this->takenIn)($candidates) as $username) {
                $used[strtolower((string) $username)] = true;
            }
        }

        foreach ($candidates as $candidate) {
            if (!isset($used[$candidate]) && ($this->taken === null || !($this->taken)($candidate))) {
                yield $candidate;
            }
        }
    }

    /**
     * Every acceptable candidate once: the patterns first, then the best one with numbers added.
     *
     * @return Generator<int, string>
     */
    private function candidates(string|array $name): Generator
    {
        $parsed = $this->parse($name);
        $values = $this->values($parsed);
        $seen = [];
        $base = null;

        $allowed = $this->allowedWords($parsed);

        foreach ($parsed->patronymic ? $this->patronymicPatterns : $this->patterns as $pattern) {
            $candidate = $this->render($pattern, $values);
            if ($candidate === null || $this->offensive($candidate, $allowed)) {
                continue;
            }

            $base ??= $candidate;
            if ($this->acceptable($candidate) && !isset($seen[$candidate])) {
                $seen[$candidate] = true;
                yield $candidate;
            }
        }

        // A long name whose every pattern is too long: the best one, shortened.
        if ($base !== null && $seen === []) {
            $short = $this->inoffensiveCut($base, $this->maxLength, $allowed);
            if ($this->acceptable($short)) {
                $seen[$short] = true;
                yield $short;
            }
            $base = $this->cut($base, $this->maxLength);
        }

        yield from $this->numberedCandidates($base ?? $this->fallback, $seen, $allowed);
    }

    /**
     * The base with 1 to 9 added, then random numbers.
     *
     * @param array<string, true> $seen candidates already given, updated
     * @param list<string> $allowed blocked words in the person's own name
     * @return Generator<int, string>
     */
    private function numberedCandidates(string $base, array &$seen, array $allowed): Generator
    {
        yield from $this->sequentialCandidates($base, $seen, $allowed);
        yield from $this->randomCandidates($base, $seen, $allowed);
    }

    /**
     * @param array<string, true> $seen
     * @param list<string>|null $allowed null to number a typed username without the blocked-word check
     * @return Generator<int, string>
     */
    private function sequentialCandidates(string $base, array &$seen, ?array $allowed): Generator
    {
        for ($n = 1; $n <= 9; $n++) {
            $candidate = $this->numbered($base, (string) $n, $allowed);
            if ($this->acceptable($candidate) && !isset($seen[$candidate])) {
                $seen[$candidate] = true;
                yield $candidate;
            }
        }
    }

    /**
     * Random numbers, one digit longer every ten tries, and long enough to reach the minimum length.
     *
     * @param array<string, true> $seen
     * @param list<string> $allowed
     * @return Generator<int, string>
     */
    private function randomCandidates(string $base, array &$seen, array $allowed): Generator
    {
        $shortfall = $this->minLength - strlen($base);
        for ($try = 0; $try < $this->maxAttempts; $try++) {
            $digits = max(min(2 + intdiv($try, 10), 9), $shortfall);
            $head = min($digits, 9);
            $number = (string) $this->randomizer->getInt(10 ** ($head - 1), 10 ** $head - 1);
            // A minimum length more than 9 digits past the name.
            while (strlen($number) < $digits) {
                $number .= $this->randomizer->getInt(0, 9);
            }
            $candidate = $this->numbered($base, $number, $allowed);

            if ($this->acceptable($candidate) && !isset($seen[$candidate])) {
                $seen[$candidate] = true;
                yield $candidate;
            }
        }
    }

    /**
     * The parts of the name a person goes by, in the order they are written.
     *
     * @return list<array{string, string}> each part and its role: given, middle or family
     */
    private function displayParts(ParsedName $parsed, bool $withMiddle = false): array
    {
        if ($parsed->given === '') {
            return [];
        }

        $given = [$parsed->given, 'given'];
        $middle = array_map(static fn (string $m): array => [$m, 'middle'], $parsed->middle);

        if ($parsed->patronymic) {
            return [$given, ...$middle];
        }
        if ($parsed->family === null) {
            return [$given];
        }

        $family = [$parsed->family, 'family'];

        // Family name first, as in "Tan Wei Ming" and "Nguyễn Văn An"; Russian is shown given name first.
        if ($parsed->order === NameOrder::FamilyFirst && preg_match('/\p{Cyrillic}/u', $parsed->family) !== 1) {
            return [$family, ...$middle, $given];
        }

        return $withMiddle ? [$given, ...$middle, $family] : [$given, $family];
    }

    /** "AHMAD" and "ahmad" become "Ahmad", "o'brien" "O'Brien", "j.r." "J.R."; "van" stays lowercase after the first word. */
    private function capitalize(string $word, bool $first): string
    {
        if (preg_match('/\p{Lu}|\p{Ll}/u', $word) !== 1 || ($word !== mb_strtoupper($word) && $word !== mb_strtolower($word))) {
            return $word;
        }

        $lower = mb_strtolower($word);
        if (!$first && in_array($lower, self::LOWERCASE_PARTICLES, true)) {
            return $lower;
        }

        return (string) preg_replace_callback(
            "/(?:(?<=\\b[OoDd]['’])|(?<=\\.))\\p{Ll}/u",
            static fn (array $m): string => mb_strtoupper($m[0]),
            mb_convert_case($lower, MB_CASE_TITLE),
        );
    }

    /**
     * Usernames like the one typed: itself cleaned up, then with 1 to 9; then from the name;
     * then the typed one with random numbers when there is no name.
     *
     * @param string|array{given?: ?string, family?: ?string}|null $name
     * @param list<string> $allowed blocked words in the person's own name
     * @return Generator<int, string>
     */
    private function similar(string $username, string|array|null $name, array $allowed): Generator
    {
        $seen = [$username => true];
        $ascii = (string) preg_replace_callback('/[^\x00-\x7F]+/u', fn (array $m): string => $this->romanizer->romanize($m[0]), $username);
        $base = $this->cut($this->clean($ascii), $this->maxLength);
        if ($this->offensive($base, $allowed, typed: true)) {
            $base = '';
        }

        if ($base !== '') {
            if ($this->acceptable($base) && !isset($seen[$base])) {
                $seen[$base] = true;
                yield $base;
            }
            yield from $this->sequentialCandidates($base, $seen, null);
        }

        if ($name !== null) {
            foreach ($this->candidates($name) as $candidate) {
                if (!isset($seen[$candidate])) {
                    $seen[$candidate] = true;
                    yield $candidate;
                }
            }
        } elseif ($base !== '') {
            yield from $this->randomCandidates($base, $seen, $allowed);
        }
    }

    /**
     * @param list<string> $allowed blocked words in the person's own name
     * @return list<string>
     */
    private function problems(string $username, array $allowed): array
    {
        $problems = [];

        if (preg_match_all('/[^a-z0-9._-]/u', $username, $matches) > 0) {
            $characters = array_map(
                static fn (string $c): string => $c === ' ' ? 'spaces' : '"'.$c.'"',
                array_values(array_unique($matches[0])),
            );
            $problems[] = sprintf('Use only letters a-z, digits, ".", "_" and "-"; remove %s.', implode(', ', $characters));
        }

        $length = mb_strlen($username);
        if ($length < $this->minLength) {
            $problems[] = sprintf('Use at least %d characters; this has %d.', $this->minLength, $length);
        } elseif ($length > $this->maxLength) {
            $problems[] = sprintf('Use at most %d characters; this has %d.', $this->maxLength, $length);
        }

        if (preg_match('/^[._-]|[._-]$/', $username) === 1) {
            $problems[] = 'Start and end with a letter or digit.';
        }
        if (preg_match('/[._-]{2}/', $username) === 1) {
            $problems[] = 'Don\'t put ".", "_" or "-" next to each other.';
        }
        if (in_array($username, $this->reserved, true)) {
            $problems[] = sprintf('"%s" is reserved.', $username);
        }

        if ($this->offensive($username, $allowed, typed: true)) {
            $problems[] = 'Choose a username without offensive words.';
        }

        return $problems;
    }

    /**
     * The blocked words in the person's own name, which their usernames may contain.
     *
     * @return list<string>
     */
    private function allowedWords(ParsedName $parsed): array
    {
        $values = $this->values($parsed);
        $parts = array_map(
            static fn (string $part): string => (string) preg_replace('/[^a-z]/', '', $part),
            [$values['first'], $values['last'], ...array_map($this->romanizer->romanize(...), $parsed->middle)],
        );

        return array_values(array_filter(
            $this->blockedWords,
            static function (string $word) use ($parts): bool {
                foreach ($parts as $part) {
                    if (str_contains($part, $word)) {
                        return true;
                    }
                }

                return false;
            },
        ));
    }

    /**
     * Whether a part of the username between separators and digits starts or ends with a blocked
     * word, or its letters together are one ("a.nal"). A typed username is also read with digits
     * as letters ("sh1t").
     *
     * @param list<string> $allowed
     */
    private function offensive(string $username, array $allowed, bool $typed = false): bool
    {
        if ($typed) {
            $username = strtr($username, ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a', '$' => 's']);
        }
        $parts = preg_split('/[^a-z]+/', $username, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $letters = implode('', $parts);

        foreach ($this->blockedWords as $word) {
            if (in_array($word, $allowed, true)) {
                continue;
            }
            if ($letters === $word) {
                return true;
            }
            foreach ($parts as $part) {
                if (str_starts_with($part, $word) || str_ends_with($part, $word)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** The generator with the taken callbacks given whole addresses at the domain. */
    private function forEmail(string $domain): self
    {
        $clone = clone $this;
        $suffix = '@'.$domain;

        if ($this->taken !== null) {
            $taken = $this->taken;
            $clone->taken = static fn (string $local): bool => $taken($local.$suffix);
        }

        if ($this->takenIn !== null) {
            $takenIn = $this->takenIn;
            $clone->takenIn = static function (array $locals) use ($takenIn, $suffix): array {
                $used = [];
                foreach ($takenIn(array_map(static fn (string $local): string => $local.$suffix, $locals)) as $address) {
                    $address = strtolower((string) $address);
                    $used[] = str_ends_with($address, $suffix) ? substr($address, 0, -strlen($suffix)) : $address;
                }

                return $used;
            };
        }

        return $clone;
    }

    private static function emailDomain(string $domain): string
    {
        $clean = strtolower(ltrim(trim($domain), '@'));

        if (preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $clean) !== 1) {
            throw new InvalidArgumentException(sprintf('Email domain must look like "example.com"; got "%s".', $domain));
        }

        return $clean;
    }

    private function withoutPrefixes(ParsedName $parsed): ParsedName
    {
        $given = $parsed->given;
        $middle = $parsed->middle;

        while ($middle !== [] && $this->isNamePrefix($given)) {
            $given = array_shift($middle);
        }

        $family = $parsed->family;
        if ($parsed->patronymic && $family !== null) {
            $words = explode(' ', $family);
            while (count($words) > 1 && $this->isNamePrefix($words[0])) {
                array_shift($words);
            }
            $family = implode(' ', $words);
        }

        return new ParsedName($given, $middle, $family, $parsed->patronymic, $parsed->order);
    }

    private function isNamePrefix(string $word): bool
    {
        return in_array($this->romanizer->romanize($word), self::NAME_PREFIXES, true);
    }

    /**
     * @return array<string, string>
     */
    private function values(ParsedName $parsed): array
    {
        $first = $this->romanizer->romanizeGiven($parsed->given, $parsed->family);
        $last = $parsed->family === null ? '' : $this->romanizer->romanizeFamily($parsed->family, $this->chineseDialect);
        $middles = array_values(array_filter(array_map($this->romanizer->romanize(...), $parsed->middle)));

        return [
            'first' => $first,
            'last' => $last,
            'middle' => implode($this->separator, $middles),
            'f' => substr($first, 0, 1),
            'l' => substr($last, 0, 1),
            'm' => $middles === [] ? '' : $middles[0][0],
            'initials' => implode('', array_map(
                static fn (string $part): string => $part[0],
                array_filter([$first, ...$middles, $last]),
            )),
        ];
    }

    /**
     * The pattern filled in, or null when a placeholder it uses is empty for this name.
     *
     * @param array<string, string> $values
     */
    private function render(string $pattern, array $values): ?string
    {
        $missing = false;

        $rendered = preg_replace_callback('/\{(\w+)\}/', function (array $match) use ($values, &$missing): string {
            if ($match[1] === 'sep') {
                return $this->separator;
            }

            $value = $values[$match[1]];
            $missing = $missing || $value === '';

            return $value;
        }, $pattern);

        if ($missing || $rendered === null) {
            return null;
        }

        $candidate = $this->clean(strtolower($rendered));

        return $candidate === '' ? null : $candidate;
    }

    /** @param list<string>|null $allowed */
    private function numbered(string $base, string $number, ?array $allowed): string
    {
        $length = $this->maxLength - strlen($number);

        return ($allowed === null ? $this->cut($base, $length) : $this->inoffensiveCut($base, $length, $allowed)).$number;
    }

    /**
     * The value cut to the length, and further while cutting leaves a blocked word at an end.
     *
     * @param list<string> $allowed
     */
    private function inoffensiveCut(string $value, int $length, array $allowed): string
    {
        $cut = $this->cut($value, $length);
        while ($cut !== '' && $cut !== $value && $this->offensive($cut, $allowed)) {
            $cut = $this->cut($cut, strlen($cut) - 1);
        }

        return $cut;
    }

    /** Keeps only a-z, 0-9 and separators, never two separators in a row or one at either end. */
    private function clean(string $value): string
    {
        $value = (string) preg_replace('/[^a-z0-9._-]/', '', $value);
        $value = (string) preg_replace('/([._-])[._-]+/', '$1', $value);

        return trim($value, '._-');
    }

    private function cut(string $value, int $length): string
    {
        return trim(substr($value, 0, max(0, $length)), '._-');
    }

    private function acceptable(string $candidate): bool
    {
        return strlen($candidate) >= $this->minLength
            && strlen($candidate) <= $this->maxLength
            && !in_array($candidate, $this->reserved, true);
    }

    /**
     * @param list<string> $patterns
     */
    private function assertPatterns(array $patterns): void
    {
        if ($patterns === []) {
            throw new InvalidArgumentException('At least one pattern is required.');
        }

        $known = ['first', 'last', 'middle', 'f', 'l', 'm', 'initials', 'sep'];
        foreach ($patterns as $pattern) {
            preg_match_all('/\{(\w+)\}/', $pattern, $matches);
            foreach ($matches[1] as $placeholder) {
                if (!in_array($placeholder, $known, true)) {
                    throw new InvalidArgumentException(sprintf('Unknown placeholder "{%s}" in pattern "%s".', $placeholder, $pattern));
                }
            }
        }
    }

    private function with(string $property, mixed $value): self
    {
        $clone = clone $this;
        $clone->{$property} = $value;

        return $clone;
    }
}
