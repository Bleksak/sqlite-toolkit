<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\JoinType;

final readonly class FromSource extends AbstractAstNode
{
    /**
     * Exactly one of: name / select / parenTerms.
     *
     * @param list<AbstractExpr> $funcArgs table-valued function args
     * @param list<FromTerm> $parenTerms
     */
    public function __construct(
        public ?Name $name,
        public ?Name $db,
        public array $funcArgs,
        public ?Select $select,
        public array $parenTerms,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    /**
     * @param list<string|int|float|AbstractExpr> $funcArgs
     * @param list<string|FromTerm> $parenTerms
     */
    public static function create(
        string|Name|null $name = null,
        string|Name|null $db = null,
        array $funcArgs = [],
        ?Select $select = null,
        array $parenTerms = [],
    ): self {
        return new self(
            name: Coerce::nameOrNull($name),
            db: Coerce::nameOrNull($db),
            funcArgs: Coerce::exprs($funcArgs),
            select: $select,
            parenTerms: Coerce::fromTerms($parenTerms),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        if ($this->select !== null) {
            return $this->parens($this->part($this->select, $indent), $indent);
        }
        if ($this->parenTerms !== []) {
            return $this->parens(
                $this->part(
                    FromSource::terms($this->parenTerms, $indent),
                    $indent,
                ),
                $indent,
            );
        }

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

    /**
     * Render FROM terms: the first term indented, then each join step as a
     * sibling line (the JOIN/ON keywords at the current level, the joined
     * term and the ON condition indented).
     *
     * @param list<FromTerm> $terms
     */
    public static function terms(array $terms, string $indent): string
    {
        $block = static fn(string $text): string => $indent
        . \str_replace("\n", "\n" . $indent, $text);
        $lines = [$block($terms[0]->toQuery($indent))];
        for ($i = 1; $i < \count($terms); $i++) {
            $join = $terms[$i]->join;
            if ($join === null || $join->type === JoinType::Comma) {
                $lines[\count($lines) - 1] .= ',';
                $lines[] = $block($terms[$i]->toQuery($indent));
                continue;
            }
            $lines[] = $join->keyword();
            $lines[] = $block($terms[$i]->toQuery($indent));
            if ($join->on !== null) {
                $lines[] = 'ON';
                $lines[] = $block($join->on->toQuery($indent));
            }
            if ($join->using !== []) {
                $lines[] =
                    'USING ('
                    . \implode(', ', \array_map(
                        static fn(AbstractAstNode $e): string => $e->toQuery(
                            $indent,
                        ),
                        $join->using,
                    ))
                    . ')';
            }
        }

        return \implode("\n", $lines);
    }
}
