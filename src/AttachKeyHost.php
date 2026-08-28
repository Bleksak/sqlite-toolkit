<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Name;

/**
 * Receives the KEY expression of an ATTACH.
 *
 * @internal
 */
final readonly class AttachKeyHost implements ExpressionHostInterface
{
    public function __construct(
        /** Offset of the ATTACH keyword. */
        public int $start,
        /** The file expression. */
        public AbstractExpr $filename,
        /** The schema name. */
        public Name $alias,
    ) {}

    #[\Override]
    public function complete(AbstractExpr $expr): StateInterface
    {
        return new AttachKey(
            $this->start,
            $expr->end,
            $this->filename,
            $this->alias,
            $expr,
        );
    }

    /** Begins the key expression, the KEY keyword consumed. */
    public static function begin(
        int $start,
        AbstractExpr $filename,
        Name $alias,
        int $end,
    ): ExpressionOperand {
        return new ExpressionOperand(
            new ExpressionStack(),
            new self($start, $filename, $alias),
            $end,
        );
    }
}
