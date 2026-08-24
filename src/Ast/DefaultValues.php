<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class DefaultValues extends AstNode implements InsertSourceInterface
{
    public function __construct(int $start, int $end)
    {
        parent::__construct($start, $end);
    }
}
