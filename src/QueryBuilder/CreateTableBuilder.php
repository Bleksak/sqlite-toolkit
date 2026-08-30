<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\QueryBuilder;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\CheckConstraint;
use Bleksak\SqliteToolkit\Ast\CheckTableConstraint;
use Bleksak\SqliteToolkit\Ast\Coerce;
use Bleksak\SqliteToolkit\Ast\CollateConstraint;
use Bleksak\SqliteToolkit\Ast\ColumnDef;
use Bleksak\SqliteToolkit\Ast\ColumnListBody;
use Bleksak\SqliteToolkit\Ast\ConflictPolicy;
use Bleksak\SqliteToolkit\Ast\CreateTable;
use Bleksak\SqliteToolkit\Ast\DefaultConstraint;
use Bleksak\SqliteToolkit\Ast\Enum\ForeignKeyActionKind;
use Bleksak\SqliteToolkit\Ast\ForeignKeyAction;
use Bleksak\SqliteToolkit\Ast\ForeignKeyTableConstraint;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\NotNullConstraint;
use Bleksak\SqliteToolkit\Ast\PrimaryKeyConstraint;
use Bleksak\SqliteToolkit\Ast\PrimaryKeyTableConstraint;
use Bleksak\SqliteToolkit\Ast\TableConstraintInterface;
use Bleksak\SqliteToolkit\Ast\UniqueConstraint;
use Bleksak\SqliteToolkit\Ast\UniqueTableConstraint;
use Bleksak\SqliteToolkit\Parser;

final class CreateTableBuilder
{
    /** @var list<ColumnDef> */
    private array $columns = [];

    /** @var list<TableConstraintInterface> */
    private array $constraints = [];

    private function __construct(
        private readonly string $name,
        private readonly ?string $db,
        private readonly bool $temp,
        private readonly bool $ifNotExists,
    ) {}

    public static function create(
        string $name,
        ?string $db = null,
        bool $temp = false,
        bool $ifNotExists = false,
    ): self {
        return new self($name, $db, $temp, $ifNotExists);
    }

    /** @param string $type column type, e.g. 'INTEGER', 'TEXT', 'NUMERIC(10, 2)' */
    public function column(
        string $name,
        string $type,
        bool $notNull = false,
        bool $primaryKey = false,
        bool $autoincrement = false,
        string|int|float|AbstractExpr|Expression|null $default = null,
        bool $unique = false,
        string|int|float|AbstractExpr|Expression|null $check = null,
        ?string $collate = null,
    ): self {
        $constraints = [];

        if ($notNull) {
            $constraints[] = NotNullConstraint::create();
        }

        if ($default !== null) {
            $constraints[] = DefaultConstraint::create(Expression::of(
                $default,
            ));
        }

        if ($primaryKey) {
            $constraints[] =
                PrimaryKeyConstraint::create(autoincrement: $autoincrement);
        }

        if ($unique) {
            $constraints[] = UniqueConstraint::create();
        }

        if ($check !== null) {
            $constraints[] = CheckConstraint::create(Expression::of($check));
        }

        if ($collate !== null) {
            $constraints[] = CollateConstraint::create($collate);
        }

        $this->columns[] = ColumnDef::create(
            name: $name,
            type: $type,
            constraints: $constraints,
        );

        return $this;
    }

    public function check(string|int|float|AbstractExpr|Expression $expr): self
    {
        $this->constraints[] = CheckTableConstraint::create(Expression::of(
            $expr,
        ));

        return $this;
    }

    /** @param list<string|Name> $columns */
    public function unique(
        array $columns,
        ?ConflictPolicy $onConflict = null,
    ): self {
        $this->constraints[] = UniqueTableConstraint::create(
            columns: Coerce::names($columns),
            onConflict: $onConflict,
        );

        return $this;
    }

    /** @param list<string|Name> $columns */
    public function primaryKey(
        array $columns,
        bool $autoincrement = false,
    ): self {
        $this->constraints[] = PrimaryKeyTableConstraint::create(
            columns: Coerce::names($columns),
            autoincrement: $autoincrement,
        );

        return $this;
    }

    /**
     * @param list<string|Name> $columns
     * @param list<string|Name> $refColumns
     */
    public function foreignKey(
        array $columns,
        string $refTable,
        array $refColumns,
        ?ForeignKeyActionKind $onDelete = null,
        ?ForeignKeyActionKind $onUpdate = null,
        ?string $match = null,
    ): self {
        $this->constraints[] = ForeignKeyTableConstraint::create(
            table: $refTable,
            columns: Coerce::names($columns),
            refColumns: Coerce::names($refColumns),
            match: $match,
            onDelete: $onDelete === null
                ? null
                : ForeignKeyAction::create($onDelete),
            onUpdate: $onUpdate === null
                ? null
                : ForeignKeyAction::create($onUpdate),
        );

        return $this;
    }

    public function strict(): self
    {
        $this->options[] = 'strict';

        return $this;
    }

    public function withoutRowid(): self
    {
        $this->options[] = 'without rowid';

        return $this;
    }

    /** @var list<string> */
    private array $options = [];

    public function toCreateTable(): CreateTable
    {
        return CreateTable::create(
            name: $this->name,
            body: ColumnListBody::create(
                columns: $this->columns,
                constraints: $this->constraints,
                options: $this->options,
            ),
            db: $this->db,
            temp: $this->temp,
            ifNotExists: $this->ifNotExists,
        );
    }

    public function toQuery(string $indent = '    '): string
    {
        return $this->toCreateTable()->toQuery($indent);
    }

    public function build(): CreateTable
    {
        $ast = new Parser()->parse($this->toQuery())[0] ?? null;

        if (!$ast instanceof CreateTable) {
            throw new \LogicException(
                'Built SQL did not parse back to a CREATE TABLE statement',
            );
        }

        return $ast;
    }
}
