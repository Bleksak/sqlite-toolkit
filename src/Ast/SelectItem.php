<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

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
    public function render(SqlFormatter $f): string
    {
        if ($this->expr !== null) {
            $expr = $this->expr->render($f);
        } elseif ($this->starTable !== null) {
            $expr = $this->starTable->render($f) . '.*';
        } else {
            $expr = '*';
        }

        return $this->alias === null
            ? $expr
            : $expr . ' AS ' . $this->alias->render($f);
    }
}
