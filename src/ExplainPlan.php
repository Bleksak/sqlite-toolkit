<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ExplainPlan implements StateInterface
{
    public function __construct(
        public int $start,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        $statement = StatementStart::of($token);

        if ($statement === null) {
            throw ParseError::unexpected($token);
        }

        return new ExplainStatement($this->start, true, $statement);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
