<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class AlterAddConstraintCheck implements StateInterface
{
    public function __construct(
        public AlterContext $context,
        public int $end,
        public Name $name,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::Check) {
            throw ParseError::unexpected($token);
        }

        return new AlterAddCheck(
            $this->context,
            $token->end,
            $this->name->start,
            $this->name,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
