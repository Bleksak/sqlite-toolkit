<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class ConflictPolicy extends AstNode
{
    /**
     * @param 'rollback'|'abort'|'fail'|'ignore'|'replace' $kind
     */
    public function __construct(
        public readonly string $kind,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }
}
