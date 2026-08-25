<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Update extends AbstractAstNode implements
    StatementInterface
{
    /**
     * @param list<Cte>|null $ctes
     * @param list<SetItem> $sets
     * @param list<FromTerm>|null $from
     * @param list<SelectItem>|null $returning
     */
    public function __construct(
        public ?array $ctes,
        public Name $table,
        public ?Name $db,
        public ?Name $alias,
        public ?ConflictPolicy $policy,
        public ?IndexHint $indexHint,
        public array $sets,
        public ?array $from,
        public ?AbstractExpr $where,
        public ?array $returning,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
