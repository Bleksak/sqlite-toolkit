<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\TypeName;

/** @internal */
final readonly class ExpressionCastTypeHost implements TypeNameHostInterface
{
    public function __construct(
        public ExpressionStack $stack,
        public ExpressionHostInterface $host,
        public int $start,
        public AbstractExpr $expr,
    ) {}

    #[\Override]
    public function completeTypeName(TypeName $type): StateInterface
    {
        return new ExpressionCastType(
            $this->stack,
            $this->host,
            $this->start,
            $this->expr,
            $type,
        );
    }
}
