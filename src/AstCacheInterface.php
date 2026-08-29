<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;

/** @api */
interface AstCacheInterface
{
    /** @return list<AbstractAstNode>|null */
    public function get(string $sql): ?array;

    /** @param list<AbstractAstNode> $nodes */
    public function set(string $sql, array $nodes): void;
}
