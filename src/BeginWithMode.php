<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Begin;
use Bleksak\SqliteParser\Ast\Enum\BeginMode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

final class BeginWithMode extends AbstractStatement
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
