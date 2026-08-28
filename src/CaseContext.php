<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\When;

/**
 * A CASE expression as it is being assembled.
 *
 * @internal
 */
final readonly class CaseContext
{
    /** @param list<When> $whens */
    public function __construct(
        /** Offset of the CASE keyword. */
        public int $start,
        /** The operand of the "CASE operand WHEN …" form. */
        public ?AbstractExpr $operand = null,
        /** The WHEN … THEN … branches read so far. */
        public array $whens = [],
        /** The ELSE result. */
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
