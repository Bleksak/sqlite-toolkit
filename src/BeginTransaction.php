<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Begin;
use Bleksak\SqliteToolkit\Ast\Enum\BeginMode;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Lexer\Token;

final class BeginTransaction extends AbstractStatement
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
        if ($kind === Token::KIND_SEMICOLON) {
            return $this->semicolon();
        }

        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        return new BeginNamed(
            $this->start,
            $end,
            $this->mode,
            ExpressionPath::name($kind, $text, $start, $end),
        );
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
