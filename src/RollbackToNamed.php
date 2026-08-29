<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\RollbackTo;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Token;

final class RollbackToNamed extends AbstractStatement
{
    public function __construct(
        public int $start,
        public int $end,
        public Name $name,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_SEMICOLON) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new RollbackTo(
            name: $this->name,
            start: $this->start,
            end: $this->end,
        );
    }
}
