<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\Precedence;

/** @internal */
interface PendingOperatorInterface
{
    public function precedence(): Precedence;

    public function rightAssociative(): bool;

    public function fold(ExpressionStack $stack): void;
}
