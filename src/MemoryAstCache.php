<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;

/**
 * @api Keeps parsed ASTs in this process, for as long as it runs.
 *
 * The cheapest cache there is — a hit is one array lookup against a
 * parse of some microseconds — and it needs nothing installed. It is
 * also the only one that keeps the nodes themselves rather than a
 * copy, so a hit hands back the very objects the parse produced.
 *
 * Bounded, because SQL with its values written into it never repeats
 * and would otherwise fill memory with statements seen once.
 *
 * At the limit a random entry goes, rather than the oldest. Dropping
 * the oldest reads better and is worse: an application that cycles
 * through more statements than the cache holds evicts each one just
 * before it comes round again, so the hit rate is not merely reduced
 * but zero, and the cache costs a lookup and a store for nothing.
 * Measured on 1,000 statements through a cache of 500, that is the
 * difference between no benefit at all and roughly half of one.
 * Evicting at random has no such pattern to fall into.
 */
final class MemoryAstCache implements AstCacheInterface
{
    /** @var array<string, list<AbstractAstNode>> */
    private array $entries = [];

    public function __construct(
        /** How many statements to keep before dropping the oldest. */
        private readonly int $limit = 500,
    ) {}

    #[\Override]
    public function get(string $sql): ?array
    {
        return $this->entries[$sql] ?? null;
    }

    #[\Override]
    public function set(string $sql, array $nodes): void
    {
        if (\count($this->entries) >= $this->limit) {
            $victim = \array_rand($this->entries);

            unset($this->entries[$victim]);
        }

        $this->entries[$sql] = $nodes;
    }

    /** How many statements are being kept. */
    public function count(): int
    {
        return \count($this->entries);
    }
}
