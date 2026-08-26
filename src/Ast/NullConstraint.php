<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

/**
 * NULL constraint (a meaningless-but-accepted constraint).
 */
final readonly class NullConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return 'NULL';
    }
}
