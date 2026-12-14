<?php

declare(strict_types=1);

namespace Afiqiqmal\UsernameGenerator;

/** How Chinese surnames written in Chinese characters are spelled. */
enum ChineseDialect
{
    /** Mandarin pinyin: 陈 is "chen", 黄 "huang". */
    case Mandarin;

    /** As Hokkien speakers in Malaysia and Singapore spell them: 陈 is "tan", 黄 "ng", 林 "lim". */
    case Hokkien;

    /** As Cantonese speakers in Malaysia and Singapore spell them: 陈 is "chan", 黄 "wong", 林 "lam". */
    case Cantonese;
}
