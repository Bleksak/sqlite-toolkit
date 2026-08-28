<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\IsMode;

final readonly class IsExpr extends AbstractExpr
{
    public function __construct(
        public AbstractExpr $left,
        /** null for the ISNULL / NOTNULL / IS [NOT] NULL forms */
        public ?AbstractExpr $right,
        public IsMode $mode,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    public static function create(
        string|int|float|AbstractExpr $left,
        IsMode $mode,
        string|int|float|AbstractExpr|null $right = null,
    ): self {
        return new self(
            left: Coerce::expr($left),
            mode: $mode,
            right: Coerce::exprOrNull($right),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function precedence(): Precedence
    {
        return Precedence::Equality;
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return match ($this->mode) {
            IsMode::Is => \implode(' ', \array_filter(
                [
                    $this->operand($this->left, $indent),
                    $this->part('IS', $indent),
                    $this->right === null
                        ? ''
                        : $this->operand($this->right, $indent, right: true),
                ],
                static fn(string $p): bool => $p !== '',
            )),
            IsMode::IsNot => \implode(' ', \array_filter(
                [
                    $this->operand($this->left, $indent),
                    $this->part('IS NOT', $indent),
                    $this->right === null
                        ? ''
                        : $this->operand($this->right, $indent, right: true),
                ],
                static fn(string $p): bool => $p !== '',
            )),
            IsMode::IsNull => \implode(' ', \array_filter(
                [
                    $this->operand($this->left, $indent),
                    $this->part('IS NULL', $indent),
                ],
                static fn(string $p): bool => $p !== '',
            )),
            IsMode::NotNull => \implode(' ', \array_filter(
                [
                    $this->operand($this->left, $indent),
                    $this->part('IS NOT NULL', $indent),
                ],
                static fn(string $p): bool => $p !== '',
            )),
        };
    }
}
