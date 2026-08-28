<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\SetItem;

/**
 * Receives the value of one set item.
 *
 * @internal
 */
final readonly class SetListValueHost implements ExpressionHostInterface
{
    /**
     * @param list<SetItem> $sets
     * @param list<Name> $columns
     */
    public function __construct(
        /** Where the finished list goes. */
        public SetListHostInterface $host,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** The items completed before this one. */
        public array $sets,
        /** Offset where this item starts. */
        public int $itemStart,
        /** The columns being assigned. */
        public array $columns,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new SetListItem($this->host, $this->numbering, $expr->end, [
            ...$this->sets,
            new SetItem(
                columns: $this->columns,
                value: $expr,
                start: $this->itemStart,
                end: $expr->end,
            ),
        ]);
    }

    /**
     * Begins the value, the "=" consumed.
     *
     * @param list<SetItem> $sets
     * @param list<Name> $columns
     */
    public static function begin(
        SetListHostInterface $host,
        ParameterNumbering $numbering,
        array $sets,
        int $itemStart,
        array $columns,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack($numbering),
            new self($host, $numbering, $sets, $itemStart, $columns),
            $end,
        );
    }
}
