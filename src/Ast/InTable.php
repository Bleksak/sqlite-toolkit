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
        parent::__construct($start, $end);
    }
}
