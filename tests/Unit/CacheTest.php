<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Tests;

use Bleksak\SqliteParser\ApcuAstCache;
use Bleksak\SqliteParser\AstCacheInterface;
use Bleksak\SqliteParser\CachedParser;
use Bleksak\SqliteParser\MemoryAstCache;
use Bleksak\SqliteParser\ParseError;
use Bleksak\SqliteParser\Parser;
use Bleksak\SqliteParser\ParserInterface;
use PHPUnit\Framework\TestCase;

final class CacheTest extends TestCase
{
    private const string SQL = 'SELECT a, b FROM t WHERE a > 1 ORDER BY b';

    public function testAHitReturnsTheSameNodesAsAParse(): void
    {
        $parser = new CachedParser(new Parser(), new MemoryAstCache());

        $first = $parser->parse(self::SQL);
        $second = $parser->parse(self::SQL);

        // The very objects, not a copy: an AST is readonly, so there is
        // no reason to hand back anything else.
        self::assertSame($first, $second);
        self::assertEquals(new Parser()->parse(self::SQL), $first);
    }

    public function testTheParserUnderneathIsAskedOnlyOnce(): void
    {
        $counting = new class(new Parser()) implements ParserInterface {
            public int $calls = 0;

            public function __construct(
                private readonly Parser $inner,
            ) {}

            #[\Override]
            public function parse(string $sql): array
            {
                $this->calls++;

                return $this->inner->parse($sql);
            }
        };

        $parser = new CachedParser($counting, new MemoryAstCache());

        $parser->parse(self::SQL);
        $parser->parse(self::SQL);
        $parser->parse(self::SQL);

        self::assertSame(1, $counting->calls);
    }

    public function testABadStatementIsNotCachedAndStillThrows(): void
    {
        $cache = new MemoryAstCache();
        $parser = new CachedParser(new Parser(), $cache);

        // Twice, because a cache that stored the failure would throw
        // something different the second time, or nothing at all.
        foreach ([1, 2] as $attempt) {
            try {
                $parser->parse('SELECT FROM');
                self::fail("expected a ParseError on attempt {$attempt}");
            } catch (ParseError $error) {
                self::assertStringContainsString(
                    'syntax error',
                    $error->getMessage(),
                );
            }
        }

        self::assertSame(0, $cache->count());
    }

    public function testTheMemoryCacheStaysWithinItsLimit(): void
    {
        $cache = new MemoryAstCache(limit: 3);
        $parser = new CachedParser(new Parser(), $cache);

        foreach (['a', 'b', 'c', 'd', 'e'] as $column) {
            $parser->parse("SELECT {$column} FROM t");
        }

        self::assertSame(3, $cache->count());

        // The statement just stored is always there. Which of the
        // earlier ones survived is deliberately not decided: eviction
        // is random so that an application cycling through more
        // statements than the cache holds cannot line up with the
        // eviction order and miss every single time.
        self::assertNotNull($cache->get('SELECT e FROM t'));
    }

    public function testEvictionDoesNotThrashOnACycleLongerThanTheCache(): void
    {
        // The pattern that defeats dropping the oldest: walk a working
        // set twice the size of the cache, round and round. In eviction
        // order every entry is dropped one step before it is wanted
        // again, and nothing is ever hit.
        $cache = new MemoryAstCache(limit: 50);
        $parser = new CachedParser(new Parser(), $cache);

        $statements = [];

        for ($i = 0; $i < 100; $i++) {
            $statements[] = "SELECT c{$i} FROM t";
        }

        $hits = 0;

        for ($lap = 0; $lap < 6; $lap++) {
            foreach ($statements as $sql) {
                if ($cache->get($sql) !== null) {
                    $hits++;
                }

                $parser->parse($sql);
            }
        }

        // Half the working set fits, so a policy with no pattern to
        // fall into keeps finding some of it. Dropping the oldest
        // scored exactly zero here.
        self::assertGreaterThan(50, $hits);
    }

    public function testCachesChainByWrappingTwice(): void
    {
        $near = new MemoryAstCache();
        $far = new MemoryAstCache();

        $parser = new CachedParser(new CachedParser(new Parser(), $far), $near);

        $parser->parse(self::SQL);

        // The near cache answers afterwards, and the far one was filled
        // on the way through.
        self::assertNotNull($near->get(self::SQL));
        self::assertNotNull($far->get(self::SQL));
    }

    public function testApcuIsOptionalAndSaysSoWhenMissing(): void
    {
        if (ApcuAstCache::isAvailable()) {
            self::assertInstanceOf(
                AstCacheInterface::class,
                new ApcuAstCache(),
            );

            return;
        }

        try {
            new ApcuAstCache();
            self::fail('expected a RuntimeException without APCu');
        } catch (\RuntimeException $error) {
            self::assertStringContainsString(
                'APCu is not available',
                $error->getMessage(),
            );
        }
    }

    public function testApcuRoundTripsAnAst(): void
    {
        if (!ApcuAstCache::isAvailable()) {
            self::markTestSkipped('ext-apcu is not enabled for CLI');
        }

        $cache = new ApcuAstCache(prefix: 'sqlite-parser-test');
        $cache->clear();

        $expected = new Parser()->parse(self::SQL);
        $cache->set(self::SQL, $expected);

        $actual = $cache->get(self::SQL);

        self::assertNotNull($actual);
        // Not the same objects — APCu rebuilds them — but the same AST.
        self::assertEquals($expected, $actual);
        self::assertSame($expected[0]->toQuery(), $actual[0]->toQuery());

        $cache->clear();
        self::assertNull($cache->get(self::SQL));
    }
}
