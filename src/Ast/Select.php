<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class Select extends AbstractAstNode implements StatementInterface
{
    /**
     * @param list<Cte>|null $ctes from WITH
     */
    public function __construct(
        public readonly ?array $ctes,
        public readonly bool $recursive,
        public readonly SelectOpInterface $body,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
