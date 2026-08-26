<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class SelectItem extends AbstractAstNode
{
    /**
     * Three shapes: expr, t.* (starTable), * (both null).
     */
    public function __construct(
        public ?AbstractExpr $expr,
        public ?Name $starTable,
        public ?Name $alias,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    public static function create(
        string|int|float|AbstractExpr|null $expr = null,
        string|Name|null $starTable = null,
        string|Name|null $alias = null,
    ): self {
        return new self(
            expr: Coerce::exprOrNull($expr),
            starTable: Coerce::nameOrNull($starTable),
            alias: Coerce::nameOrNull($alias),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        if ($this->expr !== null) {
            $expr = $this->expr->toQuery($indent);
        } elseif ($this->starTable !== null) {
            $expr = $this->starTable->toQuery($indent) . '.*';
        } else {
            $expr = '*';
        }

        return $this->alias === null
            ? $expr
            : $expr . ' AS ' . $this->alias->toQuery($indent);
    }
}
