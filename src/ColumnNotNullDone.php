<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\NotNullConstraint;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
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
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::On) {
            return new ConflictClauseOn($this, $token->end);
        }

        $this->column->add($this->constraint(null, $this->end));

        return new ColumnConstraints(
            $this->host,
            $this->column,
            $this->end,
        )->next($token);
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
