<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\ForeignKeyTableConstraint;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A table-level FOREIGN KEY is complete; its deferrability
 * clause may follow. Unlike a column-level key, that clause is part
 * of this production.
 */
final class TableForeignComplete implements StateInterface
{
    /** @param list<Name> $columns */
    public function __construct(
        /** The body of the CREATE TABLE read so far. */
        public CreateTableContext $body,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Offset where the constraint starts. */
        public int $constraintStart,
        /** The constrained columns. */
        public array $columns,
        /** The REFERENCES clause. */
        public ForeignKeyContext $key,
        /** Whether the key is deferrable. */
        public bool $deferrable = false,
        /** Whether it is initially deferred. */
        public bool $initiallyDeferred = false,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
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

        return $this->settled()->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->settled()->build($temporaryAst);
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
