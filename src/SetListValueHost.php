<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Name;
use Bleksak\SqliteToolkit\Ast\SetItem;

final readonly class SetListValueHost implements ExpressionHostInterface
{
    /**
     * @param list<SetItem> $sets
     * @param list<Name> $columns
     */
    public function __construct(
        public SetListHostInterface $host,
        public ParameterNumbering $numbering,
        public array $sets,
        public int $itemStart,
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
    ): ExpressionState {
        return ExpressionState::operand(
            new ExpressionStack(
                new self($host, $numbering, $sets, $itemStart, $columns),
                $numbering,
            ),
            $end,
        );
    }
}
