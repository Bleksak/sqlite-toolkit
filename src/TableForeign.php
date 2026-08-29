<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TableForeign implements StateInterface
{
    public function __construct(
        public CreateTableContext $body,
        public int $end,
        public int $constraintStart,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind !== TokenKind::Key) {
            throw ParseError::unexpected($token);
        }

        return new TableForeignColumns(
            $this->body,
            $token->end,
            $this->constraintStart,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
