<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class BareExpressionComplete implements StateInterface
{
    public function __construct(
        public AbstractExpr $expr,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        throw ParseError::unexpected($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->expr;
    }
}
