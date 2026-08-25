<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\BeginMode;

final readonly class Begin extends AbstractAstNode implements StatementInterface
{
    public function __construct(
        public BeginMode $mode,
        public ?Name $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
