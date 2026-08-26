<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class DoNothing extends AbstractAstNode implements
    UpsertActionInterface
{
    public function __construct(int $start, int $end)
    {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'DO NOTHING';
    }
}
