<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\SqlFormatter;

final readonly class DefaultValues extends AbstractAstNode implements
    InsertSourceInterface
{
    public function __construct(int $start, int $end)
    {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function render(SqlFormatter $f): string
    {
        return 'DEFAULT VALUES';
    }
}
