<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Cast extends AbstractExpr
{
    public function __construct(
        public AbstractExpr $expr,
        public TypeName $type,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    public static function create(
        string|int|float|AbstractExpr $expr,
        string|TypeName $type,
    ): self {
        return new self(
            expr: Coerce::expr($expr),
            type: Coerce::typeName($type),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return 'CAST'
        . $this->parens(
            $this->part(
                \implode(' ', \array_filter(
                    [
                        $this->part($this->expr, $indent),
                        $this->part('AS', $indent),
                        $this->part($this->type, $indent),
                    ],
                    static fn(string $p): bool => $p !== '',
                )),
                $indent,
            ),
            $indent,
        );
    }
}
