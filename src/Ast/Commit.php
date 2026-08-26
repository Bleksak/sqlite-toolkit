<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Commit extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public ?Name $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \implode(' ', \array_filter(
            [
                $this->part('COMMIT', $indent),
                $this->part(
                    $this->name === null ? '' : $this->name->toQuery($indent),
                    $indent,
                ),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
