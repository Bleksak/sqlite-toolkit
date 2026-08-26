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
        parent::__construct($start, $end);
    }

    public static function create(
        string|BeginMode $mode,
        string|Name|null $name = null,
    ): self {
        return new self(
            mode: Coerce::enum($mode, BeginMode::class),
            name: Coerce::nameOrNull($name),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        // A transaction name may only follow the TRANSACTION keyword.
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
