<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;

final class TableConstraintNamed implements StateInterface
{
    public function __construct(
        public CreateTableContext $body,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return (
            TableConstraint::next(
                $this->body,
                $kind,
                $text,
                $start,
                $end,
            ) ?? new CreateTableEntry($this->body, $this->end)->next(
                $kind,
                $text,
                $start,
                $end,
            )
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
