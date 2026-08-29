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

    /**
     * What this column is called in the result, or null when the SQL
     * alone does not say.
     *
     * An alias names it. Failing that a bare column reference names it
     * after the column, qualified or not — "t.a" is called "a". Null
     * covers the two cases nothing here can answer: a star, whose names
     * come from the schema the query is run against, and an expression
     * like "a + 1", which SQLite names after the text it was written
     * with and which its own documentation calls undefined. Use
     * ->expr->toQuery() if that text is what you want.
     */
    public function outputName(): ?string
    {
        if ($this->alias !== null) {
            return $this->alias->text;
        }

        if ($this->expr instanceof Name) {
            return $this->expr->text;
        }

        if (!$this->expr instanceof DotPath) {
            return null;
        }

        $parts = $this->expr->parts;

        return $parts[\count($parts) - 1]->text;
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
