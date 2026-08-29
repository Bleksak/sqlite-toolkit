<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Lexer;

use Bleksak\SqliteParser\Lexer\Enum\TokenKind;

/** @api */
final readonly class Peek
{
    public function __construct(
        public ?TokenKind $kind,
        public int $end,
    ) {}
}
