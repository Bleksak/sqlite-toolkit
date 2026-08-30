<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;

final class ColumnConstraints implements StateInterface
{
    public function __construct(
        public ColumnDefHostInterface $host,
        public ColumnDefContext $column,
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
            ColumnConstraint::next(
                $this,
                $kind,
                $text,
                $start,
                $end,
            ) ?? $this->host->completeColumnDef(
                $this->column,
                $this->end,
            )->next($kind, $text, $start, $end)
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->host
            ->completeColumnDef($this->column, $this->end)
            ->build();
    }
}
