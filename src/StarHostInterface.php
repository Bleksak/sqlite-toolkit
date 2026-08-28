<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/**
 * A host whose expression position also accepts the select-list star
 * forms, "*" and "table.*". They are not expressions — the reference
 * grammar gives them their own select-list rules, which is why
 * neither takes an alias — so only a host that allows them sees them.
 *
 * @internal
 */
interface StarHostInterface extends ExpressionHostInterface
{
    /** The state after a bare "*" select-list item. */
    public function star(Token $star): StateInterface;

    /** The state after a "table.*" select-list item. */
    public function qualifiedStar(Token $table, Token $star): StateInterface;
}
