<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class CreateTable extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public Name $name,
        public ?Name $db,
        public bool $temp,
        public bool $ifNotExists,
        public TableBodyInterface $body,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
