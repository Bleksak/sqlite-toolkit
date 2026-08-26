<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Limit extends AbstractAstNode
{
    /** Offset from OFFSET or the second of "LIMIT a, b". */
    public function __construct(
        public AbstractExpr $count,
        public ?AbstractExpr $offset,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    public static function create(
        string|int|float|AbstractExpr $count,
        string|int|float|AbstractExpr|null $offset = null,
    ): self {
        return new self(
            count: Coerce::expr($count),
            offset: Coerce::exprOrNull($offset),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \implode(' ', \array_filter(
            [
                $this->part($this->count, $indent),
                $this->part(
                    $this->offset === null
                        ? ''
                        : 'OFFSET ' . $this->part($this->offset, $indent),
                    $indent,
                ),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
