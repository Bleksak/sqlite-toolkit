<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\AddCheckAction;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api An added CHECK constraint is complete; its ON CONFLICT clause,
 * the trailing semicolon, or the end of input is expected.
 */
final class AlterCheckComplete extends AbstractStatement implements
    ConflictClauseHostInterface
{
    public function __construct(
        /** The ALTER TABLE read so far. */
        public AlterContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Offset where the action starts. */
        public int $actionStart,
        /** The constraint name, if CONSTRAINT gave one. */
        public ?Name $name,
        /** The check expression. */
        public AbstractExpr $expr,
        /** The ON CONFLICT policy, if one was given. */
        public ?ConflictPolicy $policy = null,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::On) {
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
            $this->actionStart,
            $this->name,
            $this->expr,
            $policy,
        );
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return $this->context->toAlterTable(
            new AddCheckAction(
                name: $this->name,
                expr: $this->expr,
                onConflict: $this->policy,
                start: $this->actionStart,
                end: $this->end,
            ),
            $this->end,
        );
    }
}
