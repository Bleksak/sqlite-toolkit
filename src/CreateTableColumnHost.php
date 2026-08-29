<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\TypeName;

/** @internal */
final readonly class CreateTableColumnHost implements
    TypeNameHostInterface,
    ColumnDefHostInterface
{
    public function __construct(
        public CreateTableContext $body,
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
