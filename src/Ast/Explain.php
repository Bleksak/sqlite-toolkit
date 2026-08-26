<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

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
    public function toQuery(string $indent = '    '): string
    {
        $head = $this->queryPlan ? 'EXPLAIN QUERY PLAN' : 'EXPLAIN';

        return $head . "\n" . $this->statement->toQuery($indent);
    }
}
