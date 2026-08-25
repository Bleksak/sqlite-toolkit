<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\IsMode;

final readonly class IsExpr extends AbstractExpr
{
    public function __construct(
        public AbstractExpr $left,
        /** null for the ISNULL / NOTNULL / IS [NOT] NULL forms */
        public ?AbstractExpr $right,
        public IsMode $mode,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
