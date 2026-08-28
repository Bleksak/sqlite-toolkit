<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * @api A parser that remembers what it has already parsed.
 *
 * Wraps any ParserInterface with any AstCacheInterface, so the caller
 * decides what "remembers" means. Wrapping twice chains them, which is
 * the arrangement worth having in an application: an in-memory cache
 * in front of a shared one, so the second time a request parses a
 * statement it costs a lookup rather than a deserialization.
 *
 *     $parser = new CachedParser(
 *         new CachedParser(new Parser(), new ApcuAstCache()),
 *         new MemoryAstCache(),
 *     );
 *
 * Parsing is deterministic and the AST is readonly, so a hit is
 * indistinguishable from a parse except in what it cost.
 */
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

        // Not cached on the way out of a ParseError: bad SQL is bad
        // every time, and re-throwing costs less than storing it.
        $nodes = $this->parser->parse($sql);

        $this->cache->set($sql, $nodes);

        return $nodes;
    }
}
