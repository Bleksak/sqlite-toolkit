<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;

final class ExpressionExistsOpen implements StateInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public int $start,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return NestedSelect::begin(
            new ExpressionExistsHost($this->stack, $this->start),
            $this->stack->numbering,
        )->next($kind, $text, $start, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
