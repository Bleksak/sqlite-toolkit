<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit\QueryBuilder;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Coerce;
use Bleksak\SqliteToolkit\Ast\ConflictPolicy;
use Bleksak\SqliteToolkit\Ast\DoNothing;
use Bleksak\SqliteToolkit\Ast\DoUpdate;
use Bleksak\SqliteToolkit\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteToolkit\Ast\Insert;
use Bleksak\SqliteToolkit\Ast\InsertSourceInterface;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\Select;
use Bleksak\SqliteToolkit\Ast\SelectItem;
use Bleksak\SqliteToolkit\Ast\SelectSource;
use Bleksak\SqliteToolkit\Ast\SetItem;
use Bleksak\SqliteToolkit\Ast\Upsert;
use Bleksak\SqliteToolkit\Ast\ValuesSource;
use Bleksak\SqliteToolkit\Parser;

final class InsertBuilder
{
    private ?InsertSourceInterface $source = null;

    /** @var list<Upsert> */
    private array $upserts = [];

    /** @var list<AbstractExpr|SelectItem> */
    private array $returning = [];

    /** @param list<Name> $columns */
    private function __construct(
        private readonly string $table,
        private readonly ?string $db,
        private readonly ?ConflictPolicy $policy,
        private array $columns,
    ) {}

    /** @param list<string|Name> $columns */
    public static function create(
        string $table,
        ?string $db = null,
        ConflictPolicy|ConflictPolicyKind|null $policy = null,
        array $columns = [],
    ): self {
        return new self(
            $table,
            $db,
            Coerce::conflictPolicyOrNull($policy),
            Coerce::names($columns),
        );
    }

    /** @param list<string|Name> $columns */
    public function columns(mixed ...$columns): self
    {
        /** @var list<string|Name> $names */
        $names = $columns;
        $this->columns = Coerce::names($names);

        return $this;
    }

    /** @param mixed ...$row */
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

    public function select(Select|SelectBuilder $select): self
    {
        $this->source = SelectSource::create(
            select: $select instanceof SelectBuilder
                ? $select->toSelect()
                : $select,
        );

        return $this;
    }

    /** @param list<string|Name> $target conflict columns, empty for any column */
    public function doNothing(array $target = []): self
    {
        $this->upserts[] = Upsert::create(
            action: DoNothing::create(),
            target: Coerce::names($target),
        );

        return $this;
    }

    /**
     * @param array<string, mixed> $sets column => value
     * @param list<string|Name> $target conflict columns; defaults to the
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

    /** @param mixed ...$items */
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

    public function build(): Insert
    {
        $ast = new Parser()->parse($this->toQuery())[0] ?? null;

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
