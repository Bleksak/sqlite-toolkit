<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class ColumnDef extends AbstractAstNode
{
    /**
     * @param list<ColumnConstraintInterface> $constraints
     */
    public function __construct(
        public Name $name,
        public TypeName $type,
        public array $constraints,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    /**
     * @param list<ColumnConstraintInterface> $constraints
     */
    public static function create(
        string|Name $name,
        string|TypeName $type,
        array $constraints = [],
    ): self {
        return new self(
            name: Coerce::name($name),
            type: Coerce::typeName($type),
            constraints: $constraints,
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return \implode(' ', \array_filter(
            [
                $this->part($this->name, $indent),
                $this->part($this->type, $indent),
                ...\array_map(
                    static fn(ColumnConstraintInterface $constraint): string => $constraint->toQuery(
                        $indent,
                    ),
                    $this->constraints,
                ),
            ],
            static fn(string $p): bool => $p !== '',
        ));
    }
}
