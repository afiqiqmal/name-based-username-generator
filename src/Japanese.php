<?php

declare(strict_types=1);

namespace Afiqiqmal\UsernameGenerator;

/**
 * Japanese readings of common surnames and given names written in kanji, in Hepburn with long
 * vowels written single, as in passports and the kana romanization: 佐藤 is "sato".
 * Kanji alone would be read as Chinese (山田 "shantian"). Given names are read this way only
 * after one of these surnames, since the same characters are also Chinese given names.
 *
 * @internal
 */
final class Japanese
{
    public const SURNAMES = [
        '佐藤' => 'sato', '鈴木' => 'suzuki', '高橋' => 'takahashi', '田中' => 'tanaka', '伊藤' => 'ito',
        '渡辺' => 'watanabe', '渡邊' => 'watanabe', '渡邉' => 'watanabe', '渡部' => 'watanabe', '山本' => 'yamamoto',
        '中村' => 'nakamura', '小林' => 'kobayashi', '加藤' => 'kato', '吉田' => 'yoshida', '山田' => 'yamada',
        '佐々木' => 'sasaki', '山口' => 'yamaguchi', '松本' => 'matsumoto', '井上' => 'inoue', '木村' => 'kimura',
        '斎藤' => 'saito', '斉藤' => 'saito', '齋藤' => 'saito', '齊藤' => 'saito', '清水' => 'shimizu',
        '山崎' => 'yamazaki', '池田' => 'ikeda', '橋本' => 'hashimoto', '阿部' => 'abe', '安倍' => 'abe',
        '石川' => 'ishikawa', '山下' => 'yamashita', '中島' => 'nakajima', '石井' => 'ishii', '小川' => 'ogawa',
        '前田' => 'maeda', '岡田' => 'okada', '長谷川' => 'hasegawa', '藤田' => 'fujita', '後藤' => 'goto',
        '近藤' => 'kondo', '村上' => 'murakami', '遠藤' => 'endo', '青木' => 'aoki', '坂本' => 'sakamoto',
        '福田' => 'fukuda', '太田' => 'ota', '西村' => 'nishimura', '藤井' => 'fujii', '金子' => 'kaneko',
        '岡本' => 'okamoto', '藤原' => 'fujiwara', '中野' => 'nakano', '三浦' => 'miura', '原田' => 'harada',
        '中川' => 'nakagawa', '松田' => 'matsuda', '竹内' => 'takeuchi', '小野' => 'ono', '田村' => 'tamura',
        '中山' => 'nakayama', '和田' => 'wada', '石田' => 'ishida', '森田' => 'morita', '上田' => 'ueda',
        '柴田' => 'shibata', '酒井' => 'sakai', '工藤' => 'kudo', '横山' => 'yokoyama', '宮崎' => 'miyazaki',
        '宮本' => 'miyamoto', '内田' => 'uchida', '高木' => 'takagi', '安藤' => 'ando', '島田' => 'shimada',
        '谷口' => 'taniguchi', '大野' => 'ono', '高田' => 'takada', '丸山' => 'maruyama', '今井' => 'imai',
        '河野' => 'kono', '藤本' => 'fujimoto', '村田' => 'murata', '武田' => 'takeda', '上野' => 'ueno',
        '杉山' => 'sugiyama', '増田' => 'masuda', '小山' => 'koyama', '大塚' => 'otsuka', '平野' => 'hirano',
        '菅原' => 'sugawara', '久保' => 'kubo', '松井' => 'matsui', '千葉' => 'chiba', '岩崎' => 'iwasaki',
        '桜井' => 'sakurai', '櫻井' => 'sakurai', '木下' => 'kinoshita', '野口' => 'noguchi', '松尾' => 'matsuo',
        '菊地' => 'kikuchi', '菊池' => 'kikuchi', '野村' => 'nomura', '新井' => 'arai', '佐野' => 'sano',
        '大西' => 'onishi', '杉本' => 'sugimoto', '浅野' => 'asano', '小島' => 'kojima', '須藤' => 'sudo',
        '吉川' => 'yoshikawa', '北村' => 'kitamura', '市川' => 'ichikawa', '山内' => 'yamauchi', '中田' => 'nakata',
        '荒木' => 'araki', '松下' => 'matsushita', '大橋' => 'ohashi', '石原' => 'ishihara', '服部' => 'hattori',
        '西田' => 'nishida', '森本' => 'morimoto', '永井' => 'nagai', '川口' => 'kawaguchi', '中西' => 'nakanishi',
        '岡崎' => 'okazaki', '松岡' => 'matsuoka', '内藤' => 'naito', '小松' => 'komatsu', '吉村' => 'yoshimura',
        '本田' => 'honda', '久保田' => 'kubota', '高野' => 'takano', '西川' => 'nishikawa', '安田' => 'yasuda',
        '五十嵐' => 'igarashi', '川村' => 'kawamura', '田口' => 'taguchi', '平田' => 'hirata', '大石' => 'oishi',
        '川上' => 'kawakami', '宮田' => 'miyata', '桑原' => 'kuwabara', '秋山' => 'akiyama', '大久保' => 'okubo',
        '小池' => 'koike', '星野' => 'hoshino', '飯田' => 'iida', '黒田' => 'kuroda', '中尾' => 'nakao',
        '福島' => 'fukushima', '望月' => 'mochizuki', '片山' => 'katayama', '大谷' => 'otani', '三宅' => 'miyake',
        '小西' => 'konishi', '水野' => 'mizuno', '北川' => 'kitagawa', '豊田' => 'toyoda', '宮沢' => 'miyazawa',
        '宮澤' => 'miyazawa', '夏目' => 'natsume', '黒澤' => 'kurosawa', '黒沢' => 'kurosawa', '羽生' => 'hanyu',
        '錦織' => 'nishikori', '岸田' => 'kishida', '石破' => 'ishiba', '野田' => 'noda', '鳩山' => 'hatoyama',
        '小泉' => 'koizumi', '麻生' => 'aso', '東野' => 'higashino', '坂口' => 'sakaguchi', '吉本' => 'yoshimoto',
        '坂井' => 'sakai', '竹下' => 'takeshita', '中曽根' => 'nakasone', '細川' => 'hosokawa', '森山' => 'moriyama',
        '浜田' => 'hamada', '濱田' => 'hamada', '松山' => 'matsuyama', '松村' => 'matsumura', '西野' => 'nishino',
        '白石' => 'shiraishi', '新垣' => 'aragaki', '長澤' => 'nagasawa', '長沢' => 'nagasawa', '綾瀬' => 'ayase',
        '石橋' => 'ishibashi', '大島' => 'oshima', '小田' => 'oda', '織田' => 'oda',
        '徳川' => 'tokugawa', '豊臣' => 'toyotomi', '坂上' => 'sakagami', '藤村' => 'fujimura', '吉岡' => 'yoshioka',
        '原口' => 'haraguchi', '堀江' => 'horie', '堀田' => 'hotta', '関口' => 'sekiguchi', '津田' => 'tsuda',
    ];

