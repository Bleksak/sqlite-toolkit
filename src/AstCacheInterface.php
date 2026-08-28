<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;

/**
 * @api Where a CachedParser keeps what it has already parsed.
 *
 * Keyed by the SQL itself; an implementation that needs a shorter or
 * safer key makes one of its own. What is stored is an AST, and every
 * node in one is readonly, so the same nodes can be handed to every
 * caller that asks for the same SQL — there is nothing to copy and
 * nothing anyone can change underneath anyone else.
 */
interface AstCacheInterface
{
    /**
     * What was parsed from $sql before, or null if this cache does not
     * have it. A cache may forget at any time; a miss is never wrong.
     *
     * @return list<AbstractAstNode>|null
     */
    public function get(string $sql): ?array;

    /**
     * Remembers that $sql parses to $nodes. May silently decline —
     * storage is finite and nothing depends on this succeeding.
     *
     * @param list<AbstractAstNode> $nodes
     */
    public function set(string $sql, array $nodes): void;
}
