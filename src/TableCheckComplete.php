<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\CheckTableConstraint;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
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
    public function next(Token $token): StateInterface
    {
        if ($token->kind === TokenKind::On) {
            return new ConflictClauseOn($this, $token->end);
        }

        return $this->settled(null, $this->end)->next($token);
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
