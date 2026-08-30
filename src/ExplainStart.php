<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ExplainStart implements StateInterface
{
    public function __construct(
        public int $start,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_QUERY) {
            return new ExplainQuery($this->start, $end);
        }

        $statement = StatementStart::of($kind, $text, $start, $end);

        if ($statement === null) {
            throw ParseError::unexpected($text, $start);
        }

        return new ExplainStatement($this->start, false, $statement);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
