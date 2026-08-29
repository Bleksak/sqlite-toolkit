<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class EmptyQuery implements StateInterface
{
    #[\Override]
    public function next(Token $token): StateInterface
    {
        return (
            StatementStart::of($token) ?? BareExpressionHost::begin()->next(
                $token,
            )
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete(0);
    }
}
