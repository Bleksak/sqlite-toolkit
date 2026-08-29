<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;
use RuntimeException;

final class ParseError extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $offset,
        public readonly ?string $token = null,
    ) {
        parent::__construct($message);
    }

    public static function unexpected(Token $token): self
    {
        return new self(
            \sprintf('near "%s": syntax error', $token->text),
            $token->start,
            $token->text,
        );
    }

    public static function incomplete(int $offset): self
    {
        return new self('incomplete input', $offset);
    }
}
