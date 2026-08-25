<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\JoinType;

final readonly class Join extends AbstractAstNode
{
    public function __construct(
        public JoinType $type,
        public ?AbstractExpr $on,
        /** @var list<Name>|null */
        public ?array $using,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
