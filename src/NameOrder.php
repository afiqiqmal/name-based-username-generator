<?php

declare(strict_types=1);

namespace Afiqiqmal\UsernameGenerator;

enum NameOrder
{
    /** Detect from the script and letters used (CJK and Vietnamese put the family name first). */
    case Auto;

    /** "Given Middle Family", e.g. English, Spanish, Malay, Thai. */
    case GivenFirst;

    /** "Family Middle Given", e.g. Chinese, Japanese, Korean, Vietnamese, Hungarian. */
    case FamilyFirst;
}
