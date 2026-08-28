<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Select;

/**
 * Receives the select of an EXISTS.
 *
 * @internal
 */
final readonly class ExpressionExistsHost implements SelectHostInterface
{
    public function __construct(
        /** The stacks of the expression the EXISTS is part of. */
        public ExpressionStack $stack,
        /** Where that finished expression goes. */
        public ExpressionHostInterface $host,
        /** Offset of the EXISTS keyword. */
        public int $start,
    ) {}

    #[\Override]
    public function completeSelect(Select $select): StateInterface
    {
        return new ExpressionExistsClose(
            $this->stack,
            $this->host,
            $this->start,
            $select,
        );
    }
}
