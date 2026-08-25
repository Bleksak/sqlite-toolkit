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
}
