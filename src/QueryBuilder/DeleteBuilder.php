<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\QueryBuilder;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Coerce;
use Bleksak\SqliteParser\Ast\Delete;
use Bleksak\SqliteParser\Ast\SelectItem;
use Bleksak\SqliteParser\Parser;

/**
 * Fluent builder for DELETE statements.
 */
final class DeleteBuilder
{
    private ?AbstractExpr $where = null;

    /** @var list<AbstractExpr|SelectItem> */
    private array $returning = [];

    private function __construct(
        private readonly string $table,
        private readonly ?string $db,
        private readonly ?string $alias,
    ) {}

    public static function create(
        string $table,
        ?string $db = null,
        ?string $alias = null,
    ): self {
        return new self($table, $db, $alias);
    }

    public function where(string|AbstractExpr|Expression $condition): self
    {
        $this->where = Expression::of($condition);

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

    public function toDelete(): Delete
    {
        return Delete::create(
            table: $this->table,
            db: $this->db,
            alias: $this->alias,
            where: $this->where,
            returning: $this->returning,
        );
    }

    public function toQuery(string $indent = '    '): string
    {
        return $this->toDelete()->toQuery($indent);
    }

    /**
     * Build, re-parse, and return a spanned AST.
     */
    public function build(): Delete
    {
        $ast = new Parser()->parse($this->toQuery())[0] ?? null;

        if (!$ast instanceof Delete) {
            throw new \LogicException(
                'Built SQL did not parse back to a DELETE statement',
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
}
