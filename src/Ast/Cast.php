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
        parent::__construct($start, $end);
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
