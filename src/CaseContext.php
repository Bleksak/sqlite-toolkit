<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\When;

/** @internal */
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
