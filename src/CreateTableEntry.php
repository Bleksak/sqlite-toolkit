<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Lexer\Token;

final class CreateTableEntry implements StateInterface
{
    public function __construct(
        public CreateTableContext $body,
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
            return new CreateTableColumns($this->body, $end);
        }

        if ($kind !== Token::KIND_RIGHT_PAREN) {
            return new CreateTableColumns($this->body, $this->end)->next(
                $kind,
                $text,
                $start,
                $end,
            );
        }

        return new CreateTableOptions($this->body, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
