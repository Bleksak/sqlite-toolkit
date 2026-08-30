<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;

final class SelectLimit implements StateInterface
{
    public function __construct(
        public SelectContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return ExpressionState::operand(
            new ExpressionStack(
                new SelectLimitHost($this->context),
                $this->context->numbering,
            ),
            $this->end,
        )->next($kind, $text, $start, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
