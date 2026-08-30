<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class InsertColumn implements StateInterface
{
    public function __construct(
        public InsertContext $context,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_COMMA) {
            return new InsertColumns($this->context, $end);
        }

        if ($kind !== Token::KIND_RIGHT_PAREN) {
            throw ParseError::unexpected($text, $start);
        }

        return new InsertColumnsClosed($this->context, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
