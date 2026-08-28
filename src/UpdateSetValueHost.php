<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SetItem;

/**
 * Receives the value of a set item.
 *
 * @internal
 */
final readonly class UpdateSetValueHost implements ExpressionHostInterface
{
    /** @param list<Name> $columns */
    public function __construct(
        /** The clauses of the UPDATE read so far. */
        public UpdateContext $context,
        /** Offset where the set item starts. */
        public int $itemStart,
        /** The columns being assigned. */
        public array $columns,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        $this->context->sets[] = new SetItem(
            columns: $this->columns,
            value: $expr,
            start: $this->itemStart,
            end: $expr->end,
        );

        return new UpdateSetItem($this->context, $expr->end);
    }

    /**
     * Begins the value, the "=" consumed.
     *
     * @param list<Name> $columns
     */
    public static function begin(
        UpdateContext $context,
        int $itemStart,
        array $columns,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack($context->numbering),
            new self($context, $itemStart, $columns),
            $end,
        );
    }
}
