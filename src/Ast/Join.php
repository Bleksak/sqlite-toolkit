<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\JoinType;

final class Join extends AbstractAstNode
{
    public function __construct(
        public readonly JoinType $type,
        public readonly ?Expr $on,
        /** @var list<Name>|null */
        public readonly ?array $using,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
