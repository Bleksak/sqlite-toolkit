<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/** @internal */
final readonly class LimitContext
{
    public function __construct(
        public AbstractExpr $count,
        public ?AbstractExpr $offset = null,
    ) {}
}
