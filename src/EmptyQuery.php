<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * @api The starting state: no tokens have been seen yet (empty
 * query). The build result of a parse that ends here is nothing.
 */
final class EmptyQuery implements StateInterface {}
