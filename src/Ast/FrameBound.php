<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser\Ast;

use Bleksak\SqliteParser\Ast\Enum\FrameBoundKind;

final readonly class FrameBound extends AbstractAstNode
{
    public function __construct(
        public FrameBoundKind $kind,
        public ?AbstractExpr $expr,
        int $start,
        int $end,
    ) {
        parent::__construct($start, $end);
    }

    public static function create(
        string|FrameBoundKind $kind,
        string|int|float|AbstractExpr|null $expr = null,
    ): self {
        return new self(
            kind: Coerce::enum($kind, FrameBoundKind::class),
            expr: Coerce::exprOrNull($expr),
            start: 0,
            end: 0,
        );
    }

    #[\Override]
    public function toQuery(string $indent = '    '): string
    {
        return match ($this->kind) {
            FrameBoundKind::CurrentRow => 'CURRENT ROW',
            FrameBoundKind::UnboundedPreceding => 'UNBOUNDED PRECEDING',
            FrameBoundKind::UnboundedFollowing => 'UNBOUNDED FOLLOWING',
            FrameBoundKind::ExprPreceding => $this->part($this->expr, $indent)
                . ' PRECEDING',
            FrameBoundKind::ExprFollowing => $this->part($this->expr, $indent)
                . ' FOLLOWING',
        };
    }
}
