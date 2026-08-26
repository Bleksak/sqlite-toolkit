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

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $parts = $this->not ? ['NOT'] : [];
        $parts[] = $this->left;
        $parts[] = \strtoupper($this->op->value);
        $parts[] = $this->right;
        if ($this->escape !== null) {
            $parts[] = 'ESCAPE';
            $parts[] = $this->escape;
        }

        return \implode(' ', \array_filter(
            \array_map(fn($p): string => $this->part($p, $indent), $parts),
            static fn(string $p): bool => $p !== '',
        ));
    }
}
