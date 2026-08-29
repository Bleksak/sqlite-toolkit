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
final class BeginStart extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
        public BeginMode $mode = BeginMode::Deferred,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        $mode = match ($token->kind) {
            TokenKind::Deferred => BeginMode::Deferred,
            TokenKind::Immediate => BeginMode::Immediate,
            TokenKind::Exclusive => BeginMode::Exclusive,
            default => null,
        };

        if ($mode !== null) {
            return new BeginWithMode($this->start, $token->end, $mode);
        }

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
