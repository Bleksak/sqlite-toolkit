<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class Explain extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public bool $queryPlan,
        public StatementInterface $statement,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        $head = $this->queryPlan ? 'EXPLAIN QUERY PLAN' : 'EXPLAIN';

        return $head . "\n" . $this->statement->render($f);
    }
}
