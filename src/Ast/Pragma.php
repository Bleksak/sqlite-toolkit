<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final readonly class Pragma extends AbstractAstNode implements
    StatementInterface
{
    public function __construct(
        public Name $name,
        public ?Name $db,
        public ?AbstractExpr $value,
        public ?string $word,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
