<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TableForeignTable implements StateInterface
{
    /** @param list<Name> $columns */
    public function __construct(
        public CreateTableContext $body,
        public int $end,
        public int $constraintStart,
        public array $columns,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        return new ReferencesStart(
            new TableReferencesHost(
                $this->body,
                $this->constraintStart,
                $this->columns,
            ),
            $this->end,
            $this->constraintStart,
        )->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
