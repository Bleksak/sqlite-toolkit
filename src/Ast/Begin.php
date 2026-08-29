<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\BeginMode;

final readonly class Begin extends AbstractAstNode implements StatementInterface
{
    public function __construct(
        public BeginMode $mode,
        public ?Name $name,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        BeginMode $mode,
        string|Name|null $name = null,
    ): self {
        return new self(
            mode: $mode,
            name: Coerce::nameOrNull($name),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return (
            'BEGIN'
            . (
                $this->mode === BeginMode::Deferred
                    ? ''
                    : ' ' . \strtoupper($this->mode->value)
            )
            . (
                $this->name === null
                    ? ''
                    : ' TRANSACTION ' . $this->name->toQuery($indent)
            )
        );
    }
}
