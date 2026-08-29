<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;

/** @api */
final class MemoryAstCache implements AstCacheInterface
{
    /** @var array<string, list<AbstractAstNode>> */
    private array $entries = [];

    public function __construct(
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

    public function count(): int
    {
        return \count($this->entries);
    }
}
