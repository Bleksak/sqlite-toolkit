<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\PrimaryKeyTableConstraint;
use Bleksak\SqliteParser\Ast\SortItem;
use Bleksak\SqliteParser\Ast\TableConstraintInterface;
use Bleksak\SqliteParser\Ast\UniqueTableConstraint;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A PRIMARY KEY or UNIQUE table constraint is complete; its ON
 * CONFLICT clause may follow.
 */
final class TableKeyComplete implements
    StateInterface,
    ConflictClauseHostInterface
{
    /** @param list<SortItem> $columns */
    public function __construct(
        /** The body of the CREATE TABLE read so far. */
        public CreateTableContext $body,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Offset where the constraint starts. */
        public int $constraintStart,
        /** Whether this is a PRIMARY KEY rather than UNIQUE. */
        public bool $primary,
        /** The constrained columns. */
        public array $columns,
        /** Whether AUTOINCREMENT was given. */
        public bool $autoincrement,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::On) {
            return new ConflictClauseOn($this, $token->end);
        }

        return $this->settled(null, $this->end)->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->settled(null, $this->end)->build($temporaryAst);
    }

    #[\Override]
    public function completeConflictClause(
        ConflictPolicy $policy,
        int $end,
    ): StateInterface {
        return $this->settled($policy, $end);
    }

    private function settled(
        ?ConflictPolicy $policy,
        int $end,
    ): CreateTableEntry {
        TableConstraint::add($this->body, $this->constraint($policy, $end));

        return new CreateTableEntry($this->body, $end);
    }

    private function constraint(
        ?ConflictPolicy $policy,
        int $end,
    ): TableConstraintInterface {
        if ($this->primary) {
            return new PrimaryKeyTableConstraint(
                columns: $this->columns,
                autoincrement: $this->autoincrement,
                onConflict: $policy,
                start: $this->constraintStart,
                end: $end,
            );
        }

        return new UniqueTableConstraint(
            columns: $this->columns,
            onConflict: $policy,
            start: $this->constraintStart,
            end: $end,
        );
    }
}
