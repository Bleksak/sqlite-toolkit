<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\Ast;

final class NullConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(int $start, int $end)
    {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(): self
    {
        return new self(0, 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'NULL';
    }
}
