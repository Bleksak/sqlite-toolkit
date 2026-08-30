<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\When;

final readonly class CaseContext
{
    /** @param list<When> $whens */
    public function __construct(
        public int $start,
        public ?AbstractExpr $operand = null,
        public array $whens = [],
        public ?AbstractExpr $else = null,
    ) {}

    public function withOperand(AbstractExpr $operand): self
    {
        return new self($this->start, $operand, $this->whens, $this->else);
    }

    public function withWhen(When $when): self
    {
        return new self(
            $this->start,
            $this->operand,
            [...$this->whens, $when],
            $this->else,
        );
    }

    public function withElse(AbstractExpr $else): self
    {
        return new self($this->start, $this->operand, $this->whens, $else);
    }
}
