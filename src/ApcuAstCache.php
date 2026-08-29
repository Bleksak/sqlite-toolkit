<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;

/** @api */
final class ApcuAstCache implements AstCacheInterface
{
    private const string CACHE_VERSION = '1';

    public function __construct(
        private readonly string $prefix = 'bleksak/sqlite-parser',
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
        \apcu_store($this->key($sql), $nodes, $this->ttl);
    }

    public function clear(): void
    {
        $iterator = new \APCUIterator(
            '/^' . \preg_quote($this->keyPrefix(), '/') . '/',
        );

        \apcu_delete($iterator);
    }

    private function key(string $sql): string
    {
        return $this->keyPrefix() . \hash('xxh128', $sql);
    }

    private function keyPrefix(): string
    {
        return $this->prefix . ':' . self::CACHE_VERSION . ':';
    }
}
