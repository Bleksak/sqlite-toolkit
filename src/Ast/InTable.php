<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class InTable extends AbstractAstNode implements InRhsInterface
{
    public function __construct(
        public ?Name $name,
        public ?Name $db,
        /** @var list<AbstractExpr> */
        public array $funcArgs,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    /** @param list<string|int|float|AbstractExpr> $funcArgs */
    public static function create(
        string|Name|null $name = null,
        string|Name|null $db = null,
        array $funcArgs = [],
    ): self {
        return new self(
            name: Coerce::nameOrNull($name),
            db: Coerce::nameOrNull($db),
            funcArgs: Coerce::exprs($funcArgs),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        if ($this->name === null) {
            return '';
        }

        $name =
            ($this->db === null ? '' : $this->db->toQuery($indent) . '.')
            . $this->name->toQuery($indent);

        return $this->funcArgs === []
            ? $name
            : $name
            . $this->parens(
                $this->part(
                    \implode(",\n", \array_map(
                        static fn(AbstractAstNode $n): string => $n->toQuery(
                            $indent,
                        ),
                        $this->funcArgs,
                    )),
                    $indent,
                ),
                $indent,
            );
    }
}
