<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\ConflictPolicy;
use Bleksak\SqliteToolkit\Ast\PrimaryKeyConstraint;
use Bleksak\SqliteToolkit\Lexer\Token;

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
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        return match ($kind) {
            Token::KIND_ASC => $this->with($end, desc: false),
            Token::KIND_DESC => $this->with($end, desc: true),
            Token::KIND_ON => new ConflictClauseOn($this, $end),
            Token::KIND_AUTOINCREMENT => $this->with($end, autoincrement: true),
            default => $this->settled()->next($kind, $text, $start, $end),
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
