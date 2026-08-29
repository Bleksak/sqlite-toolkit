<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class SelectItem extends AbstractAstNode
{
    public function __construct(
        public ?AbstractExpr $expr,
        public ?Name $starTable,
        public ?Name $alias,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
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
