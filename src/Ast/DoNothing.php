<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class DoNothing extends AstNode implements UpsertAction
{
    public function __construct(int $start, int $end)
    {
        parent::__construct($start, $end);
    }
}
