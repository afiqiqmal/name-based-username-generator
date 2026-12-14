<?php

declare(strict_types=1);

namespace Afiqiqmal\UsernameGenerator\Tests;

use Afiqiqmal\UsernameGenerator\UsernameGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every given name of a culture combined with every family name: thousands of real-world names.
 */
final class WorldNamesTest extends TestCase
{
    /**
     * @return array<string, array{given: array<string, string>, family: array<string, string>, format: string, expect: string, options?: array<string, list<mixed>>}>
     */
    public static function fixture(): array
    {
        return require __DIR__.'/Fixtures/world-names.php';
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function cultures(): iterable
    {
        foreach (array_keys(self::fixture()) as $culture) {
            yield $culture => [$culture];
        }
    }

    #[DataProvider('cultures')]
    public function testFirstSuggestion(string $culture): void
    {
        $data = self::fixture()[$culture];
        $generator = UsernameGenerator::make()->separator('.')->length(1, 64);
        foreach ($data['options'] ?? [] as $method => $arguments) {
            $generator = $generator->{$method}(...$arguments);
        }

        $failures = [];
        $count = 0;

        foreach ($data['given'] as $given => $givenLatin) {
            foreach ($data['family'] as $family => $familyLatin) {
                $name = strtr($data['format'], ['{given}' => $given, '{family}' => $family]);
                $expected = strtr($data['expect'], ['{given}' => $givenLatin, '{family}' => $familyLatin]);
                $actual = $generator->generate($name);
                $count++;

                if ($actual !== $expected) {
                    $failures[] = sprintf('%s → %s (expected %s)', $name, $actual, $expected);
                }
            }
        }

        $this->assertGreaterThanOrEqual(100, $count, $culture.' needs at least 100 names.');
        $this->assertSame([], $failures, sprintf('%d of %d %s names failed', count($failures), $count, $culture));
    }

    #[DataProvider('cultures')]
    public function testDefaultSuggestionsAreValid(string $culture): void
    {
        $data = self::fixture()[$culture];
        $generator = UsernameGenerator::make();

        foreach ($data['given'] as $given => $_) {
            foreach ($data['family'] as $family => $__) {
                $name = strtr($data['format'], ['{given}' => $given, '{family}' => $family]);

                foreach ($generator->suggest($name, 5) as $username) {
                    $this->assertMatchesRegularExpression('/^[a-z0-9]{3,20}$/', $username, $name);
                    $this->assertDoesNotMatchRegularExpression('/^user\d/', $username, $name.' fell back to "user"');
                }
            }
        }
    }

    public function testTotalNames(): void
    {
        $total = array_sum(array_map(static fn (array $c): int => count($c['given']) * count($c['family']), self::fixture()));

        $this->assertGreaterThanOrEqual(5000, $total);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function otherScripts(): iterable
    {
        foreach (array_keys(require __DIR__.'/Fixtures/other-scripts.php') as $script) {
            yield $script => [$script];
        }
    }

    #[DataProvider('otherScripts')]
    public function testOtherScriptsGiveValidUsernames(string $script): void
    {
        $data = (require __DIR__.'/Fixtures/other-scripts.php')[$script];
        $generator = UsernameGenerator::make();
        $count = 0;

        foreach ($data['given'] as $given) {
            foreach ($data['family'] as $family) {
                $username = $generator->generate($given.' '.$family);
                $count++;

                $this->assertMatchesRegularExpression('/^[a-z0-9]{3,20}$/', $username, $given.' '.$family);
                $this->assertDoesNotMatchRegularExpression('/^user\d/', $username, $given.' '.$family.' fell back to "user"');
            }
        }

        $this->assertGreaterThanOrEqual(100, $count);
    }

    /**
     * Scripts ICU cannot romanize: the name is unusable, so the fallback base is used.
     */
    public function testUnsupportedScriptsFallBack(): void
    {
        foreach (['សុខ ចាន់', 'ສົມພອນ ແກ້ວ', 'නුවන් පෙරේරා', 'བསྟན་འཛིན'] as $name) {
            $this->assertSame('user1', UsernameGenerator::make()->generate($name), $name);
        }
    }
}
