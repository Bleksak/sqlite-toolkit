<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

final class FkAction extends AstNode
{
    /**
     * Kind: 'set null', 'set default', 'cascade', 'restrict', 'no action'.
     */
    public readonly string $kind;

    public function __construct(string $kind, int $start, int $end)
    {
        $this->kind = $kind;
        parent::__construct($start, $end);
    }
}
