<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\DropKind;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class DropStart implements StateInterface
{
    public function __construct(
        public int $start,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        $kind = match ($token->kind) {
            TokenKind::Table => DropKind::Table,
            TokenKind::Index => DropKind::Index,
            TokenKind::View => DropKind::View,
            TokenKind::Trigger => DropKind::Trigger,
            default => throw ParseError::unexpected($token),
        };

        return new DropObject($this->start, $token->end, $kind);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
