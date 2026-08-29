<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
interface StateInterface
{
    /** @throws ParseError */
    public function next(Token $token): StateInterface;

    /** @throws ParseError */
    public function build(): AbstractAstNode;
}
