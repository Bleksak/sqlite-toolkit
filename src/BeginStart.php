<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Begin;
use Bleksak\SqliteToolkit\Ast\Enum\BeginMode;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Lexer\Token;

final class BeginStart extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
        public BeginMode $mode = BeginMode::Deferred,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $mode = match ($kind) {
            Token::KIND_DEFERRED => BeginMode::Deferred,
            Token::KIND_IMMEDIATE => BeginMode::Immediate,
            Token::KIND_EXCLUSIVE => BeginMode::Exclusive,
            default => null,
        };

        if ($mode !== null) {
            return new BeginWithMode($this->start, $end, $mode);
        }

        return match ($kind) {
            Token::KIND_TRANSACTION => new BeginTransaction(
                $this->start,
                $end,
                $this->mode,
            ),
            Token::KIND_SEMICOLON => $this->semicolon(),
            default => throw ParseError::unexpected($text, $start),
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
