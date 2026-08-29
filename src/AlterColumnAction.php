<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class AlterColumnAction implements StateInterface
{
    public function __construct(
        public AlterContext $context,
        public int $end,
        public Name $column,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if (
            $token->kind !== TokenKind::Set
            && $token->kind !== TokenKind::Drop
        ) {
            throw ParseError::unexpected($token);
        }

        return new AlterColumnNot(
            $this->context,
            $token->end,
            $this->column,
            $token->kind === TokenKind::Set,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
