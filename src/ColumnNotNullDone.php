<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\NotNullConstraint;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A NOT NULL constraint has been consumed; its ON CONFLICT clause
 * may follow.
 */
final class ColumnNotNullDone implements
    StateInterface,
    ConflictClauseHostInterface
{
    public function __construct(
        /** Where the finished column goes. */
        public ColumnDefHostInterface $host,
        /** The column being read. */
        public ColumnDefContext $column,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Offset where this constraint starts. */
        public int $constraintStart,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::On) {
            return new ConflictClauseOn($this, $token->end);
        }

        $this->column->add($this->constraint(null, $this->end));

        return new ColumnConstraints(
            $this->host,
            $this->column,
            $this->end,
        )->next($token, $temporaryAst);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        $this->column->add($this->constraint(null, $this->end));

        return $this->host
            ->completeColumnDef($this->column, $this->end)
            ->build($temporaryAst);
    }

    #[\Override]
    public function completeConflictClause(
        ConflictPolicy $policy,
        int $end,
    ): StateInterface {
        $this->column->add($this->constraint($policy, $end));

        return new ColumnConstraints($this->host, $this->column, $end);
    }

    /** The constraint this state has read. */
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
