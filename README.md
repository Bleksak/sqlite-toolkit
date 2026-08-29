# sqlite-parser

PHP parser for the [SQLite 3.54.0](https://sqlite.org/) grammar: lexing, a
hand-written recursive-descent parser, and a typed AST. The grammar contract
lives in [`docs/spec/`](docs/spec/).

## Benchmarks

Measured with [`tools/bench.php`](tools/bench.php). The comparison workload
is a generated script of 10,000 statements (CREATE TABLE, INSERT … ON
CONFLICT, CTE + window-function SELECT, CASE UPDATE, subquery DELETE, in
round-robin order), run against the same 8,000 pre-created tables each round.
Setup time (≈1.7 s) is excluded; all times are best-of-rounds.

| Workload (identical 10,000-statement script) | Time | Throughput |
|---|---|---|
| SQLite 3.53.4 — `prepare()` only (parse + compile, no execution, no AST) | 54 ms | 185k stmt/s |
| **This project — parse into a full AST** | **454 ms** | **21.5k stmt/s** |
| SQLite 3.53.4 — `exec()` (parse + compile + execute) | 1,113 ms | 9k stmt/s |

Peak memory: 184 MB; retained ASTs per 10,000-statement run: 61 MB.

Measured with opcache on, as PHP runs wherever it is deployed; without it
the parser row is 502 ms. The JIT makes no difference either way — tracing
and function mode both measure the same as opcache alone, this being
object allocation and hash lookups rather than the arithmetic a JIT has
anything to say about.

The parser row was re-measured after the parser became a state machine.
It is slower than the recursive-descent parser it replaced and uses less
memory. Of that time, about a quarter is lexing and three quarters the
state machine. The two SQLite rows are unchanged.

## Caching

Parsing the same SQL twice is waste, and applications do it constantly: an
application issues a small set of statements over and over. Wrap the parser
in a cache and it stops paying for the repeats.

```php
use Bleksak\SqliteParser\{CachedParser, MemoryAstCache, Parser};

$parser = new CachedParser(new Parser(), new MemoryAstCache());
```

`CachedParser` takes any `ParserInterface` and any `AstCacheInterface`, so
wrapping it twice chains two caches — an in-process one in front of a shared
one:

```php
use Bleksak\SqliteParser\ApcuAstCache;

$parser = new CachedParser(
    new CachedParser(new Parser(), new ApcuAstCache()),
    new MemoryAstCache(),
);
```

50 distinct statements parsed 200 times each — 10,000 parses, the same count
as the script benchmark above, but shaped like an application rather than a
migration:

| | Time | Speedup |
|---|---|---|
| No cache | 112.0 ms | 1.0x |
| `MemoryAstCache` | **0.9 ms** | **130x** |
| `ApcuAstCache` | 29.1 ms | 3.8x |
| `ApcuAstCache`, `apc.serializer=igbinary` | 21.7 ms | 5.2x |
| `MemoryAstCache` in front of `ApcuAstCache` | 1.0 ms | 115x |

Which to use depends on how long your processes live. In a worker that stays
up, `MemoryAstCache` is almost the whole win and needs nothing installed. In
request-per-process setups the in-memory cache starts empty every time, and
`ApcuAstCache` is what carries a parse across requests — the 3.8x column is
what a cold process gets, and it is the honest number for PHP-FPM.

`ext-apcu` is a suggestion, never a requirement: `ApcuAstCache` is the only
file that knows APCu exists, it refuses to construct without it rather than
pretending to cache, and `MemoryAstCache` needs no extension at all.

An APCu fetch costs exactly what deserializing the AST costs — the
shared-memory read does not show up beside it — which makes the serializer
the thing worth changing. With `ext-igbinary` installed and
`apc.serializer=igbinary` set, the large statement above deserializes in
8.7 us rather than 14.1, entries take 2,613 bytes rather than 7,929, and the
cache goes from 3.8x to 5.2x. Nothing in the library knows about it; it is a
php.ini line.

Caching is safe because every AST node is `readonly`. A hit hands back the
same nodes to every caller and nobody can change them underneath anyone else,
so there is nothing to copy. Statements that fail to parse are not cached: bad
SQL is bad every time, and re-throwing costs less than storing it.

`MemoryAstCache` is bounded — 500 statements by default, and the constructor
takes the number — because SQL with its values written into it never repeats
and would otherwise fill memory with statements seen once. At the limit it
drops a **random** entry rather than the oldest. Dropping the oldest reads
better and is worse: an application cycling through more statements than the
cache holds evicts each one just before it comes round again, so the hit rate
is not merely reduced but zero. Measured over 1,000 statements through a cache
of 500, dropping the oldest scored no hits at all where random eviction gets
about half. If your working set is known and larger than 500, raise the limit
rather than relying on that.

`just bench-apcu` runs these numbers, including the same statements
`just bench` parses, to show what a cache costs when it never hits.

### Environment

| | |
|---|---|
| CPU | AMD Ryzen 7 9850X3D (8 cores / 16 threads, up to 5.65 GHz) |
| Motherboard | ASUSTeK ProArt X870E-CREATOR WIFI |
| RAM | 64 GB |
| OS | CachyOS Linux |
| Kernel | 7.2.0-1-cachyos (#1 SMP PREEMPT_DYNAMIC, built 2026-08-20) |
| PHP | 8.5.6 (ZTS) |
| SQLite | 3.53.4 (PHP-bundled, used by both SQLite rows) |
