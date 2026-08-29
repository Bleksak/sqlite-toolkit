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

# Run the benchmark (not a test). opcache on, because that is how PHP
# runs anywhere it is deployed and it is worth 7% here. Nothing else on,
# so the number is the library's and not the configuration's — see
# bench-tuned for what a server set up for this gets.
# Usage: just bench [rounds]
bench rounds = "15":
    php -d xdebug.mode=off -d opcache.enable_cli=1 tools/bench.php {{rounds}}

# The same benchmark under the settings a long-running process can have:
# the tracing JIT, and the parser preloaded so the optimiser can resolve
# one class's constants while compiling another. Worth 14% and 10% on
# their own and a third together, which is 329 ms to 219 ms here. Both want a
# process that serves more than one thing: preloading costs about 17 ms
# of startup that a one-shot script never gets back, and compiling on
# the first call rather than the hundred and twenty-eighth is 3% here
# but is work a short-lived process would not get back either.
# Usage: just bench-tuned [rounds]
bench-tuned rounds = "15":
    php -d xdebug.mode=off -d opcache.enable_cli=1 \
        -d opcache.jit_buffer_size=256M -d opcache.jit=tracing \
        -d opcache.jit_hot_func=1 -d opcache.jit_hot_loop=1 \
        -d opcache.preload=tools/preload.php \
        tools/bench.php {{rounds}}

