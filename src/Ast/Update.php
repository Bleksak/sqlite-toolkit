<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\ConflictPolicyKind;

final readonly class Update extends AbstractAstNode implements
    StatementInterface
{
    /**
     * @param list<Cte> $ctes
     * @param list<SetItem> $sets
     * @param list<FromTerm> $from
     * @param list<SelectItem> $returning
     */
    public function __construct(
        public array $ctes,
        public Name $table,
        public ?Name $db,
        public ?Name $alias,
        public ?ConflictPolicy $policy,
        public ?IndexHint $indexHint,
        public array $sets,
        public array $from,
        public ?AbstractExpr $where,
        public array $returning,
        int $start,
        int $end,
    ) {
        $this->start = $start;
        $this->end = $end;
    }

    /**
     * @param list<Cte> $ctes
     * @param list<SetItem> $sets
     * @param list<string|FromTerm> $from
     * @param list<string|int|float|AbstractExpr|SelectItem> $returning
     */
    public static function create(
        string|Name $table,
        array $ctes = [],
        string|Name|null $db = null,
        string|Name|null $alias = null,
        ConflictPolicy|ConflictPolicyKind|null $policy = null,
        string|IndexHint|null $indexHint = null,
        array $sets = [],
        array $from = [],
        string|int|float|AbstractExpr|null $where = null,
        array $returning = [],
    ): self {
        return new self(
            table: Coerce::name($table),
            ctes: $ctes,
            db: Coerce::nameOrNull($db),
            alias: Coerce::nameOrNull($alias),
            policy: Coerce::conflictPolicyOrNull($policy),
            indexHint: Coerce::indexHintOrNull($indexHint),
            sets: $sets,
            from: Coerce::fromTerms($from),
            where: Coerce::exprOrNull($where),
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
            'UPDATE'
            . (
                $this->policy === null
                    ? ''
                    : ' OR ' . \strtoupper($this->policy->kind->value)
            );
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
                            $this->alias === null
                                ? ''
                                : 'AS ' . $this->alias->toQuery($indent),
                            $indent,
                        ),
                        $this->part($this->indexHint, $indent),
                    ],
                    static fn(string $p): bool => $p !== '',
                )),
                $indent,
            );
        $lines[] =
            'SET'
            . "\n"
            . $this->indented(
                \implode(",\n", \array_map(
                    static fn(AbstractAstNode $n): string => $n->toQuery(
                        $indent,
                    ),
                    $this->sets,
                )),
                $indent,
            );
        if ($this->from !== []) {
            $lines[] = 'FROM' . "\n" . FromSource::terms($this->from, $indent);
        }
        if ($this->where !== null) {
            $lines[] =
                'WHERE'
                . "\n"
                . $this->indented($this->where->toQuery($indent), $indent);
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
