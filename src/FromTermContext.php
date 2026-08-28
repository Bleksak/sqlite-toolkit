<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * A from-term of the FROM clause as it is being assembled: the
 * table-name token, the optional database-name token, the optional
 * alias token, and the comma token that joined this term when it is
 * not the first one.
 *
 * @internal
 */
final class FromTermContext
{
    public function __construct(
        /** The table-name token. */
        public Token $table,
        /** The database-name token, if the table is qualified. */
        public ?Token $db = null,
        /** The alias token, if an alias was consumed. */
        public ?Token $alias = null,
        /** The comma token joining this term, if it is not first. */
        public ?Token $joinToken = null,
    ) {}
}
