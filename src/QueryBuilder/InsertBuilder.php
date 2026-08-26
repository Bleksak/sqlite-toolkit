<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\QueryBuilder;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Coerce;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\DoNothing;
use Bleksak\SqliteParser\Ast\DoUpdate;
use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Ast\Insert;
use Bleksak\SqliteParser\Ast\InsertSourceInterface;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\SelectSource;
use Bleksak\SqliteParser\Ast\SetItem;
use Bleksak\SqliteParser\Ast\Upsert;
use Bleksak\SqliteParser\Ast\ValuesSource;
use Bleksak\SqliteParser\Parser;

/**
 * Fluent builder for INSERT statements (including OR policies and upserts).
 *
 *   Query::insert('users')
 *       ->columns('id', 'name')
 *       ->values(1, 'Alice')
 *       ->values(2, 'Bob')
 *       ->doUpdate(['name' => Expression::of($new)], target: ['name'])
 *       ->build();
 */
final class InsertBuilder
{
    private ?InsertSourceInterface $source = null;

    /** @var list<Upsert> */
    private array $upserts = [];

    /** @var list<AbstractExpr|SelectItem> */
    private array $returning = [];

    /**
     * @param list<Name> $columns
     */
    private function __construct(
        private readonly string $table,
        private readonly ?string $db,
        private readonly ?ConflictPolicy $policy,
        private array $columns,
    ) {}

    /**
     * @param list<string|Name> $columns
     */
    public static function create(
        string $table,
        ?string $db = null,
        ConflictPolicy|ConflictPolicyKind|null $policy = null,
        array $columns = [],
    ): self {
        return new self(
            $table,
            $db,
            $policy === null
                ? null
                : (
                    $policy instanceof ConflictPolicy
                        ? $policy
                        : ConflictPolicy::create($policy)
                ),
            Coerce::names($columns),
        );
    }

    /**
     * Set the column list. Must be called before values().
     *
     * @param list<string|Name> $columns
     */
    public function columns(mixed ...$columns): self
    {
        /** @var list<string|Name> $names */
        $names = $columns;
        $this->columns = Coerce::names($names);

        return $this;
    }

    /**
     * Add a row of values. Call repeatedly for multiple rows.
     *
     * @param mixed ...$row
     */
    public function values(mixed ...$row): self
    {
        /** @var list<string|int|float|AbstractExpr> $values */
        $values = \array_map(Expression::literal(...), $row);

        $rows = $this->source instanceof ValuesSource
            ? $this->source->rows
            : [];
        $this->source = ValuesSource::create(rows: [...$rows, $values]);

        return $this;
    }

    /**
     * Insert from a SELECT.
     */
    public function select(Select|SelectBuilder $select): self
    {
        $this->source = SelectSource::create(
            select: $select instanceof SelectBuilder
                ? $select->toSelect()
                : $select,
        );

        return $this;
    }

    /**
     * ON CONFLICT ... DO NOTHING.
     *
     * @param list<string|Name> $target conflict columns, empty for any column
     */
    public function doNothing(array $target = []): self
    {
        $this->upserts[] = Upsert::create(
            action: DoNothing::create(),
            target: Coerce::names($target),
        );

        return $this;
    }

    /**
     * ON CONFLICT ... DO UPDATE SET ... [WHERE ...].
     *
     * @param array<string, mixed> $sets column => value
     * @param list<string|Name> $target conflict columns; defaults to the
     *        column list given at creation
     */
    public function doUpdate(
        array $sets,
        array $target = [],
        string|AbstractExpr|Expression|null $where = null,
    ): self {
        $this->upserts[] = Upsert::create(
            action: DoUpdate::create(
                sets: self::setItems($sets),
                where: $where === null ? null : Expression::of($where),
            ),
            target: $target === [] ? $this->columns : Coerce::names($target),
        );

        return $this;
    }

    /**
     * @param array<array-key, mixed> $items
     * @return list<AbstractExpr|SelectItem>
     */
    private static function items(array $items): array
    {
        /** @var list<AbstractExpr|SelectItem> $out */
        $out = \array_map(static fn(mixed $v): mixed => $v instanceof Expression
            ? $v->expr
            : $v, $items);

        return Coerce::selectItems($out);
    }

    /**
     * @param mixed ...$items
     */
    public function returning(mixed ...$items): self
    {
        $this->returning = [...$this->returning, ...self::items($items)];

        return $this;
    }

    public function toInsert(): Insert
    {
        if ($this->source === null) {
            throw new \LogicException(
                'Insert has no source; call values() or select()',
            );
        }

        return Insert::create(
            table: $this->table,
            db: $this->db,
            policy: $this->policy,
            columns: $this->columns,
            source: $this->source,
            upserts: $this->upserts,
            returning: $this->returning,
        );
    }

    public function toQuery(string $indent = '    '): string
    {
        return $this->toInsert()->toQuery($indent);
    }

    /**
     * Build, re-parse, and return a spanned AST.
     */
    public function build(): Insert
    {
        $ast = new Parser()->parseStatement($this->toQuery());

        if (!$ast instanceof Insert) {
            throw new \LogicException(
                'Built SQL did not parse back to an INSERT statement',
            );
        }

        return $ast;
    }

    /**
     * @param array<string, mixed> $sets column => value
     * @return list<SetItem>
     */
    private static function setItems(array $sets): array
    {
        return \array_values(\array_map(
            static fn(mixed $value, string $column): SetItem => SetItem::create(
                columns: [Coerce::name($column)],
                value: Expression::literal($value),
            ),
            $sets,
            \array_keys($sets),
        ));
    }
}
