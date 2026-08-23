<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use RuntimeException;

final class ParseError extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $offset,
        #[\SensitiveParameter]
        public readonly ?string $token = null,
    ) {
        parent::__construct($message);
    }
}
