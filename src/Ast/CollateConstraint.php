<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class CollateConstraint extends AbstractAstNode implements
    ColumnConstraintInterface
{
    public function __construct(
        public Name $collation,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return 'COLLATE ' . $this->collation->render($f);
    }
}
