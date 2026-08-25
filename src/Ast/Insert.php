<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Insert extends AbstractAstNode implements StatementInterface
{
    /**
     * @param list<Cte>|null $ctes
     * @param list<Name>|null $columns
     * @param list<Upsert> $upserts
     * @param list<SelectItem>|null $returning
     */
    public function __construct(
        public readonly ?array $ctes,
        public readonly Name $table,
        public readonly ?Name $db,
        public readonly ?Name $alias,
        public readonly ?ConflictPolicy $policy,
        public readonly ?array $columns,
        public readonly InsertSourceInterface $source,
        public readonly array $upserts,
        public readonly ?array $returning,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
