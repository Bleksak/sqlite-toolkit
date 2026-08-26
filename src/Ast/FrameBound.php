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
