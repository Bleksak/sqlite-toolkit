<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Insert extends AbstractAstNode implements
    StatementInterface
{
    /**
     * @param list<Cte>|null $ctes
     * @param list<Name>|null $columns
     * @param list<Upsert> $upserts
     * @param list<SelectItem>|null $returning
     */
    public function __construct(
        public ?array $ctes,
        public Name $table,
        public ?Name $db,
        public ?Name $alias,
        public ?ConflictPolicy $policy,
        public ?array $columns,
        public InsertSourceInterface $source,
        public array $upserts,
        public ?array $returning,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
