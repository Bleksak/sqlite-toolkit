<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AddColumnAction;
use Bleksak\SqliteToolkit\Ast\TypeName;

final readonly class AlterAddColumnHost implements
    TypeNameHostInterface,
    ColumnDefHostInterface
{
    public function __construct(
        public AlterContext $context,
        public ColumnDefContext $column,
        public int $actionStart,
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
        return new AlterComplete(
            $this->context,
            $end,
            new AddColumnAction(
                column: $column->toColumnDef($end),
                start: $this->actionStart,
                end: $end,
            ),
        );
    }
}
