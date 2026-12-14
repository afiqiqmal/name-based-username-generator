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
     * Malay and Muslim name prefixes and hereditary titles that people usually leave out of
     * usernames: "Mohd Faizal" goes by Faizal, "Wan Nur Aina" by Nur Aina.
     */
    public const NAME_PREFIXES = [
        'muhammad', 'muhamad', 'muhammed', 'mohammad', 'mohamad', 'mohammed', 'mohamed', 'mohd', 'muhd', 'md', 'mhd',
        'wan', 'nik', 'syed', 'sayed', 'sharifah', 'syarifah', 'tengku', 'tunku', 'engku', 'ku', 'raja', 'megat',
        'puteri', 'putri', 'che', 'abang', 'awang', 'dayang', 'awangku', 'dayangku', 'pengiran', 'tuan',
    ];

    private const SEPARATORS = ['', '.', '_', '-'];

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
        foreach ($this->available($name) as $username) {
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
        foreach ($this->available($name) as $username) {
            $suggestions[] = $username;
            if (count($suggestions) === $count) {
                break;
            }
        }

        return $suggestions;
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
     * @return Generator<int, string>
     */
    private function available(string|array $name): Generator
    {
        $attempts = 0;
        $batch = [];
        $size = $this->takenIn === null ? 1 : self::BATCH_SIZE;

        foreach ($this->candidates($name) as $candidate) {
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

        foreach ($parsed->patronymic ? $this->patronymicPatterns : $this->patterns as $pattern) {
            $candidate = $this->render($pattern, $values);
            if ($candidate === null) {
                continue;
            }

            $base ??= $candidate;
            if ($this->acceptable($candidate) && !isset($seen[$candidate])) {
                $seen[$candidate] = true;
                yield $candidate;
            }
        }

        // A long name whose every pattern is too long: the best one, shortened.
        if ($base !== null && $seen === [] && $this->acceptable($base = $this->cut($base, $this->maxLength))) {
            $seen[$base] = true;
            yield $base;
        }

        $base ??= $this->fallback;

        for ($n = 1; $n <= 9; $n++) {
            $candidate = $this->numbered($base, (string) $n);
            if ($this->acceptable($candidate) && !isset($seen[$candidate])) {
                $seen[$candidate] = true;
                yield $candidate;
            }
        }

        // Random numbers, one digit longer every ten tries, and long enough to reach the minimum length.
        $shortfall = $this->minLength - strlen($base);
        for ($try = 0; $try < $this->maxAttempts; $try++) {
            $digits = min(max(2 + intdiv($try, 10), $shortfall), 9);
            $number = (string) $this->randomizer->getInt(10 ** ($digits - 1), 10 ** $digits - 1);
            $candidate = $this->numbered($base, $number);

            if ($this->acceptable($candidate) && !isset($seen[$candidate])) {
                $seen[$candidate] = true;
                yield $candidate;
            }
        }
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
        $first = $this->romanizer->romanize($parsed->given);
        $last = $parsed->family === null ? '' : $this->romanizer->romanizeFamily($parsed->family);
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

    private function numbered(string $base, string $number): string
    {
        return $this->cut($base, $this->maxLength - strlen($number)).$number;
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
