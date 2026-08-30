<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\CheckTableConstraint;
use Bleksak\SqliteToolkit\Ast\ConflictPolicy;
use Bleksak\SqliteToolkit\Lexer\Token;

final class TableCheckComplete implements
    StateInterface,
    ConflictClauseHostInterface
{
    public function __construct(
        public CreateTableContext $body,
        public int $end,
        public int $constraintStart,
        public AbstractExpr $expr,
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
        TableConstraint::add(
            $this->body,
            new CheckTableConstraint(
                expr: $this->expr,
                onConflict: $policy,
                start: $this->constraintStart,
                end: $end,
            ),
        );

        return new CreateTableEntry($this->body, $end);
    }
}
