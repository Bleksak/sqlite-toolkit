<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\BeginMode;

final class Begin extends AbstractAstNode implements StatementInterface
{
    public function __construct(
        public readonly BeginMode $mode,
        public readonly ?Name $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
