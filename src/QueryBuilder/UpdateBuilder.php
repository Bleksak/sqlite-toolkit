<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\QueryBuilder;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Coerce;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;
use Bleksak\SqliteParser\Ast\FromTerm;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\Select;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Ast\SetItem;
use Bleksak\SqliteParser\Ast\Update;
use Bleksak\SqliteParser\Parser;

/**
 * Fluent builder for UPDATE statements (including UPDATE ... FROM).
 */
final class UpdateBuilder
{
    /** @var list<SetItem> */
    private array $sets = [];

    /** @var list<FromTerm> */
    private array $from = [];

    /** @var list<AbstractExpr|SelectItem> */
    private array $returning = [];

    private ?AbstractExpr $where = null;

    private function __construct(
        private readonly string $table,
        private readonly ?string $db,
        private readonly ?string $alias,
        private readonly ?ConflictPolicy $policy,
    ) {}

    public static function create(
        string $table,
        ?string $db = null,
        ?string $alias = null,
        ConflictPolicy|ConflictPolicyKind|null $policy = null,
    ): self {
        return new self(
            $table,
            $db,
            $alias,
            $policy === null
                ? null
                : (
                    $policy instanceof ConflictPolicy
                        ? $policy
                        : ConflictPolicy::create($policy)
                ),
        );
    }

    /**
     * Set column values. Values may be literals, Expressions, nodes, or
     * expression fragments.
     *
     * @param array<string, mixed> $sets column => value
     */
    public function set(array $sets): self
    {
        $this->sets = [
            ...$this->sets,
            ...self::setItems($sets),
        ];

        return $this;
    }

    public function where(string|AbstractExpr|Expression $condition): self
    {
        $this->where = Expression::of($condition);

        return $this;
    }

    public function from(
        string|Select $table,
        string|Name|null $alias = null,
    ): self {
        $this->from[] = FromTerm::create(source: $table, alias: $alias);

        return $this;
    }

    /**
     * @param mixed ...$items
     */
    public function returning(mixed ...$items): self
    {
        $this->returning = [...$this->returning, ...self::items($items)];

        return $this;
    }

    public function toUpdate(): Update
    {
        if ($this->sets === []) {
            throw new \LogicException('Update has no SET clause; call set()');
        }

        return Update::create(
            table: $this->table,
            db: $this->db,
            alias: $this->alias,
            policy: $this->policy,
            sets: $this->sets,
            from: $this->from,
            where: $this->where,
            returning: $this->returning,
        );
    }

    public function toQuery(string $indent = '    '): string
    {
        return $this->toUpdate()->toQuery($indent);
    }

    /**
     * Build, re-parse, and return a spanned AST.
     */
    public function build(): Update
    {
        $ast = new Parser()->parseStatement($this->toQuery());

        if (!$ast instanceof Update) {
            throw new \LogicException(
                'Built SQL did not parse back to an UPDATE statement',
            );
        }

        return $ast;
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
     * @param array<string, mixed> $sets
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
