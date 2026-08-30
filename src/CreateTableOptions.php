<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\StatementInterface;
use Bleksak\SqliteToolkit\Lexer\Token;

final class CreateTableOptions extends AbstractStatement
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
        if ($kind === Token::KIND_SEMICOLON) {
            return $this->semicolon();
        }

        if ($kind === Token::KIND_COMMA) {
            return new CreateTableOption($this->body, $end);
        }

        if ($this->body->options !== []) {
            throw ParseError::unexpected($text, $start);
        }

        return new CreateTableOption($this->body, $this->end)->next(
            $kind,
            $text,
            $start,
            $end,
        );
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return $this->body->toCreateTable(
            $this->body->toColumnList($this->end),
            $this->end,
        );
    }
}
