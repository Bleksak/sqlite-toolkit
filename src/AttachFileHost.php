<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;

/**
 * Receives the file expression of an ATTACH.
 *
 * @internal
 */
final readonly class AttachFileHost implements ExpressionHostInterface
{
    public function __construct(
        /** Offset of the ATTACH keyword. */
        public int $start,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new AttachFile($this->start, $expr->end, $expr);
    }

    /** Begins the file expression. */
    public static function begin(int $start, int $end): ExpressionOperand
    {
        return new ExpressionOperand(
            new ExpressionStack(),
            new self($start),
            $end,
        );
    }
}
