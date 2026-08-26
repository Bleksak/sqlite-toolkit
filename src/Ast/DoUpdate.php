<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class DoUpdate extends AbstractAstNode implements
    UpsertActionInterface
{
    /**
     * @param list<SetItem> $sets
     */
    public function __construct(
        public array $sets,
        public ?AbstractExpr $where,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    /**
     * @param list<SetItem> $sets
     */
    public static function create(
        array $sets = [],
        string|int|float|AbstractExpr|null $where = null,
    ): self {
        return new self(
            sets: $sets,
            where: Coerce::exprOrNull($where),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $lines = [
            'DO UPDATE'
                . "\nSET\n"
                . $this->indented(
                    \implode(",\n", \array_map(
                        static fn(AbstractAstNode $n): string => $n->toQuery(
                            $indent,
                        ),
                        $this->sets,
                    )),
                    $indent,
                ),
        ];
        if ($this->where !== null) {
            $lines[] =
                'WHERE'
                . "\n"
                . $this->indented($this->where->toQuery($indent), $indent);
        }

        return \implode("\n", $lines);
    }
}
