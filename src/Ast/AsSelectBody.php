<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class AsSelectBody extends AbstractAstNode implements
    TableBodyInterface
{
    public function __construct(
        public Select $select,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'AS' . "\n" . $this->select->toQuery($indent);
    }
}
