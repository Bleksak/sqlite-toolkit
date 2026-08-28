<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\TypeName;

/**
 * Receives a column's declared type and then the column itself. A
 * column definition is a name, a type and the constraints after
 * them, so one host sees both halves through.
 *
 * @internal
 */
final readonly class CreateTableColumnHost implements
    TypeNameHostInterface,
    ColumnDefHostInterface
{
    public function __construct(
        /** The body of the CREATE TABLE read so far. */
        public CreateTableContext $body,
        /** The column being read. */
        public ColumnDefContext $column,
    ) {}

    #[\Override]
    public function completeTypeName(TypeName $type): StateInterface
    {
        $this->column->type = $type;

        return new ColumnConstraints($this, $this->column, $type->end);
    }

    #[\Override]
    public function completeColumnDef(
        ColumnDefContext $column,
        int $end,
    ): StateInterface {
        $this->body->columns[] = $column->toColumnDef($end);

        return new CreateTableEntry($this->body, $end);
    }
}
