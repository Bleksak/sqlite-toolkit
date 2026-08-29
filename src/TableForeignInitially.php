<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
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
    public function next(Token $token): StateInterface
    {
        if (
            $token->kind !== TokenKind::Deferred
            && $token->kind !== TokenKind::Immediate
        ) {
            throw ParseError::unexpected($token);
        }

        return new TableForeignComplete(
            $this->body,
            $token->end,
            $this->constraintStart,
            $this->columns,
            $this->key,
            $this->deferrable,
            $token->kind === TokenKind::Deferred,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
