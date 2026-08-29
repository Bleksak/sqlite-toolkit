# SQLite parser dev tasks. List with `just`.

# Profile parsing with xdebug and print the hottest methods.
# Runs the workload twice — profiled, then clean — so the report can
# price xdebug's per-call overhead and take it back out.
# workload is a statement count for a script, or "corpus" for the short
# statements of the test corpus. Usage: just profile [workload] [rounds]
profile workload = "2000" rounds = "3":
    rm -rf .profile
    mkdir -p .profile
    php -d xdebug.mode=profile -d xdebug.output_dir=.profile -d memory_limit=2G tools/profile.php {{workload}} {{rounds}}
    php -d xdebug.mode=off tools/profile.php {{workload}} {{rounds}}
    php tools/profile_agg.php .profile

# Run the test suite.
test:
    vendor/bin/phpunit

# Run the benchmark (not a test). Usage: just bench [rounds]
# opcache on, because that is how PHP runs anywhere it is deployed and
# it is worth 7% here. The JIT is not: tracing and function mode both
# measured the same as opcache alone, this being allocation and hash
# lookups rather than the arithmetic a JIT can do anything with.
bench rounds = "15":
    php -d xdebug.mode=off -d opcache.enable_cli=1 tools/bench.php {{rounds}}

# Benchmark the caches, on the workload a cache can help: a small set of
# statements issued over and over, rather than the ten thousand distinct
# ones `just bench` parses. APCu is enabled here because it is off for the
# command line by default; install igbinary for the faster rows.
# Usage: just bench-apcu [shapes] [repeats]
bench-apcu shapes = "50" repeats = "200":
    php -d xdebug.mode=off -d opcache.enable_cli=1 -d apc.enable_cli=1 tools/bench_cache.php {{shapes}} {{repeats}}
