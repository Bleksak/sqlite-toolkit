<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\DefaultConstraint;
use Bleksak\SqliteToolkit\Ast\Enum\UnaryOperator;
use Bleksak\SqliteToolkit\Ast\UnaryExpr;

final class ColumnDefaultSign implements StateInterface
{
    public function __construct(
        public ColumnDefHostInterface $host,
        public ColumnDefContext $column,
        public int $end,
        public int $constraintStart,
        public UnaryOperator $sign,
        public int $signStart,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if (!(ExpressionTerm::KINDS[$kind] ?? false)) {
            throw ParseError::unexpected($text, $start);
        }

        $this->column->add(new DefaultConstraint(
            value: new UnaryExpr(
                op: $this->sign,
                operand: ExpressionTerm::of(
                    $kind,
                    $text,
                    $start,
                    $end,
                    $this->column->numbering,
                ),
                start: $this->signStart,
                end: $end,
            ),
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