    public const GIVEN = [
        // Male
        '太郎' => 'taro', '一郎' => 'ichiro', '次郎' => 'jiro', '健' => 'ken', '健太' => 'kenta', '健太郎' => 'kentaro',
        '健一' => 'kenichi', '健二' => 'kenji', '健司' => 'kenji', '賢治' => 'kenji', '翔' => 'sho', '翔太' => 'shota',
        '翔平' => 'shohei', '大輔' => 'daisuke', '拓也' => 'takuya', '拓哉' => 'takuya', '拓海' => 'takumi',
        '直樹' => 'naoki', '和也' => 'kazuya', '達也' => 'tatsuya', '竜也' => 'tatsuya', '誠' => 'makoto',
        '誠一' => 'seiichi', '学' => 'manabu', '浩' => 'hiroshi', '博' => 'hiroshi', '弘' => 'hiroshi', '宏' => 'hiroshi',
        '隆' => 'takashi', '剛' => 'tsuyoshi', '修' => 'osamu', '茂' => 'shigeru', '清' => 'kiyoshi', '勇' => 'isamu',
        '進' => 'susumu', '実' => 'minoru', '稔' => 'minoru', '豊' => 'yutaka', '明' => 'akira', '晃' => 'akira',
        '昭' => 'akira', '亮' => 'ryo', '涼' => 'ryo', '諒' => 'ryo', '蓮' => 'ren', '大翔' => 'hiroto',
        '陽翔' => 'haruto', '悠真' => 'yuma', '湊' => 'minato', '樹' => 'itsuki', '大和' => 'yamato', '陸' => 'riku',
        '悠斗' => 'yuto', '颯太' => 'sota', '大樹' => 'daiki', '翼' => 'tsubasa', '雄太' => 'yuta', '裕太' => 'yuta',
        '優太' => 'yuta', '浩二' => 'koji', '康介' => 'kosuke', '洋平' => 'yohei', '祐介' => 'yusuke', '雄一' => 'yuichi',
        '慎吾' => 'shingo', '秀樹' => 'hideki', '英樹' => 'hideki', '正' => 'tadashi', '正人' => 'masato',
        '雅人' => 'masato', '和人' => 'kazuto', '直人' => 'naoto', '隼人' => 'hayato', '勇気' => 'yuki',
        '光' => 'hikaru', '輝' => 'hikaru', '昇' => 'noboru', '慎太郎' => 'shintaro', '龍之介' => 'ryunosuke',
        '圭' => 'kei', '聡' => 'satoshi', '智' => 'satoshi', '哲也' => 'tetsuya', '武' => 'takeshi', '毅' => 'takeshi',
        '純一' => 'junichi', '淳' => 'jun', '純' => 'jun', '潤' => 'jun', '恵一' => 'keiichi', '啓太' => 'keita',
        '大地' => 'daichi', '海斗' => 'kaito', '一輝' => 'kazuki', '和樹' => 'kazuki', '春樹' => 'haruki',
        '功' => 'isao', '晋三' => 'shinzo', '文雄' => 'fumio', '純一郎' => 'junichiro',
        '結弦' => 'yuzuru', '翔吾' => 'shogo', '剛志' => 'tsuyoshi', '優斗' => 'yuto',
        // Female
        '花子' => 'hanako', '陽子' => 'yoko', '洋子' => 'yoko', '恵子' => 'keiko', '京子' => 'kyoko', '幸子' => 'sachiko',
        '和子' => 'kazuko', '久美子' => 'kumiko', '由美子' => 'yumiko', '真由美' => 'mayumi', '直美' => 'naomi',
        '恵美' => 'emi', '恵' => 'megumi', '愛' => 'ai', '愛子' => 'aiko', '優子' => 'yuko', '裕子' => 'yuko',
        '智子' => 'tomoko', '明美' => 'akemi', '美穂' => 'miho', '美香' => 'mika', '美咲' => 'misaki', '桜' => 'sakura',
        '結衣' => 'yui', '結菜' => 'yuna', '陽菜' => 'hina', '葵' => 'aoi', '凛' => 'rin', '芽依' => 'mei',
        '美優' => 'miyu', '莉子' => 'riko', '杏' => 'an', '彩' => 'aya', '綾' => 'aya', '彩花' => 'ayaka', '舞' => 'mai',
        '麻衣' => 'mai', '真央' => 'mao', '美月' => 'mitsuki', '七海' => 'nanami', '千尋' => 'chihiro', '優' => 'yu',
        '遥' => 'haruka', '春香' => 'haruka', '由紀' => 'yuki', '雪' => 'yuki', '友美' => 'tomomi', '香織' => 'kaori',
        '沙織' => 'saori', '詩織' => 'shiori', '栞' => 'shiori', '理恵' => 'rie', '加奈' => 'kana', '奈々' => 'nana',
        '美紀' => 'miki', '早紀' => 'saki', '咲' => 'saki', '亜美' => 'ami', '麻美' => 'asami', '真理' => 'mari',
        '麻里' => 'mari', '絵里' => 'eri', '千夏' => 'chinatsu', '夏美' => 'natsumi', '雅子' => 'masako',
        '紀子' => 'noriko', '典子' => 'noriko', '順子' => 'junko', '純子' => 'junko', '礼子' => 'reiko', '玲子' => 'reiko',
        '由香' => 'yuka', '美奈子' => 'minako', '菜々子' => 'nanako', '楓' => 'kaede', '澪' => 'mio', '紬' => 'tsumugi',
        '杏奈' => 'anna', '美羽' => 'miu', '心' => 'kokoro', '琴音' => 'kotone', '一花' => 'ichika', '結愛' => 'yua',
    ];
}
