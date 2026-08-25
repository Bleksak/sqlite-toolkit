<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class FromSource extends AbstractAstNode
{
    /**
     * Exactly one of: name / select / parenTerms.
     *
     * @param list<AbstractExpr> $funcArgs table-valued function args
     * @param list<FromTerm>|null $parenTerms
     */
    public function __construct(
        public ?Name $name,
        public ?Name $db,
        public array $funcArgs,
        public ?Select $select,
        public ?array $parenTerms,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
