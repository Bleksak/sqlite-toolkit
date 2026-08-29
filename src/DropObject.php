<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\DropKind;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class DropObject implements StateInterface
{
    public function __construct(
        public int $start,
        public int $end,
        public DropKind $kind,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::If) {
            return new DropIf($this->start, $token->end, $this->kind);
        }

        if (!$token->kind->isName()) {
            throw ParseError::unexpected($token);
        }

        return new DropNamed(
            $this->start,
            $token->end,
            $this->kind,
            false,
            ExpressionPath::name($token),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
