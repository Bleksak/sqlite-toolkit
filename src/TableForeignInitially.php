<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

final class TableForeignInitially implements StateInterface
{
    /** @param list<Name> $columns */
    public function __construct(
        public CreateTableContext $body,
        public int $end,
        public int $constraintStart,
        public array $columns,
        public ForeignKeyContext $key,
        public bool $deferrable,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind !== Token::KIND_DEFERRED && $kind !== Token::KIND_IMMEDIATE) {
            throw ParseError::unexpected($text, $start);
        }

        return new TableForeignComplete(
            $this->body,
            $end,
            $this->constraintStart,
            $this->columns,
            $this->key,
            $this->deferrable,
            $kind === Token::KIND_DEFERRED,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
