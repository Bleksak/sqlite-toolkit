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
