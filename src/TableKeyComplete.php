<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\ConflictPolicy;
use Bleksak\SqliteToolkit\Ast\PrimaryKeyTableConstraint;
use Bleksak\SqliteToolkit\Ast\SortItem;
use Bleksak\SqliteToolkit\Ast\TableConstraintInterface;
use Bleksak\SqliteToolkit\Ast\UniqueTableConstraint;
use Bleksak\SqliteToolkit\Lexer\Token;

final class TableKeyComplete implements
    StateInterface,
    ConflictClauseHostInterface
{
    /** @param list<SortItem> $columns */
    public function __construct(
        public CreateTableContext $body,
        public int $end,
        public int $constraintStart,
        public bool $primary,
        public array $columns,
        public bool $autoincrement,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        if ($kind === Token::KIND_ON) {
            return new ConflictClauseOn($this, $end);
        }

        return $this->settled(null, $this->end)->next(
            $kind,
            $text,
            $start,
            $end,
        );
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->settled(null, $this->end)->build();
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
