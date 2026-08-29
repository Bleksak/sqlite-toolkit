<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ConflictClauseOn implements StateInterface
{
    public function __construct(
        public ConflictClauseHostInterface $host,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::Conflict) {
            throw ParseError::unexpected($token);
        }

        return new ConflictClausePolicy($this->host, $token->end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
