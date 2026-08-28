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
    /**
     * The table being altered. Not nullable and not defaulted: it is
     * read only from states reached after it is set, and PHP will not
     * let it be read before then.
     */
    public Name $table;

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
        return new AlterTable(
            table: $this->table,
            db: $this->db,
            action: $action,
            start: $this->start,
            end: $end,
        );
    }
}
