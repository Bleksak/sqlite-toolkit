<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @api */
final class CachedParser implements ParserInterface
{
    public function __construct(
        private readonly ParserInterface $parser,
        private readonly AstCacheInterface $cache,
    ) {}

    #[\Override]
    public function parse(string $sql): array
    {
        $cached = $this->cache->get($sql);

        if ($cached !== null) {
            return $cached;
        }

        $nodes = $this->parser->parse($sql);

        $this->cache->set($sql, $nodes);

        return $nodes;
    }
}
