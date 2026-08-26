<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Upsert extends AbstractAstNode
{
    /**
     * @param list<SortItem> $target
     */
    public function __construct(
        public array $target,
        public ?AbstractExpr $targetWhere,
        public UpsertActionInterface $action,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    /**
     * @param list<string|int|float|AbstractExpr|SortItem> $target
     */
    public static function create(
        UpsertActionInterface $action,
        array $target = [],
        string|int|float|AbstractExpr|null $targetWhere = null,
    ): self {
        return new self(
            action: $action,
            target: Coerce::sortItems($target),
            targetWhere: Coerce::exprOrNull($targetWhere),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $head =
            'ON CONFLICT'
            . (
                $this->target === []
                    ? ''
                    : ' ('
                    . \implode(', ', \array_map(
                        static fn(AbstractAstNode $n): string => $n->toQuery(
                            $indent,
                        ),
                        $this->target,
                    ))
                    . ')'
            )
            . (
                $this->targetWhere === null
                    ? ''
                    : ' WHERE ' . $this->part($this->targetWhere, $indent)
            );

        return $head . "\n" . $this->action->toQuery($indent);
    }
}
