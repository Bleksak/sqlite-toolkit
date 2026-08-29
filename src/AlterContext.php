<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AlterActionInterface;
use Bleksak\SqliteParser\Ast\AlterTable;
use Bleksak\SqliteParser\Ast\Name;

/** @internal */
final class AlterContext
{
    public Name $table;

    public ?Name $db = null;

    public function __construct(
        public int $start,
        public ParameterNumbering $numbering = new ParameterNumbering(),
    ) {}

    public function toAlterTable(
        AlterActionInterface $action,
        int $end,
    ): AlterTable {
        return new AlterTable(
            table: $this->table,
            db: $this->db,
            action: $action,
            start: $this->start,
            end: $end,
        );
    }
}
