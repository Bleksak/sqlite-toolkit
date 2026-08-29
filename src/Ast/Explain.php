<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Explain extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public bool $queryPlan,
        public AbstractAstNode&StatementInterface $statement,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        string|(AbstractAstNode&StatementInterface) $statement,
        bool $queryPlan = false,
    ): self {
        return new self(
            statement: Coerce::statement($statement),
            queryPlan: $queryPlan,
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $head = $this->queryPlan ? 'EXPLAIN QUERY PLAN' : 'EXPLAIN';

        return $head . "\n" . $this->statement->toQuery($indent);
    }
}
