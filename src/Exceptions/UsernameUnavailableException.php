<?php

declare(strict_types=1);

namespace Afiqiqmal\UsernameGenerator\Exceptions;

use RuntimeException;

final class UsernameUnavailableException extends RuntimeException
{
    public static function for(string $name, int $attempts): self
    {
        return new self(sprintf('No available username found for "%s" after %d attempts.', $name, $attempts));
    }
}
