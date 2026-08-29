<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Detach;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class DetachNamed extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
        public AbstractExpr $name,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::Semicolon) {
            throw ParseError::unexpected($token);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Detach(
            name: $this->name,
            start: $this->start,
            end: $this->end,
        );
    }
}
