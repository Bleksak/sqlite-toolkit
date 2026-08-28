<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\ColumnDef;
use Bleksak\SqliteParser\Ast\ColumnListBody;
use Bleksak\SqliteParser\Ast\CreateTable;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\TableBodyInterface;
use Bleksak\SqliteParser\Ast\TableConstraintInterface;

/**
 * The body of a CREATE TABLE as it is being assembled: the columns,
 * the table constraints after them, and the options after the closing
 * parenthesis.
 *
 * @internal
 */
final class CreateTableContext
{
    /** @var list<ColumnDef> */
    public array $columns = [];

    /** @var list<TableConstraintInterface> */
    public array $constraints = [];

    /** @var list<string> The table options, lowercased. */
    public array $options = [];

    /** The name of a "CONSTRAINT nm" waiting for its constraint. */
    public ?Name $constraintName = null;

    public function __construct(
        /** The head of the CREATE. */
        public CreateContext $create,
        /** Offset of the opening parenthesis. */
        public int $bodyStart,
    ) {}

    public function toCreateTable(
        TableBodyInterface $body,
        int $end,
    ): CreateTable {
        return new CreateTable(
            name: $this->create->name(),
            db: $this->create->db,
            temp: $this->create->temp,
            ifNotExists: $this->create->ifNotExists,
            body: $body,
            start: $this->create->start,
            end: $end,
        );
    }

    public function toColumnList(int $end): ColumnListBody
    {
        return new ColumnListBody(
            columns: $this->columns,
            constraints: $this->constraints,
            options: $this->options,
            start: $this->bodyStart,
            end: $end,
        );
    }
}
