<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\Distinct;

final readonly class Call extends AbstractExpr
{
    /**
     * @param list<AbstractExpr> $args
     * @param list<SortItem> $orderBy
     * @param WindowRef|null $window
     */
    public function __construct(
        public Name $name,
        public array $args,
        public bool $star,
        public ?Distinct $distinct,
        public array $orderBy,
        public ?AbstractExpr $filter,
        public ?AbstractAstNode $window,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    /**
     * @param list<string|int|float|AbstractExpr> $args
     * @param list<string|int|float|AbstractExpr|SortItem> $orderBy
     */
    public static function create(
        string|Name $name,
        array $args = [],
        bool $star = false,
        bool|Distinct|null $distinct = null,
        array $orderBy = [],
        string|int|float|AbstractExpr|null $filter = null,
        string|WindowSpec|WindowRef|null $window = null,
    ): self {
        return new self(
            name: Coerce::name($name),
            args: Coerce::exprs($args),
            star: $star,
            distinct: Coerce::distinctOrNull($distinct),
            orderBy: Coerce::sortItems($orderBy),
            filter: Coerce::exprOrNull($filter),
            window: Coerce::windowOrNull($window),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $parts = [];
        if ($this->distinct !== null) {
            $parts[] = 'DISTINCT';
        }
        if ($this->star) {
            $parts[] = '*';
        } elseif ($this->args !== []) {
            $parts[] = \implode(",\n", \array_map(
                static fn(AbstractAstNode $n): string => $n->toQuery($indent),
                $this->args,
            ));
        }
        if ($this->orderBy !== []) {
            $parts[] =
                'ORDER BY '
                . \implode(', ', \array_map(
                    static fn(AbstractAstNode $n): string => $n->toQuery(
                        $indent,
                    ),
                    $this->orderBy,
                ));
        }

        $out =
            $this->name->toQuery($indent)
            . $this->parens(
                \implode(' ', \array_filter(
                    $parts,
                    static fn(string $p): bool => $p !== '',
                )),
                $indent,
            );
        if ($this->filter !== null) {
            $out .=
                'FILTER '
                . $this->parens(
                    $this->part(
                        'WHERE ' . $this->part($this->filter, $indent),
                        $indent,
                    ),
                    $indent,
                );
        }
        if ($this->window !== null) {
            $out .= ' OVER ' . $this->window->toQuery($indent);
        }

        return $out;
    }
}
