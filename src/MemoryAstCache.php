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
 * and would otherwise fill memory with statements seen once. At the
 * limit the oldest entry goes, which suits SQL: an application's
 * statements are a small set it uses over and over, and anything that
 * arrives once is the thing worth losing.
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
            $oldest = \array_key_first($this->entries);

            if ($oldest !== null) {
                unset($this->entries[$oldest]);
            }
        }

        $this->entries[$sql] = $nodes;
    }

    /** How many statements are being kept. */
    public function count(): int
    {
        return \count($this->entries);
    }
}
