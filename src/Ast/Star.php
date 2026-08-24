<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

/**
 * @api The * select item (expr form).
 */
final class Star extends Expr
{
    public function __construct(int $start, int $end)
    {
        parent::__construct($start, $end);
    }
}
