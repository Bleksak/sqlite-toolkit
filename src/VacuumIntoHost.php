<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Name;

/** @internal */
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
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack(),
            new self($start, $db),
            $end,
        );
    }
}
