<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;

final readonly class Insert extends AbstractAstNode implements
    StatementInterface
{
    /**
     * @param list<Cte> $ctes
     * @param list<Name> $columns
     * @param list<Upsert> $upserts
     * @param list<SelectItem> $returning
     */
    public function __construct(
        public array $ctes,
        public Name $table,
        public ?Name $db,
        public ?Name $alias,
        public ?ConflictPolicy $policy,
        public array $columns,
        public InsertSourceInterface $source,
        public array $upserts,
        public array $returning,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    /**
     * @param list<Cte> $ctes
     * @param list<string|Name> $columns
     * @param list<Upsert> $upserts
     * @param list<string|int|float|AbstractExpr|SelectItem> $returning
     */
    public static function create(
        string|Name $table,
        InsertSourceInterface $source,
        array $ctes = [],
        string|Name|null $db = null,
        string|Name|null $alias = null,
        ConflictPolicy|ConflictPolicyKind|null $policy = null,
        array $columns = [],
        array $upserts = [],
        array $returning = [],
    ): self {
        return new self(
            table: Coerce::name($table),
            source: $source,
            ctes: $ctes,
            db: Coerce::nameOrNull($db),
            alias: Coerce::nameOrNull($alias),
            policy: Coerce::conflictPolicyOrNull($policy),
            columns: Coerce::names($columns),
            upserts: $upserts,
            returning: Coerce::selectItems($returning),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        $lines = [];
        if ($this->ctes !== []) {
            $lines[] =
                'WITH'
                . "\n"
                . $this->indented(
                    \implode(",\n", \array_map(
                        static fn(AbstractAstNode $n): string => $n->toQuery(
                            $indent,
                        ),
                        $this->ctes,
                    )),
                    $indent,
                );
        }
        $head =
            'INSERT'
            . (
                $this->policy === null
                    ? ''
                    : ' OR ' . \strtoupper($this->policy->kind->value)
            )
            . ' INTO';
        $lines[] =
            $head
            . "\n"
            . $this->indented(
                \implode(' ', \array_filter(
                    [
                        $this->part(
                            (
                                $this->db === null
                                    ? ''
                                    : $this->db->toQuery($indent) . '.'
                            )
                                . $this->table->toQuery($indent),
                            $indent,
                        ),
                        $this->part(
                            $this->columns === []
                                ? ''
                                : '('
                                . \implode(', ', \array_map(
                                    static fn(AbstractAstNode $n): string => $n->toQuery(
                                        $indent,
                                    ),
                                    $this->columns,
                                ))
                                . ')',
                            $indent,
                        ),
                        $this->part(
                            $this->alias === null
                                ? ''
                                : 'AS ' . $this->alias->toQuery($indent),
                            $indent,
                        ),
                    ],
                    static fn(string $p): bool => $p !== '',
                )),
                $indent,
            );
        $lines[] = $this->source->toQuery($indent);
        foreach ($this->upserts as $upsert) {
            $lines[] = $upsert->toQuery($indent);
        }
        if ($this->returning !== []) {
            $lines[] =
                'RETURNING'
                . "\n"
                . $this->indented(
                    \implode(",\n", \array_map(
                        static fn(AbstractAstNode $n): string => $n->toQuery(
                            $indent,
                        ),
                        $this->returning,
                    )),
                    $indent,
                );
        }

        return \implode("\n", $lines);
    }
}
