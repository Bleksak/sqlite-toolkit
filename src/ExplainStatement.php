<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Explain;
use Bleksak\SqliteToolkit\Ast\StatementInterface;

final class ExplainStatement implements StateInterface
{
    public function __construct(
        public int $start,
        public bool $queryPlan,
        public StateInterface $inner,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return new self(
            $this->start,
            $this->queryPlan,
            $this->inner->next($kind, $text, $start, $end),
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        $statement = $this->inner->build();

        if (!$statement instanceof StatementInterface) {
            throw new \LogicException(
                'unreachable: the statement being explained is not a statement',
            );
        }

        return new Explain(
            queryPlan: $this->queryPlan,
            statement: $statement,
            start: $this->start,
            end: $statement->end,
        );
    }
}
