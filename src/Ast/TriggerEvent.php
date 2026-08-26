<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\TriggerEventKind;

final readonly class TriggerEvent extends AbstractAstNode
{
    /** @param list<Name> $columns */
    public function __construct(
        public TriggerEventKind $kind,
        public array $columns,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    /**
     * @param list<string|Name> $columns
     */
    public static function create(
        string|TriggerEventKind $kind,
        array $columns = [],
    ): self {
        return new self(
            kind: Coerce::enum($kind, TriggerEventKind::class),
            columns: Coerce::names($columns),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return (
            \strtoupper($this->kind->value)
            . (
                $this->columns === []
                    ? ''
                    : ' OF '
                    . \implode(', ', \array_map(
                        static fn(AbstractAstNode $n): string => $n->toQuery(
                            $indent,
                        ),
                        $this->columns,
                    ))
            )
        );
    }
}
