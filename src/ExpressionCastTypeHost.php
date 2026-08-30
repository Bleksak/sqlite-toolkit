<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\TypeName;

final readonly class ExpressionCastTypeHost implements TypeNameHostInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public int $start,
        public AbstractExpr $expr,
    ) {}

    #[\Override]
    public function completeTypeName(TypeName $type): StateInterface
    {
        return new ExpressionCastType(
            $this->stack,
            $this->start,
            $this->expr,
            $type,
        );
    }
}
