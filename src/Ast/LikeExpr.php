<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\LikeOp;

final readonly class LikeExpr extends AbstractExpr
{
    public function __construct(
        public AbstractExpr $left,
        public AbstractExpr $right,
        public LikeOp $op,
        public bool $not,
        public ?AbstractExpr $escape,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    public static function create(
        string|int|float|AbstractExpr $left,
        string|int|float|AbstractExpr $right,
        LikeOp $op,
        bool $not = false,
        string|int|float|AbstractExpr|null $escape = null,
    ): self {
        return new self(
            left: Coerce::expr($left),
            right: Coerce::expr($right),
            op: $op,
            not: $not,
            escape: Coerce::exprOrNull($escape),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $parts = [];
        $parts[] = $this->left;
        if ($this->not) {
            $parts[] = 'NOT';
        }
        $parts[] = \strtoupper($this->op->value);
        $parts[] = $this->right;
        if ($this->escape !== null) {
            $parts[] = 'ESCAPE';
            $parts[] = $this->escape;
        }

        return \implode(' ', \array_filter(
            \array_map(fn(AbstractExpr|string $p): string => $this->part(
                $p,
                $indent,
            ), $parts),
            static fn(string $p): bool => $p !== '',
        ));
    }
}
