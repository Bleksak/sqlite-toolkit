<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\ConflictPolicy;
use Bleksak\SqliteToolkit\Ast\NotNullConstraint;
use Bleksak\SqliteToolkit\Lexer\Token;

final class ColumnNotNullDone implements
    StateInterface,
    ConflictClauseHostInterface
{
    public function __construct(
        public ColumnDefHostInterface $host,
        public ColumnDefContext $column,
        public int $end,
        public int $constraintStart,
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

        $this->column->add($this->constraint(null, $this->end));

        return new ColumnConstraints(
            $this->host,
            $this->column,
            $this->end,
        )->next($kind, $text, $start, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        $this->column->add($this->constraint(null, $this->end));

        return $this->host
            ->completeColumnDef($this->column, $this->end)
            ->build();
    }

    #[\Override]
    public function completeConflictClause(
        ConflictPolicy $policy,
        int $end,
    ): StateInterface {
        $this->column->add($this->constraint($policy, $end));

        return new ColumnConstraints($this->host, $this->column, $end);
    }

    private function constraint(
        ?ConflictPolicy $policy,
        int $end,
    ): NotNullConstraint {
        return new NotNullConstraint(
            onConflict: $policy,
            start: $this->constraintStart,
            end: $end,
        );
    }
}
