<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\PrimaryKeyConstraint;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A PRIMARY KEY column constraint has been consumed. ASC or
 * DESC, an ON CONFLICT clause and AUTOINCREMENT may follow, in that
 * order, so the constraint is only settled once a token arrives that
 * is none of them.
 */
final class ColumnPrimaryKey implements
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
        /** Whether DESC was given. */
        public bool $desc = false,
        /** The ON CONFLICT policy, if one was given. */
        public ?ConflictPolicy $policy = null,
        /** Whether AUTOINCREMENT was given. */
        public bool $autoincrement = false,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::Asc => $this->with($token->end, desc: false),
            TokenKind::Desc => $this->with($token->end, desc: true),
            TokenKind::On => new ConflictClauseOn($this, $token->end),
            TokenKind::Autoincrement => $this->with(
                $token->end,
                autoincrement: true,
            ),
            default => $this->settled()->next($token, $temporaryAst),
        };
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->settled()->build($temporaryAst);
    }

    #[\Override]
    public function completeConflictClause(
        ConflictPolicy $policy,
        int $end,
    ): StateInterface {
        return $this->with($end, policy: $policy);
    }

    private function with(
        int $end,
        ?bool $desc = null,
        ?ConflictPolicy $policy = null,
        bool $autoincrement = false,
    ): self {
        return new self(
            $this->host,
            $this->column,
            $end,
            $this->constraintStart,
            $desc ?? $this->desc,
            $policy ?? $this->policy,
            $autoincrement || $this->autoincrement,
        );
    }

    /** The state after this constraint is added to the column. */
    private function settled(): ColumnConstraints
    {
        $this->column->add(new PrimaryKeyConstraint(
            desc: $this->desc,
            onConflict: $this->policy,
            autoincrement: $this->autoincrement,
            start: $this->constraintStart,
            end: $this->end,
        ));

        return new ColumnConstraints($this->host, $this->column, $this->end);
    }
}
