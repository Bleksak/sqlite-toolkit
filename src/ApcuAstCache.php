<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;

/**
 * @api Keeps parsed ASTs in APCu, so they outlive the request.
 *
 * Optional: the parser needs nothing installed, and this is the only
 * file that knows APCu exists. Ask isAvailable() before constructing
 * one, or catch what the constructor throws — it fails loudly rather
 * than pretending to cache, because a cache that silently does nothing
 * is worse than none.
 *
 * A fetch costs what deserializing the AST costs and nothing more; the
 * shared memory read does not show up beside it. Measured against
 * parsing on PHP 8.5 with APCu 5.1: about 3x for a one-clause select
 * and about 5x for a statement with a CTE and a window function.
 * Deserialization being the whole of it, a faster serializer is what
 * moves this number.
 */
final class ApcuAstCache implements AstCacheInterface
{
    /**
     * Part of every key, to be changed when the shape of an AST node
     * changes. What APCu holds is nodes rebuilt by class name and
     * property, so a cache written by one version of this library and
     * read by another with a different constructor would hand back
     * something quietly wrong. A new version reads none of the old.
     */
    private const string CACHE_VERSION = '1';

    public function __construct(
        /** Distinguishes these entries from everything else in APCu. */
        private readonly string $prefix = 'bleksak/sqlite-parser',
        /** Seconds to keep an entry; 0 leaves it to APCu's own limits. */
        private readonly int $ttl = 0,
    ) {
        if (!self::isAvailable()) {
            throw new \RuntimeException(
                'APCu is not available: install ext-apcu and enable it'
                . ' (apc.enable_cli=1 for command-line use), or use'
                . ' MemoryAstCache, which needs nothing.',
            );
        }
    }

    /** Whether APCu is installed and switched on for this process. */
    public static function isAvailable(): bool
    {
        return \function_exists('apcu_enabled') && \apcu_enabled();
    }

    #[\Override]
    public function get(string $sql): ?array
    {
        $found = false;
        /** @var mixed $cached */
        $cached = \apcu_fetch($this->key($sql), $found);

        if ($found !== true || !\is_array($cached)) {
            return null;
        }

        /** @var list<AbstractAstNode> $cached */
        return $cached;
    }

    #[\Override]
    public function set(string $sql, array $nodes): void
    {
        // The result is deliberately dropped: APCu declines when it is
        // full, and a statement that could not be cached is one that
        // gets parsed again, which is the behaviour anyway.
        \apcu_store($this->key($sql), $nodes, $this->ttl);
    }

    /** Removes everything this cache put in APCu. */
    public function clear(): void
    {
        $iterator = new \APCUIterator(
            '/^' . \preg_quote($this->keyPrefix(), '/') . '/',
        );

        \apcu_delete($iterator);
    }

    private function key(string $sql): string
    {
        // Hashed, because SQL is unbounded and an APCu key should not
        // be. xxh128 is not a security boundary here — the input is the
        // application's own SQL, not an attacker's.
        return $this->keyPrefix() . \hash('xxh128', $sql);
    }

    private function keyPrefix(): string
    {
        return $this->prefix . ':' . self::CACHE_VERSION . ':';
    }
}
