<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Begin;
use Bleksak\SqliteParser\Ast\Enum\BeginMode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class BeginWithMode extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
        public BeginMode $mode = BeginMode::Deferred,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match ($token->kind) {
            TokenKind::Transaction => new BeginTransaction(
                $this->start,
                $token->end,
                $this->mode,
            ),
            TokenKind::Semicolon => $this->semicolon(),
            default => throw ParseError::unexpected($token),
        };
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Begin(
            mode: $this->mode,
            name: null,
            start: $this->start,
            end: $this->end,
        );
    }
}
