<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class FromSource extends AbstractAstNode
{
    /**
     * Exactly one of: name / select / parenTerms.
     *
     * @param list<Expr> $funcArgs table-valued function args
     * @param list<FromTerm>|null $parenTerms
     */
    public function __construct(
        public readonly ?Name $name,
        public readonly ?Name $db,
        public readonly array $funcArgs,
        public readonly ?Select $select,
        public readonly ?array $parenTerms,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
