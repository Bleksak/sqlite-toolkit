<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class AlterTable extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public Name $table,
        public ?Name $db,
        public AlterActionInterface $action,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
