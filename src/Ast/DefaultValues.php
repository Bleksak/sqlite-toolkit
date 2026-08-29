<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class DefaultValues extends AbstractAstNode implements
    InsertSourceInterface
{
    public function __construct(int $start, int $end)
    {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(): self
    {
        return new self(0, 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'DEFAULT VALUES';
    }
}
