<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;

final readonly class LimitContext
{
    public function __construct(
        public AbstractExpr $count,
        public ?AbstractExpr $offset = null,
    ) {}
}
