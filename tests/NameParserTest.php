<?php

declare(strict_types=1);

namespace Afiqiqmal\UsernameGenerator\Tests;

use Afiqiqmal\UsernameGenerator\NameOrder;
use Afiqiqmal\UsernameGenerator\NameParser;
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
}
