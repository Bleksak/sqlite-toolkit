<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Rollback extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public ?Name $name,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    public static function create(string|Name|null $name = null): self
    {
        return new self(name: Coerce::nameOrNull($name), start: 0, end: 0);
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        // A transaction name may only follow the TRANSACTION keyword.
        return (
            'ROLLBACK'
            . (
                $this->name === null
                    ? ''
                    : ' TRANSACTION ' . $this->name->toQuery($indent)
            )
        );
    }
}
