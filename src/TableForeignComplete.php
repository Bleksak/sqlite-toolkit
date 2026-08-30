<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\ForeignKeyTableConstraint;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Lexer\Token;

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
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_DEFERRABLE) {
            return new self(
                $this->body,
                $end,
                $this->constraintStart,
                $this->columns,
                $this->key,
                true,
                $this->initiallyDeferred,
            );
        }

        if ($kind === Token::KIND_INITIALLY) {
            return new TableForeignInitially(
                $this->body,
                $end,
                $this->constraintStart,
                $this->columns,
                $this->key,
                $this->deferrable,
            );
        }

        return $this->settled()->next($kind, $text, $start, $end);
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
