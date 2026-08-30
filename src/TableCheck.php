<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class TableCheck implements StateInterface
{
    public function __construct(
        public CreateTableContext $body,
        public int $end,
        public int $constraintStart,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_LEFT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        return ExpressionState::operand(
            new ExpressionStack(
                new TableCheckHost($this->body, $this->constraintStart),
                $this->body->create->numbering,
            ),
            $end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
