<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class CreateTable extends AbstractAstNode implements StatementInterface
{
    public function __construct(
        public readonly Name $name,
        public readonly ?Name $db,
        public readonly bool $temp,
        public readonly bool $ifNotExists,
        public readonly TableBodyInterface $body,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
