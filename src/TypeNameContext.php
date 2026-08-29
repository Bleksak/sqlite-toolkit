<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\TypeName;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
final readonly class TypeNameContext
{
    /** @param list<Token> $words */
    public function __construct(
        public int $start,
        public array $words = [],
        public int $end = 0,
        public ?int $precision = null,
        public ?int $scale = null,
    ) {}

    public function withWord(Token $word): self
    {
        return new self(
            $this->words === [] ? $word->start : $this->start,
            [...$this->words, $word],
            $word->end,
            $this->precision,
            $this->scale,
        );
    }

    public function withNumber(int $value, int $end): self
    {
        return new self(
            $this->start,
            $this->words,
            $end,
            $this->precision ?? $value,
            $this->precision === null ? $this->scale : $value,
        );
    }

    public function withEnd(int $end): self
    {
        return new self(
            $this->start,
            $this->words,
            $end,
            $this->precision,
            $this->scale,
        );
    }

    public function toTypeName(): TypeName
    {
        $words = [];

        foreach ($this->words as $word) {
            $words[] = $word->text;
        }

        $raw = \implode(' ', $words);

        if ($this->precision !== null) {
            $raw .= '(' . $this->precision;
            $raw .= $this->scale === null ? ')' : ', ' . $this->scale . ')';
        }

        return new TypeName(
            raw: $raw,
            precision: $this->precision,
            scale: $this->scale,
            start: $this->start,
            end: $this->end,
        );
    }
}
