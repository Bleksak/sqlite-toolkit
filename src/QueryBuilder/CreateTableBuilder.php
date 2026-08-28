<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\QueryBuilder;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\CheckConstraint;
use Bleksak\SqliteParser\Ast\CheckTableConstraint;
use Bleksak\SqliteParser\Ast\Coerce;
use Bleksak\SqliteParser\Ast\CollateConstraint;
use Bleksak\SqliteParser\Ast\ColumnDef;
use Bleksak\SqliteParser\Ast\ColumnListBody;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\CreateTable;
use Bleksak\SqliteParser\Ast\DefaultConstraint;
use Bleksak\SqliteParser\Ast\Enum\ForeignKeyActionKind;
use Bleksak\SqliteParser\Ast\ForeignKeyAction;
use Bleksak\SqliteParser\Ast\ForeignKeyTableConstraint;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\NotNullConstraint;
use Bleksak\SqliteParser\Ast\PrimaryKeyConstraint;
use Bleksak\SqliteParser\Ast\PrimaryKeyTableConstraint;
use Bleksak\SqliteParser\Ast\TableConstraintInterface;
use Bleksak\SqliteParser\Ast\UniqueConstraint;
use Bleksak\SqliteParser\Ast\UniqueTableConstraint;
use Bleksak\SqliteParser\Parser;

/**
 * Fluent builder for CREATE TABLE statements.
 */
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

    /**
     * Add a column definition.
     *
     * @param string $type column type, e.g. 'INTEGER', 'TEXT', 'NUMERIC(10, 2)'
     */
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

    /**
     * Table-level CHECK constraint.
     */
    public function check(string|int|float|AbstractExpr|Expression $expr): self
    {
        $this->constraints[] = CheckTableConstraint::create(Expression::of(
            $expr,
        ));

        return $this;
    }

    /**
     * Table-level UNIQUE constraint.
     *
     * @param list<string|Name> $columns
     */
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

    /**
     * Table-level PRIMARY KEY constraint.
     *
     * @param list<string|Name> $columns
     */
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
     * Table-level FOREIGN KEY constraint.
     *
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

    /**
     * Build, re-parse, and return a spanned AST.
     */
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
