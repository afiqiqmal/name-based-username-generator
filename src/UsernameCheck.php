<?php

declare(strict_types=1);

namespace Afiqiqmal\UsernameGenerator;

/**
 * The result of checking a username someone typed.
 */
final readonly class UsernameCheck
{
    /**
     * @param string $username the username as it would be saved: trimmed and lowercase
     * @param bool $available whether it follows the rules and isn't taken
     * @param list<string> $problems why it can't be used, one sentence each
     * @param list<string> $suggestions available usernames like it, then from the name; empty when it is available
     */
    public function __construct(
        public string $username,
        public bool $available,
        public array $problems,
        public array $suggestions,
    ) {
    }
}
