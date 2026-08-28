<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Name;

/**
 * Receives the INTO target of a VACUUM.
 *
 * @internal
 */
final readonly class VacuumIntoHost implements ExpressionHostInterface
{
    public function __construct(
        /** Offset of the VACUUM keyword. */
        public int $start,
        /** The database name, if one was given. */
        public ?Name $db,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new VacuumInto($this->start, $expr->end, $this->db, $expr);
    }

    /** Begins the INTO target, the INTO keyword consumed. */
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
