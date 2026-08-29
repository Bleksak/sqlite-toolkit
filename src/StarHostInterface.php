<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
interface StarHostInterface extends ExpressionHostInterface
{
    public function star(Token $star): StateInterface;

    public function qualifiedStar(Token $table, Token $star): StateInterface;
}
