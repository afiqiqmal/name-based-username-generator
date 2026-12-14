<?php

declare(strict_types=1);

namespace Afiqiqmal\UsernameGenerator;

/**
 * Chinese surnames as Hokkien and Cantonese speakers in Malaysia and Singapore spell them:
 * 陈 is Tan in Hokkien and Chan in Cantonese, where Mandarin pinyin has Chen.
 *
 * @internal
 */
final class ChineseSurnames
{
    public const HOKKIEN = [
        '陈' => 'tan', '陳' => 'tan', '林' => 'lim', '黄' => 'ng', '黃' => 'ng', '李' => 'lee', '张' => 'teo',
        '張' => 'teo', '王' => 'ong', '吴' => 'goh', '吳' => 'goh', '刘' => 'lau', '劉' => 'lau', '杨' => 'yeo',
        '楊' => 'yeo', '郑' => 'tay', '鄭' => 'tay', '蔡' => 'chua', '许' => 'koh', '許' => 'koh', '邱' => 'khoo',
        '洪' => 'ang', '周' => 'chew', '谢' => 'chia', '謝' => 'chia', '苏' => 'soh', '蘇' => 'soh',
        '叶' => 'yap', '葉' => 'yap', '何' => 'ho', '胡' => 'oh', '郭' => 'quek', '柯' => 'kua', '庄' => 'chng',
        '莊' => 'chng', '卓' => 'toh', '卢' => 'loh', '盧' => 'loh', '罗' => 'lo', '羅' => 'lo', '曾' => 'chan',
        '梁' => 'neo', '赵' => 'teo', '趙' => 'teo', '孙' => 'sng', '孫' => 'sng', '朱' => 'choo', '徐' => 'chee',
        '高' => 'ko', '马' => 'beh', '馬' => 'beh', '钟' => 'cheng', '鍾' => 'cheng', '鐘' => 'cheng',
        '江' => 'kang', '方' => 'png', '潘' => 'phua', '魏' => 'gui', '吕' => 'lu', '呂' => 'lu', '宋' => 'song',
        '唐' => 'tng', '冯' => 'pang', '馮' => 'pang', '余' => 'ee', '萧' => 'siow', '蕭' => 'siow',
        '沈' => 'sim', '彭' => 'phang', '颜' => 'gan', '顏' => 'gan', '石' => 'chioh', '白' => 'peh',
        '莫' => 'bok', '邓' => 'teng', '鄧' => 'teng', '傅' => 'poh', '骆' => 'lok', '駱' => 'lok', '杜' => 'toh',
        '甘' => 'kam', '雷' => 'lui', '陆' => 'liok', '陸' => 'liok', '程' => 'thia', '汤' => 'thng',
        '湯' => 'thng', '廖' => 'liau', '韩' => 'han', '韓' => 'han', '侯' => 'kau', '施' => 'si', '严' => 'giam',
        '嚴' => 'giam', '文' => 'bun',
    ];

    public const CANTONESE = [
        '陈' => 'chan', '陳' => 'chan', '林' => 'lam', '黄' => 'wong', '黃' => 'wong', '李' => 'lee',
        '张' => 'cheong', '張' => 'cheong', '王' => 'wong', '吴' => 'ng', '吳' => 'ng', '刘' => 'lau',
        '劉' => 'lau', '杨' => 'yeong', '楊' => 'yeong', '郑' => 'cheng', '鄭' => 'cheng', '蔡' => 'choy',
        '许' => 'hui', '許' => 'hui', '邱' => 'yau', '洪' => 'hung', '周' => 'chow', '谢' => 'tse', '謝' => 'tse',
        '苏' => 'so', '蘇' => 'so', '叶' => 'yip', '葉' => 'yip', '何' => 'ho', '胡' => 'woo', '郭' => 'kwok',
        '柯' => 'or', '庄' => 'chong', '莊' => 'chong', '卓' => 'cheuk', '卢' => 'lo', '盧' => 'lo',
        '罗' => 'law', '羅' => 'law', '曾' => 'tsang', '梁' => 'leong', '赵' => 'chiu', '趙' => 'chiu',
        '孙' => 'suen', '孫' => 'suen', '朱' => 'chu', '徐' => 'tsui', '高' => 'ko', '马' => 'ma', '馬' => 'ma',
        '钟' => 'chung', '鍾' => 'chung', '鐘' => 'chung', '江' => 'kong', '方' => 'fong', '潘' => 'poon',
        '魏' => 'ngai', '吕' => 'lui', '呂' => 'lui', '宋' => 'sung', '唐' => 'tong', '冯' => 'fung',
        '馮' => 'fung', '余' => 'yee', '萧' => 'siu', '蕭' => 'siu', '沈' => 'shum', '彭' => 'pang',
        '颜' => 'ngan', '顏' => 'ngan', '石' => 'shek', '白' => 'pak', '莫' => 'mok', '邓' => 'tang',
        '鄧' => 'tang', '傅' => 'foo', '骆' => 'lok', '駱' => 'lok', '杜' => 'to', '甘' => 'kam', '雷' => 'lui',
        '陆' => 'luk', '陸' => 'luk', '程' => 'ching', '汤' => 'tong', '湯' => 'tong', '廖' => 'liu',
        '韩' => 'hon', '韓' => 'hon', '侯' => 'hau', '施' => 'sze', '严' => 'yim', '嚴' => 'yim', '文' => 'man',
        '麦' => 'mak', '麥' => 'mak', '区' => 'au', '區' => 'au', '关' => 'kwan', '關' => 'kwan', '袁' => 'yuen',
        '曹' => 'cho', '戴' => 'tai', '黎' => 'lai', '范' => 'fan', '姚' => 'yiu', '龚' => 'kung', '龔' => 'kung',
        '田' => 'tin', '龙' => 'loong', '龍' => 'loong', '邝' => 'kwong', '鄺' => 'kwong', '欧' => 'au',
        '歐' => 'au', '欧阳' => 'auyong', '歐陽' => 'auyong', '司徒' => 'seto',
    ];
}
