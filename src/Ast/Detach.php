<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Detach extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public AbstractExpr $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'DETACH DATABASE ' . $this->part($this->name, $indent);
    }
}
