<?php

declare(strict_types=1);

namespace Afiqiqmal\UsernameGenerator\Tests;

use Afiqiqmal\UsernameGenerator\NameOrder;
use Afiqiqmal\UsernameGenerator\NameParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NameParserTest extends TestCase
{
    private NameParser $parser;

    protected function setUp(): void
    {
        $this->parser = new NameParser();
    }

    public function testWesternName(): void
    {
        $name = $this->parser->parse('Mr. John Quincy Adams III');

        $this->assertSame('John', $name->given);
        $this->assertSame(['Quincy'], $name->middle);
        $this->assertSame('Adams', $name->family);
        $this->assertSame(NameOrder::GivenFirst, $name->order);
    }

    public function testParticlesBelongToFamilyName(): void
    {
        $this->assertSame('van der Berg', $this->parser->parse('Anna van der Berg')->family);
        $this->assertSame('dos Santos', $this->parser->parse('Lucas dos Santos')->family);
    }

    public function testParticleAsOnlyOtherWordStaysGivenName(): void
    {
        $name = $this->parser->parse('Van Morrison');

        $this->assertSame('Van', $name->given);
        $this->assertSame('Morrison', $name->family);
    }

    public function testPatronymic(): void
    {
        $name = $this->parser->parse('Muhammad Ali bin Abu Bakar');

        $this->assertSame('Muhammad', $name->given);
        $this->assertSame(['Ali'], $name->middle);
        $this->assertSame('Abu Bakar', $name->family);
        $this->assertTrue($name->patronymic);
    }

    public function testNamesThatLookLikeTitlesAreKept(): void
    {
        $this->assertSame('Imam', $this->parser->parse('Imam Samudra')->given);
        $this->assertSame('Tuan', $this->parser->parse('Tuan Nguyen')->given);
    }

    public function testTitleAloneIsKept(): void
    {
        $this->assertSame('Dr', $this->parser->parse('Dr')->given);
    }

    public function testChineseSplitsSurname(): void
    {
        $name = $this->parser->parse('王小明');

        $this->assertSame('小明', $name->given);
        $this->assertSame('王', $name->family);
        $this->assertSame(NameOrder::FamilyFirst, $name->order);
    }

    public function testJapaneseWithSpace(): void
    {
        $name = $this->parser->parse('山田　太郎');

        $this->assertSame('太郎', $name->given);
        $this->assertSame('山田', $name->family);
    }

    public function testVietnameseIsFamilyFirst(): void
    {
        $name = $this->parser->parse('Nguyễn Thị Minh Khai');

        $this->assertSame('Khai', $name->given);
        $this->assertSame(['Thị', 'Minh'], $name->middle);
        $this->assertSame('Nguyễn', $name->family);
    }

    public function testRomanianIsNotMistakenForVietnamese(): void
    {
        $this->assertSame('Bălan', $this->parser->parse('Ana Bălan')->family);
    }

    public function testRomanizedChineseIsFamilyFirst(): void
    {
        $name = $this->parser->parse('Lee Kuan Yew');

        $this->assertSame('Kuan Yew', $name->given);
        $this->assertSame('Lee', $name->family);
        $this->assertSame(NameOrder::FamilyFirst, $name->order);
    }

    public function testEnglishNameBeforeChineseName(): void
    {
        $name = $this->parser->parse('Jason Tan Wei Ming');

        $this->assertSame('Jason', $name->given);
        $this->assertSame(['Wei Ming'], $name->middle);
        $this->assertSame('Tan', $name->family);
    }

    public function testWesternNamesWithChineseLookingWordsStayGivenFirst(): void
    {
        $this->assertSame('Smith', $this->parser->parse('Lee Smith')->family);
        $this->assertSame('Rimes', $this->parser->parse('Lee Ann Rimes')->family);
        $this->assertSame('Kardashian', $this->parser->parse('Kim Kardashian')->family);
        $this->assertSame('Hooker', $this->parser->parse('John Lee Hooker')->family);
    }

    public function testUnaccentedVietnamese(): void
    {
        $name = $this->parser->parse('Nguyen Thi Minh Khai');

        $this->assertSame('Khai', $name->given);
        $this->assertSame('Nguyen', $name->family);
    }

    public function testIbanAnak(): void
    {
        $name = $this->parser->parse('Christopher anak Jimbun');

        $this->assertSame('Christopher', $name->given);
        $this->assertSame('Jimbun', $name->family);
        $this->assertTrue($name->patronymic);
    }

    public function testEmptyName(): void
    {
        $this->assertSame('', $this->parser->parse('   ')->given);
    }

    /**
     * @return iterable<string, array{string, string, list<string>, ?string}>
     */
    public static function edgeCases(): iterable
    {
        yield 'title without a space' => ['Dr.John Smith', 'John', [], 'Smith'];
        yield 'Malay title without a space' => ['Hj.Ahmad bin Ismail', 'Ahmad', [], 'Ismail'];
        yield 'unfinished patronymic' => ['Ahmad Ismail bin', 'Ahmad', [], 'Ismail'];
        yield 'connector only' => ['Ahmad bin', 'Ahmad', [], null];
        yield 'grandfather after the father' => ['Ahmad bin Ali bin Abu Bakar', 'Ahmad', [], 'Ali'];
        yield 'tribe name after the father' => ['Mohammed bin Salman Al Saud', 'Mohammed', [], 'Salman'];
        yield 'Chinese given name Bin' => ['Wang Bin', 'Bin', [], 'Wang'];
        yield 'Chinese one character at a time' => ['王 小 明', '小明', [], '王'];
        yield 'Korean one character at a time' => ['김 민 준', '민준', [], '김'];
        yield 'Russian family name first' => ['Иванов Иван Иванович', 'Иван', ['Иванович'], 'Иванов'];
        yield 'Russian given name first' => ['Иван Иванович Иванов', 'Иван', ['Иванович'], 'Иванов'];
        yield 'Belarusian surname like a patronymic' => ['Станислав Станиславович Шушкевич', 'Станислав', ['Станиславович'], 'Шушкевич'];
        yield 'Ukrainian family name first' => ['Ковальчук Олена Іванівна', 'Олена', ['Іванівна'], 'Ковальчук'];
        yield 'Russian in Latin letters' => ['Ivanov Ivan Ivanovich', 'Ivan', ['Ivanovich'], 'Ivanov'];
        yield 'Thai title' => ['นาย สมชาย ใจดี', 'สมชาย', [], 'ใจดี'];
        yield 'Thai title without a space' => ['นางสาวมาลี ศรีสุข', 'มาลี', [], 'ศรีสุข'];
        yield 'Tuan Haji' => ['Tuan Haji Ahmad Ismail', 'Ahmad', [], 'Ismail'];
        yield 'Hajah' => ['Hajah Siti Aminah binti Hassan', 'Siti', ['Aminah'], 'Hassan'];
        yield 'Yang Berhormat' => ['YB Datuk Wira Ahmad Ismail', 'Ahmad', [], 'Ismail'];
        yield 'Yang Amat Berhormat' => ['Yang Amat Berhormat Ahmad Ismail', 'Ahmad', [], 'Ismail'];
        yield 'Indonesian degrees after a comma' => ['Budi Santoso, S.H., M.H.', 'Budi', [], 'Santoso'];
        yield 'Indonesian degree' => ['Budi Santoso S.E.', 'Budi', [], 'Santoso'];
        yield 'Indonesian title' => ['Drs. Budi Santoso', 'Budi', [], 'Santoso'];
        yield 'ordinal suffix' => ['John Smith 3rd', 'John', [], 'Smith'];
        yield 'particle with a dot' => ['Mary St. John', 'Mary', [], 'St. John'];
        yield 'Dutch van \'t' => ['Jan van \'t Hof', 'Jan', [], 'van \'t Hof'];
        yield 'German von und zu' => ['Karl von und zu Guttenberg', 'Karl', [], 'von und zu Guttenberg'];
        yield 'Arabic Abd in Arabic script' => ['عبد الله محمد', 'عبد الله', [], 'محمد'];
        yield 'Arabic Abu in Arabic script' => ['أبو بكر الصديق', 'أبو بكر', [], 'الصديق'];
        yield 'Azerbaijani patronymic' => ['İlham Heydər oğlu Əliyev', 'İlham', [], 'Əliyev'];
        yield 'Taiwanese middle dot' => ['約翰‧史密斯', '約翰', [], '史密斯'];
    }

    /**
     * @param list<string> $middle
     */
    #[DataProvider('edgeCases')]
    public function testEdgeCases(string $input, string $given, array $middle, ?string $family): void
    {
        $name = $this->parser->parse($input);

        $this->assertSame([$given, $middle, $family], [$name->given, $name->middle, $name->family]);
    }
}
