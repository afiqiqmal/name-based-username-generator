<?php

declare(strict_types=1);

namespace Afiqiqmal\UsernameGenerator\Tests;

use InvalidArgumentException;
use Afiqiqmal\UsernameGenerator\Exceptions\UsernameUnavailableException;
use Afiqiqmal\UsernameGenerator\NameOrder;
use Afiqiqmal\UsernameGenerator\UsernameGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

final class UsernameGeneratorTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function names(): iterable
    {
        // Latin scripts
        yield 'English' => ['John Smith', 'johnsmith'];
        yield 'Spanish accents' => ['José María García', 'josegarcia'];
        yield 'German particle' => ['Ludwig van Beethoven', 'ludwigvanbeethoven'];
        yield 'Spanish particles' => ['Maria de la Cruz', 'mariadelacruz'];
        yield 'title and suffix' => ['Dr. Martin Luther King Jr.', 'martinking'];
        yield 'Irish apostrophe' => ["Siobhán O'Brien", 'siobhanobrien'];
        yield 'hyphenated given name' => ['Jean-Pierre Dupont', 'jeanpierredupont'];
        yield 'Polish' => ['Łukasz Żółć', 'lukaszzolc'];
        yield 'Danish' => ['Søren Kierkegaard', 'sorenkierkegaard'];
        yield 'mononym' => ['Björk', 'bjork'];
        yield 'initials' => ['J.R.R. Tolkien', 'jrrtolkien'];
        yield 'nickname' => ["Robert 'Bob' Smith", 'robertsmith'];
        yield 'quoted nickname' => ['Robert "Bobby" Smith', 'robertsmith'];
        yield 'family, given' => ['Smith, John', 'johnsmith'];
        yield 'post-nominal' => ['Jane Doe, PhD', 'janedoe'];
        yield 'Vietnamese order' => ['Nguyễn Văn An', 'annguyen'];

        // Malay, Arabic, Indian patronymics
        yield 'Malay bin' => ['Ahmad bin Abdullah', 'ahmadabdullah'];
        yield 'Malay titles' => ["Tan Sri Dato' Haji Muhammad Ali bin Abu Bakar", 'muhammadali'];
        yield 'Malay binti' => ['Siti Nurhaliza binti Tarudin', 'sitinurhaliza'];
        yield 'Malaysian Indian a/l' => ['Ravi a/l Muthu', 'ravimuthu'];
        yield 'Abdul prefix' => ['Abdul Rahman Yaacob', 'abdulrahmanyaacob'];
        yield 'Arabic script' => ['محمد علي', 'muhammadali'];
        yield 'Arabic bin' => ['أحمد بن خالد', 'ahmadkhalid'];
        yield 'Arabic with vowel marks' => ['مُحَمَّد', 'muhammad'];
        yield 'Persian' => ['رضا حسینی', 'rezahosseini'];
        yield 'Hebrew' => ['דוד כהן', 'davidcohen'];

        // Other scripts
        yield 'Cyrillic' => ['Анна Иванова', 'annaivanova'];
        yield 'Greek' => ['Γιώργος Παπαδόπουλος', 'giorgospapadopoulos'];
        yield 'Hindi' => ['राहुल शर्मा', 'rahulsharma'];
        yield 'Hindi conjunct' => ['कृष्ण चंद्र', 'krishnachandra'];
        yield 'Bengali' => ['অমিত রায়', 'amitray'];
        yield 'Tamil' => ['சுரேஷ் குமார்', 'sureshkumar'];
        yield 'Chinese' => ['王小明', 'xiaomingwang'];
        yield 'Chinese compound surname' => ['欧阳娜娜', 'nanaouyang'];
        yield 'Chinese foreign name' => ['阿诺德·施瓦辛格', 'anuodeshiwaxinge'];
        yield 'Korean' => ['김민준', 'minjunkim'];
        yield 'Korean spaced' => ['박 서준', 'seojunpark'];
        yield 'Japanese kana' => ['やまだ たろう', 'taroyamada'];
        yield 'Georgian' => ['ნინო ბერიძე', 'ninoberidze'];
    }

    #[DataProvider('names')]
    public function testGeneratesFromNamesAcrossCultures(string $name, string $expected): void
    {
        $this->assertSame($expected, UsernameGenerator::make()->generate($name));
    }

    public function testSuggestionsFollowPatternOrder(): void
    {
        $this->assertSame(
            ['johnsmith', 'jsmith', 'johns', 'johnqsmith', 'smithjohn'],
            UsernameGenerator::make()->suggest('John Quincy Smith', 5),
        );
    }

    public function testSeparator(): void
    {
        $generator = UsernameGenerator::make()->separator('.');

        $this->assertSame(['john.smith', 'j.smith', 'john.s'], $generator->suggest('John Smith', 3));
    }

    /**
     * @return iterable<string, array{array{given?: ?string, family?: ?string}, string}>
     */
    public static function nameParts(): iterable
    {
        yield 'given and family' => [['given' => 'Ahmad Hakim', 'family' => 'Ismail'], 'ahmad.ismail'];
        yield 'father\'s name' => [['given' => 'Ahmad Hakim', 'family' => 'bin Ismail'], 'ahmad.hakim'];
        yield 'connector only' => [['given' => 'Siti Aminah', 'family' => 'binti'], 'siti.aminah'];
        yield 'a/l' => [['given' => 'Muthu', 'family' => 'a/l Raman'], 'muthu.raman'];
        yield 'Chinese in Latin letters' => [['given' => 'Wei Ming', 'family' => 'Tan'], 'weiming.tan'];
        yield 'Vietnamese' => [['given' => 'Văn An', 'family' => 'Nguyễn'], 'an.nguyen'];
        yield 'Chinese' => [['given' => '小明', 'family' => '王'], 'xiaoming.wang'];
        yield 'Korean' => [['given' => '민준', 'family' => '김'], 'minjun.kim'];
        yield 'Japanese kana' => [['given' => 'たろう', 'family' => 'やまだ'], 'taro.yamada'];
        yield 'Hungarian' => [['given' => 'László', 'family' => 'Nagy'], 'laszlo.nagy'];
        yield 'surname as given name' => [['given' => 'Lee', 'family' => 'Kim'], 'lee.kim'];
        yield 'Spanish double surname' => [['given' => 'Ana', 'family' => 'García López'], 'ana.garcialopez'];
        yield 'particle' => [['given' => 'Ludwig', 'family' => 'van Beethoven'], 'ludwig.vanbeethoven'];
        yield 'title and degree' => [['given' => 'Dr. John', 'family' => 'Smith, PhD'], 'john.smith'];
        yield 'given name prefix' => [['given' => 'Abdul Rahman', 'family' => 'Yaacob'], 'abdulrahman.yaacob'];
        yield 'no family name' => [['given' => 'Siti', 'family' => null], 'siti'];
        yield 'family name only' => [['family' => 'Ismail'], 'ismail'];
        yield 'both empty' => [['given' => ' ', 'family' => ''], 'user1'];
    }

    /**
     * @param array{given?: ?string, family?: ?string} $name
     */
    #[DataProvider('nameParts')]
    public function testNameParts(array $name, string $expected): void
    {
        $this->assertSame($expected, UsernameGenerator::make()->separator('.')->generate($name));
    }

    public function testNamePartsDoNotFollowNameOrder(): void
    {
        $generator = UsernameGenerator::make()->order(NameOrder::FamilyFirst);

        $this->assertSame('laszlonagy', $generator->generate(['given' => 'László', 'family' => 'Nagy']));
        $this->assertSame(['johnsmith', 'jsmith'], $generator->suggest(['given' => 'John', 'family' => 'Smith'], 2));
        $this->assertSame('Smith', $generator->parse(['given' => 'John', 'family' => 'Smith'])->family);
    }

    public function testUnknownNamePartIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown name part "first"; the parts are "given" and "family".');

        UsernameGenerator::make()->generate(['first' => 'John']);
    }

    public function testNonStringNamePartIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Name part "given" must be a string or null; got int.');

        UsernameGenerator::make()->generate(['given' => 5]);
    }

    public function testUnavailableNamePartsAreNamedInTheMessage(): void
    {
        $this->expectException(UsernameUnavailableException::class);
        $this->expectExceptionMessage('No available username found for "John Smith" after 3 attempts.');

        UsernameGenerator::make()->maxAttempts(3)->taken(fn (): bool => true)->generate(['given' => 'John', 'family' => 'Smith']);
    }

    /**
     * @return iterable<string, array{string|array{given?: ?string, family?: ?string}, string, string}>
     */
    public static function displayNames(): iterable
    {
        yield 'Malay' => ['Muhammad Amirul Hakim bin Zulkifli', 'Amirul Hakim', 'AH'];
        yield 'capitals' => ['DR. JOHN QUINCY SMITH', 'John Smith', 'JS'];
        yield 'lowercase with particle' => ['ludwig van beethoven', 'Ludwig van Beethoven', 'LV'];
        yield 'apostrophe' => ["siobhán o'brien", "Siobhán O'Brien", 'SO'];
        yield 'hyphen' => ['JEAN-PAUL SARTRE', 'Jean-Paul Sartre', 'JS'];
        yield 'mixed case kept' => ['McDonald SMITH', 'McDonald Smith', 'MS'];
        yield 'Chinese in Latin letters' => ['Tan Wei Ming', 'Tan Wei Ming', 'TW'];
        yield 'Chinese' => ['王小明', '王小明', 'WX'];
        yield 'Japanese' => ['山田 太郎', '山田太郎', 'YT'];
        yield 'Korean' => ['김민준', '김민준', 'KM'];
        yield 'Vietnamese' => ['Nguyễn Văn An', 'Nguyễn Văn An', 'NA'];
        yield 'Russian' => ['Иванов Иван Иванович', 'Иван Иванов', 'II'];
        yield 'Thai' => ['นายสมชาย ใจดี', 'สมชาย ใจดี', 'SC'];
        yield 'Indian a/l' => ['Ravi a/l Muthu', 'Ravi', 'R'];
        yield 'one name' => ['Madonna', 'Madonna', 'M'];
        yield 'parts' => [['given' => 'AHMAD HAKIM', 'family' => 'bin ismail'], 'Ahmad Hakim', 'AH'];
        yield 'empty' => ['', '', ''];
    }

    /**
     * @param string|array{given?: ?string, family?: ?string} $name
     */
    #[DataProvider('displayNames')]
    public function testDisplayNameAndInitials(string|array $name, string $display, string $initials): void
    {
        $generator = UsernameGenerator::make();

        $this->assertSame($display, $generator->displayName($name));
        $this->assertSame($initials, $generator->initials($name));
    }

    public function testInitialsLength(): void
    {
        $generator = UsernameGenerator::make();

        $this->assertSame('J', $generator->initials('John Quincy Smith', 1));
        $this->assertSame('JQS', $generator->initials('John Quincy Smith', 3));
        $this->assertSame('AHF', $generator->initials('Ahmad Hakim Faris bin Ismail', 3));
        $this->assertSame('AH', $generator->initials('Ahmad Hakim Faris bin Ismail', 2));
    }

    public function testInitialsLengthMustBePositive(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Initials length must be at least 1; got 0.');

        UsernameGenerator::make()->initials('John Smith', 0);
    }

    public function testEmail(): void
    {
        $taken = ['ahmad.hakim@example.com', 'a.hakim@example.com'];
        $generator = UsernameGenerator::make()->separator('.')->taken(fn (string $address): bool => in_array($address, $taken, true));

        $this->assertSame('ahmad.h@example.com', $generator->email('Ahmad Hakim', ' @Example.COM'));
        $this->assertSame(['ahmad.h@example.com', 'hakim.ahmad@example.com'], $generator->suggestEmails('Ahmad Hakim', 'example.com', 2));
    }

    public function testEmailWithBatchCheck(): void
    {
        $asked = [];
        $generator = UsernameGenerator::make()->separator('.')->takenIn(function (array $addresses) use (&$asked): array {
            $asked = $addresses;

            return ['AHMAD.HAKIM@EXAMPLE.COM'];
        });

        $this->assertSame('a.hakim@example.com', $generator->email('Ahmad Hakim', 'example.com'));
        $this->assertSame('ahmad.hakim@example.com', $asked[0]);
    }

    public function testInvalidEmailDomainIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Email domain must look like "example.com"; got "not a domain".');

        UsernameGenerator::make()->email('John Smith', 'not a domain');
    }

    /**
     * @return iterable<string, array{string, string, bool, list<string>, list<string>}>
     */
    public static function checks(): iterable
    {
        yield 'available' => ['Free.Name', 'free.name', true, [], []];
        yield 'taken' => ['Ahmad.Hakim', 'ahmad.hakim', false, ['"ahmad.hakim" is already taken.'], ['ahmad.hakim1', 'ahmad.hakim2', 'ahmad.hakim3']];
        yield 'spaces' => ['ahmad hakim', 'ahmad hakim', false, ['Use only letters a-z, digits, ".", "_" and "-"; remove spaces.'], ['ahmadhakim2', 'ahmadhakim3', 'ahmadhakim4']];
        yield 'accents and symbols' => ['Ahmád@x', 'ahmád@x', false, ['Use only letters a-z, digits, ".", "_" and "-"; remove "á", "@".'], ['ahmadx', 'ahmadx1', 'ahmadx2']];
        yield 'too short' => ['ab', 'ab', false, ['Use at least 3 characters; this has 2.'], ['ab1', 'ab2', 'ab3']];
        yield 'too long' => ['ahmad.hakim.the.great.one', 'ahmad.hakim.the.great.one', false, ['Use at most 20 characters; this has 25.'], ['ahmad.hakim.the.grea', 'ahmad.hakim.the.gre1', 'ahmad.hakim.the.gre2']];
        yield 'separators' => ['.ahmad..', '.ahmad..', false, ['Start and end with a letter or digit.', 'Don\'t put ".", "_" or "-" next to each other.'], ['ahmad', 'ahmad1', 'ahmad2']];
        yield 'reserved' => ['admin', 'admin', false, ['"admin" is reserved.'], ['admin1', 'admin2', 'admin3']];
        yield 'empty' => ['', '', false, ['Use at least 3 characters; this has 0.'], ['a.hakim', 'ahmad.h', 'hakim.ahmad']];
    }

    /**
     * @param list<string> $problems
     * @param list<string> $suggestions
     */
    #[DataProvider('checks')]
    public function testCheck(string $input, string $username, bool $available, array $problems, array $suggestions): void
    {
        $generator = UsernameGenerator::make()->separator('.')
            ->taken(fn (string $u): bool => in_array($u, ['ahmad.hakim', 'ahmadhakim', 'ahmadhakim1'], true));

        $check = $generator->check($input, 'Ahmad Hakim', 3);

        $this->assertSame($username, $check->username);
        $this->assertSame($available, $check->available);
        $this->assertSame($problems, $check->problems);
        $this->assertSame($suggestions, $check->suggestions);
    }

    public function testCheckSuggestsFromTheNameAfterNumbersOneToNine(): void
    {
        $generator = UsernameGenerator::make()->separator('.')
            ->taken(fn (string $u): bool => preg_match('/^ahmad\\.hakim\\d?$/', $u) === 1);

        $this->assertSame(['a.hakim', 'ahmad.h'], $generator->check('ahmad.hakim', 'Ahmad Hakim', 2)->suggestions);
    }

    public function testCheckWithoutNameOrSuggestions(): void
    {
        $generator = UsernameGenerator::make()->taken(fn (string $u): bool => $u === 'johnsmith');

        $this->assertSame(['johnsmith1', 'johnsmith2'], $generator->check('johnsmith', suggestions: 2)->suggestions);
        $this->assertSame([], $generator->check('johnsmith', 'John Smith', 0)->suggestions);
    }

    public function testInvalidSeparatorIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        UsernameGenerator::make()->separator('@');
    }

    public function testSkipsTakenUsernames(): void
    {
        $taken = ['johnsmith', 'jsmith'];
        $generator = UsernameGenerator::make()->taken(fn (string $u): bool => in_array($u, $taken, true));

        $this->assertSame('johns', $generator->generate('John Smith'));
    }

    public function testAddsNumbersWhenEveryPatternIsTaken(): void
    {
        $generator = UsernameGenerator::make()
            ->patterns(['{first}{last}'])
            ->taken(fn (string $u): bool => in_array($u, ['johnsmith', 'johnsmith1'], true));

        $this->assertSame('johnsmith2', $generator->generate('John Smith'));
    }

    public function testRandomNumbersAfterSequentialOnes(): void
    {
        $generator = (new UsernameGenerator(randomizer: new Randomizer(new Mt19937(42))))
            ->patterns(['{first}{last}'])
            ->taken(fn (string $u): bool => preg_match('/^johnsmith\d?$/', $u) === 1);

        $this->assertMatchesRegularExpression('/^johnsmith\d{2}$/', $generator->generate('John Smith'));
    }

    public function testThrowsWhenNothingIsAvailable(): void
    {
        $this->expectException(UsernameUnavailableException::class);

        UsernameGenerator::make()->maxAttempts(20)->taken(fn (): bool => true)->generate('John Smith');
    }

    public function testSkipsReservedWords(): void
    {
        $this->assertSame('adminsmith', UsernameGenerator::make()->generate('Admin Smith'));
        $this->assertNotContains('admin', UsernameGenerator::make()->suggest('Admin', 3));
    }

    public function testTooLongCandidatesAreSkippedNotCut(): void
    {
        $username = UsernameGenerator::make()->maxLength(10)->generate('Maximiliano Fernández de Córdoba');

        $this->assertSame('mdecordoba', $username);
    }

    public function testLongNameIsCutWhenNothingFits(): void
    {
        $this->assertSame('wolfeschle', UsernameGenerator::make()->maxLength(10)->generate('Wolfeschlegelsteinhausen'));
    }

    public function testNumberedUsernamesStayWithinMaxLength(): void
    {
        $generator = UsernameGenerator::make()
            ->maxLength(8)
            ->patterns(['{first}{last}'])
            ->taken(fn (string $u): bool => $u === 'johnsmit');

        $this->assertSame('johnsmi1', $generator->generate('John Smith'));
    }

    public function testMinLengthSkipsShortCandidates(): void
    {
        $this->assertSame(['alexkim', 'akim', 'alexk', 'kimalex'], UsernameGenerator::make()->minLength(4)->suggest('Alex Kim', 4));
    }

    public function testFallbackForUnusableNames(): void
    {
        $this->assertSame('user1', UsernameGenerator::make()->generate('🎉🎉'));
        $this->assertSame('member1', UsernameGenerator::make()->fallback('member')->generate('***'));
    }

    public function testExplicitFamilyFirstOrder(): void
    {
        $this->assertSame('janosnagy', UsernameGenerator::make()->order(NameOrder::FamilyFirst)->generate('Nagy János'));
    }

    public function testCustomPatterns(): void
    {
        $generator = UsernameGenerator::make()->separator('_')->patterns(['{last}{sep}{initials}']);

        $this->assertSame('smith_jqs', $generator->generate('John Quincy Smith'));
    }

    public function testUnknownPlaceholderIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        UsernameGenerator::make()->patterns(['{nope}'])->generate('John Smith');
    }

    public function testConfigurationIsImmutable(): void
    {
        $base = UsernameGenerator::make();
        $base->separator('.');

        $this->assertSame('johnsmith', $base->generate('John Smith'));
    }

    public function testLength(): void
    {
        $generator = UsernameGenerator::make()->length(6, 8);

        $this->assertSame(['nali1', 'nali2'], array_slice(UsernameGenerator::make()->length(5, 8)->suggest('Li Na', 2), 0, 2));
        $this->assertSame([], array_filter($generator->suggest('Muhammad Amirul Hakim bin Zulkifli', 10), fn (string $u): bool => strlen($u) < 6 || strlen($u) > 8));
    }

    public function testShortNamesArePaddedWithDigitsToMinLength(): void
    {
        $generator = (new UsernameGenerator(randomizer: new Randomizer(new Mt19937(1))))->length(8, 20);

        $this->assertMatchesRegularExpression('/^nali\d{4}$/', $generator->generate('Li Na'));
    }

    public function testInvalidLengthIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Maximum length (4) must not be less than minimum length (6).');

        UsernameGenerator::make()->length(6, 4);
    }

    public function testMinLengthAboveMaxLengthIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        UsernameGenerator::make()->minLength(25);
    }

    public function testBatchAvailabilityCheck(): void
    {
        $calls = [];
        $generator = UsernameGenerator::make()->takenIn(function (array $candidates) use (&$calls): array {
            $calls[] = $candidates;

            return array_intersect($candidates, ['johnsmith', 'jsmith', 'johns']);
        });

        $this->assertSame('smithjohn', $generator->generate('John Smith'));
        $this->assertCount(1, $calls);
        $this->assertCount(10, $calls[0]);
    }

    public function testPatronymicPatterns(): void
    {
        $generator = UsernameGenerator::make()->separator('_')->patronymicPatterns(['{first}{sep}{last}']);

        $this->assertSame('ahmad_ismail', $generator->generate('Ahmad Hakim bin Ismail'));
        $this->assertSame('john_smith', $generator->generate('John Smith'));
    }

    public function testPatternsApplyToPatronymicNamesToo(): void
    {
        $this->assertSame('ismail', UsernameGenerator::make()->patterns(['{last}'])->generate('Ahmad Hakim bin Ismail'));
    }

    public function testNameFromEmail(): void
    {
        $this->assertSame('John Smith', UsernameGenerator::nameFromEmail('john.smith+news@example.com'));
        $this->assertSame('Ahmad Hakim', UsernameGenerator::nameFromEmail('ahmad_hakim92@example.my'));
        $this->assertSame('johnsmith', UsernameGenerator::make()->generate(UsernameGenerator::nameFromEmail('John-Smith@example.com')));
    }

    public function testLatinLettersIcuLeavesOut(): void
    {
        $generator = UsernameGenerator::make()->separator('.');

        $this->assertSame('ilham.aliyev', $generator->generate('İlham Heydər oğlu Əliyev'));
        $this->assertSame('kofi.mensa', $generator->generate('Kɔfi Mɛnsa'));
    }
}
