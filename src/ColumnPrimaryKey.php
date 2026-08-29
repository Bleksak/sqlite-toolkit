<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\ConflictPolicy;
use Bleksak\SqliteParser\Ast\PrimaryKeyConstraint;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ColumnPrimaryKey implements
    StateInterface,
    ConflictClauseHostInterface
{
    public function __construct(
        public ColumnDefHostInterface $host,
        public ColumnDefContext $column,
        public int $end,
        public int $constraintStart,
        public bool $desc = false,
        public ?ConflictPolicy $policy = null,
        public bool $autoincrement = false,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        return match ($token->kind) {
            TokenKind::Asc => $this->with($token->end, desc: false),
            TokenKind::Desc => $this->with($token->end, desc: true),
            TokenKind::On => new ConflictClauseOn($this, $token->end),
            TokenKind::Autoincrement => $this->with(
                $token->end,
                autoincrement: true,
            ),
            default => $this->settled()->next($token),
        };
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->settled()->build();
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
