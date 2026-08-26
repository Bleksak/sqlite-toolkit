<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * NULL constraint (a meaningless-but-accepted constraint).
 */
final readonly class NullConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'NULL';
    }
}
