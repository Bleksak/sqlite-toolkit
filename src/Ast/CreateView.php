<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class CreateView extends AbstractAstNode implements
    StatementInterface
{
    /** @param list<Name>|null $columns */
    public function __construct(
        public ?Name $db,
        public Name $name,
        public bool $temp,
        public bool $ifNotExists,
        public ?array $columns,
        public Select $select,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
