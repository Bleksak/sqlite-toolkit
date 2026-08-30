<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\CollateConstraint;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ColumnCollate implements StateInterface
{
    public function __construct(
        public ColumnDefHostInterface $host,
        public ColumnDefContext $column,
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
        if (!Token::isName($kind)) {
            throw ParseError::unexpected($text, $start);
        }

        $this->column->add(new CollateConstraint(
            collation: ExpressionPath::name($kind, $text, $start, $end),
            start: $this->constraintStart,
            end: $end,
        ));

        return new ColumnConstraints($this->host, $this->column, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
