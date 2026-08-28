<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AlterColumnNullAction;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api An ALTER COLUMN … NOT NULL is complete; SET NOT NULL may take
 * an ON CONFLICT clause.
 */
final class AlterColumnNullComplete extends AbstractStatement implements
    ConflictClauseHostInterface
{
    public function __construct(
        /** The ALTER TABLE read so far. */
        public AlterContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The column name. */
        public Name $column,
        /** Whether this is SET NOT NULL rather than DROP. */
        public bool $notNull,
        /** The ON CONFLICT policy, if one was given. */
        public ?ConflictPolicy $policy = null,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::On && $this->notNull) {
            return new ConflictClauseOn($this, $token->end);
        }

        if ($token->kind !== TokenKind::Semicolon) {
            throw StateMachine::unexpected($token);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function completeConflictClause(
        ConflictPolicy $policy,
        int $end,
    ): StateInterface {
        return new self(
            $this->context,
            $end,
            $this->column,
            $this->notNull,
            $policy,
        );
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return $this->context->toAlterTable(
            new AlterColumnNullAction(
                column: $this->column,
                notNull: $this->notNull,
                onConflict: $this->policy,
                start: $this->column->start,
                end: $this->end,
            ),
            $this->end,
        );
    }
}
