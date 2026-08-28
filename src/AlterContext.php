<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AlterActionInterface;
use Bleksak\SqliteParser\Ast\AlterTable;
use Bleksak\SqliteParser\Ast\Name;

/**
 * An ALTER TABLE as it is being assembled: the table it changes and,
 * once read, the single action it performs.
 *
 * @internal
 */
final class AlterContext
{
    public ?Name $table = null;

    public ?Name $db = null;

    public function __construct(
        /** Offset of the ALTER keyword. */
        public int $start,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering = new ParameterNumbering(),
    ) {}

    public function toAlterTable(
        AlterActionInterface $action,
        int $end,
    ): AlterTable {
        $table = Invariant::present($this->table, 'the ALTER TABLE table');

        return new AlterTable(
            table: $table,
            db: $this->db,
            action: $action,
            start: $this->start,
            end: $end,
        );
    }
}
