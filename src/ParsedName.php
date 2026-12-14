<?php

declare(strict_types=1);

namespace Afiqiqmal\UsernameGenerator;

/**
 * A name split into its parts, still in the original script.
 */
final readonly class ParsedName
{
    /**
     * @param list<string> $middle
     */
    public function __construct(
        public string $given,
        public array $middle = [],
        public ?string $family = null,
        public bool $patronymic = false,
        public NameOrder $order = NameOrder::GivenFirst,
    ) {
    }
}
