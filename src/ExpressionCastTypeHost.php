<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\TypeName;

/**
 * Receives the target type of a CAST.
 *
 * @internal
 */
final readonly class ExpressionCastTypeHost implements TypeNameHostInterface
{
    public function __construct(
        /** The stacks of the expression the CAST is part of. */
        public ExpressionStack $stack,
        /** Where that finished expression goes. */
        public ExpressionHostInterface $host,
        /** Offset of the CAST keyword. */
        public int $start,
        /** The expression being cast. */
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
