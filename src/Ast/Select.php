<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Select extends AbstractAstNode implements
    StatementInterface
{
    /**
     * @param list<Cte>|null $ctes from WITH
     */
    public function __construct(
        public ?array $ctes,
        public bool $recursive,
        public SelectOpInterface $body,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
