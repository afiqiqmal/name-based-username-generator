<?php

declare(strict_types=1);

namespace Afiqiqmal\UsernameGenerator\Tests;

use Afiqiqmal\UsernameGenerator\UsernameGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Malaysian, Singaporean, Indonesian, Bruneian and other Asian names, which are often long and
 * carry patronymics, hereditary titles and family-name-first order.
 */
final class AsianNamesTest extends TestCase
{
    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function names(): iterable
    {
        // Malay: the person's own given names come before the father's name.
        yield 'Malay' => ['Ahmad Hakim bin Ismail', ['ahmad.hakim', 'ahmad.ismail', 'a.hakim']];
        yield 'Malay, no middle name' => ['Ahmad bin Abdullah', ['ahmad.abdullah', 'ahmad', 'ahmad.a']];
        yield 'Malay, three given names' => ['Muhammad Amirul Hakim bin Zulkifli', ['muhammad.zulkifli', 'm.amirul.hakim', 'muhammad.a']];
        // muhammad.amirul.hakim is 21 characters, over the default maximum of 20.
        yield 'Malay binti' => ['Nur Aisyah Humaira binti Mohd Rosli', ['nur.aisyah.humaira', 'nur.mohdrosli', 'n.aisyah.humaira']];
        yield 'Malay bte' => ['Siti Aminah bte Hassan', ['siti.aminah', 'siti.hassan', 's.aminah']];
        yield 'Malay with titles' => ["Dato' Sri Haji Mohd Najib bin Tun Haji Abdul Razak", ['mohd.najib', 'mohd.abdulrazak', 'm.najib']];
        yield 'Malay hereditary title' => ['Wan Ahmad Faris bin Wan Ismail', ['wan.ahmad.faris', 'wan.wanismail', 'w.ahmad.faris']];
        yield 'Malay Syed' => ['Syed Muhammad Danial bin Syed Abdullah', ['syed.muhammad.danial', 'syed.syedabdullah', 's.muhammad.danial']];
        yield 'Malay, no bin' => ['Ahmad Zahid Hamidi', ['ahmad.hamidi', 'a.hamidi', 'ahmad.h']];
        yield 'Abdul prefix' => ['Abdul Rahman bin Yaacob', ['abdulrahman.yaacob', 'abdulrahman', 'abdulrahman.y']];

        // Malaysian Indian and Iban
        yield 'Indian a/l' => ['Ravi a/l Muthu', ['ravi.muthu', 'ravi', 'ravi.m']];
        yield 'Indian a/p' => ['Kavitha a/p Subramaniam', ['kavitha.subramaniam', 'kavitha', 'kavitha.s']];
        yield 'Indian s/o' => ['Rajesh s/o Krishnan', ['rajesh.krishnan', 'rajesh', 'rajesh.k']];
        yield 'Indian, no connector' => ['Muthu Kumar', ['muthu.kumar', 'm.kumar', 'muthu.k']];
        yield 'Iban anak' => ['Christopher anak Jimbun', ['christopher.jimbun', 'christopher', 'christopher.j']];

        // Chinese in Latin letters, family name first
        yield 'Malaysian Chinese' => ['Tan Wei Ming', ['weiming.tan', 'w.tan', 'weiming.t']];
        yield 'Hokkien' => ['Lim Guan Eng', ['guaneng.lim', 'g.lim', 'guaneng.l']];
        yield 'Singaporean' => ['Lee Hsien Loong', ['hsienloong.lee', 'h.lee', 'hsienloong.l']];
        yield 'Cantonese, hyphenated' => ['Wong Kar-Wai', ['karwai.wong', 'k.wong', 'karwai.w']];
        yield 'Teochew' => ['Teoh Beng Hock', ['benghock.teoh', 'b.teoh', 'benghock.t']];
        yield 'Sarawak Foochow' => ['Ting Siew Ling', ['siewling.ting', 's.ting', 'siewling.t']];
        yield 'English name first' => ['Jason Tan Wei Ming', ['jason.tan', 'j.tan', 'jason.t']];
        yield 'two English names' => ['Sarah Jane Lim Mei Ling', ['sarah.lim', 's.lim', 'sarah.l']];

        // Korean and Vietnamese in Latin letters
        yield 'Korean' => ['Kim Min-jun', ['minjun.kim', 'm.kim', 'minjun.k']];
        yield 'Korean, three words' => ['Park Ji Sung', ['jisung.park', 'j.park', 'jisung.p']];
        yield 'Vietnamese, plain' => ['Nguyen Van An', ['an.nguyen', 'a.nguyen', 'an.n']];
        yield 'Vietnamese, accents' => ['Trần Thị Thu Hương', ['huong.tran', 'h.tran', 'huong.t']];

        // Native scripts
        yield 'Chinese' => ['陈伟明', ['weiming.chen', 'w.chen', 'weiming.c']];
        yield 'Traditional Chinese, compound surname' => ['司馬懿', ['yi.sima', 'y.sima', 'yi.s']];
        yield 'Korean Hangul' => ['박지성', ['jiseong.park', 'j.park', 'jiseong.p']];
        yield 'Japanese kana' => ['すずき はなこ', ['hanako.suzuki', 'h.suzuki', 'hanako.s']];

        // Indonesian, Filipino, Indian, Burmese
        yield 'Indonesian mononym' => ['Sukarno', ['sukarno', 'sukarno1', 'sukarno2']];
        yield 'Indonesian' => ['Joko Widodo', ['joko.widodo', 'j.widodo', 'joko.w']];
        yield 'Filipino' => ['Maria Clara dela Cruz', ['maria.delacruz', 'm.delacruz', 'maria.d']];
        yield 'Filipino Spanish' => ['José Protasio Rizal Mercado y Alonso Realonda', ['jose.realonda', 'j.realonda', 'jose.r']];
        yield 'Indian initials' => ['A. R. Rahman', ['a.rahman', 'a.r', 'a.r.rahman']];
        yield 'Hindi' => ['सुनीता देवी', ['sunita.devi', 's.devi', 'sunita.d']];
        yield 'Burmese' => ['Aung San Suu Kyi', ['aung.kyi', 'a.kyi', 'aung.k']];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('names')]
    public function testSuggestions(string $name, array $expected): void
    {
        $this->assertSame($expected, UsernameGenerator::make()->separator('.')->suggest($name, 3));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function withoutPrefixes(): iterable
    {
        yield 'Mohd' => ['Mohd Faizal bin Ahmad', 'faizal.ahmad'];
        yield 'Muhammad' => ['Muhammad Amirul Hakim bin Zulkifli', 'amirul.hakim'];
        yield 'Wan, both sides' => ['Wan Ahmad Faris bin Wan Ismail', 'ahmad.faris'];
        yield 'Syed and Muhammad' => ['Syed Muhammad Danial bin Syed Abdullah', 'danial.abdullah'];
        yield 'Tengku' => ['Tengku Nur Qistina binti Tengku Iskandar', 'nur.qistina'];
        yield 'Nik' => ['Nik Aziz bin Nik Mat', 'aziz.mat'];
        yield 'prefix alone is kept' => ['Muhammad bin Ali', 'muhammad.ali'];
    }

    #[DataProvider('withoutPrefixes')]
    public function testSkipNamePrefixes(string $name, string $expected): void
    {
        $this->assertSame($expected, UsernameGenerator::make()->separator('.')->skipNamePrefixes()->generate($name));
    }

    public function testLongNamesStayWithinMaxLength(): void
    {
        $generator = UsernameGenerator::make()->separator('.')->length(6, 15);

        foreach ([
            'Muhammad Amirul Hakim bin Zulkifli',
            "Tunku Abdul Rahman Putra Al-Haj ibni Almarhum Sultan Abdul Hamid Halim Shah",
            'Nur Aisyah Humaira binti Mohd Rosli',
            'Siti Nurhaliza binti Tarudin',
        ] as $name) {
            foreach ($generator->suggest($name, 10) as $username) {
                $this->assertGreaterThanOrEqual(6, strlen($username), $username);
                $this->assertLessThanOrEqual(15, strlen($username), $username);
                $this->assertMatchesRegularExpression('/^[a-z0-9]+(\.[a-z0-9]+)*$/', $username);
            }
        }
    }
}
