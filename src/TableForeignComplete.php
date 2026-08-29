<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\ForeignKeyTableConstraint;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class TableForeignComplete implements StateInterface
{
    /** @param list<Name> $columns */
    public function __construct(
        public CreateTableContext $body,
        public int $end,
        public int $constraintStart,
        public array $columns,
        public ForeignKeyContext $key,
        public bool $deferrable = false,
        public bool $initiallyDeferred = false,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::Deferrable) {
            return new self(
                $this->body,
                $token->end,
                $this->constraintStart,
                $this->columns,
                $this->key,
                true,
                $this->initiallyDeferred,
            );
        }

        if ($token->kind === TokenKind::Initially) {
            return new TableForeignInitially(
                $this->body,
                $token->end,
                $this->constraintStart,
                $this->columns,
                $this->key,
                $this->deferrable,
            );
        }

        return $this->settled()->next($token);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->settled()->build();
    }

    private function settled(): CreateTableEntry
    {
        TableConstraint::add(
            $this->body,
            new ForeignKeyTableConstraint(
                columns: $this->columns,
                table: $this->key->table,
                db: $this->key->db,
                refColumns: $this->key->refColumns,
                match: $this->key->match,
                onDelete: $this->key->onDelete,
                onUpdate: $this->key->onUpdate,
                deferrable: $this->deferrable,
                initiallyDeferred: $this->initiallyDeferred,
                start: $this->constraintStart,
                end: $this->end,
            ),
        );

        return new CreateTableEntry($this->body, $this->end);
    }
}
