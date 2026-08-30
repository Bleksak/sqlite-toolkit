<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AlterActionInterface;
use Bleksak\SqliteToolkit\Ast\AlterTable;
use Bleksak\SqliteToolkit\Ast\Name;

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
