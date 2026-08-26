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
