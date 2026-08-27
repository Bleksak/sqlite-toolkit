# SQLite parser dev tasks. List with `just`.

# Profile parsing with xdebug and print the hottest functions.
# Usage: just profile [rounds]
profile rounds = "20":
    rm -rf .profile
    mkdir -p .profile
    php -d xdebug.mode=profile -d xdebug.output_dir=.profile -d memory_limit=2G tools/profile.php {{rounds}}
    php tools/profile_agg.php .profile

# Run the test suite.
test:
    vendor/bin/phpunit

# Run the benchmark (not a test). Usage: just bench [rounds]
bench rounds = "15":
    php -d xdebug.mode=off tools/bench.php {{rounds}}
