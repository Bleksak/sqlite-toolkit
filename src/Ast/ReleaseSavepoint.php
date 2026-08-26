<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class ReleaseSavepoint extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public Name $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'RELEASE ' . $this->name->toQuery($indent);
    }
}
