<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class RollbackTo extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public Name $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return 'ROLLBACK TO ' . $this->name->render($f);
    }
}
