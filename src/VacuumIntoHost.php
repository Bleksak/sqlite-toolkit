<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractExpr;
use Bleksak\SqliteToolkit\Ast\Name;

final readonly class VacuumIntoHost implements ExpressionHostInterface
{
    public function __construct(
        public int $start,
        public ?Name $db,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new VacuumInto($this->start, $expr->end, $this->db, $expr);
    }

    public static function begin(
        int $start,
        ?Name $db,
        int $end,
    ): ExpressionState {
        return ExpressionState::operand(
            new ExpressionStack(new self($start, $db)),
            $end,
        );
    }
}
