<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * NULL constraint (a meaningless-but-accepted constraint).
 */
final readonly class NullConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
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
