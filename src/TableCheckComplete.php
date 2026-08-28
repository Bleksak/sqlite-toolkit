<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\CheckTableConstraint;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A table CHECK constraint is complete; its ON CONFLICT clause
 * may follow.
 */
final class TableCheckComplete implements
    StateInterface,
    ConflictClauseHostInterface
{
    public function __construct(
        /** The body of the CREATE TABLE read so far. */
        public CreateTableContext $body,
        /** Offset just after the last consumed token. */
        public int $end,
        /** Offset where the constraint starts. */
        public int $constraintStart,
        /** The check expression. */
        public AbstractExpr $expr,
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
