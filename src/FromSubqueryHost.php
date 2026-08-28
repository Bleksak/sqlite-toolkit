<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Select;

/**
 * Receives the select of a subquery in FROM.
 *
 * @internal
 */
final readonly class FromSubqueryHost implements SelectHostInterface
{
    /** @param list<FromTermContext> $terms */
    public function __construct(
        /** Where the finished list goes. */
        public FromListHostInterface $host,
        /** The terms completed so far. */
        public array $terms,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** The join that attaches this term; null for the first. */
        public ?JoinContext $join,
        /** Offset of the opening parenthesis. */
        public int $start,
    ) {}

    #[\Override]
    public function completeSelect(Select $select): StateInterface
    {
        return new FromSubqueryClose(
            $this->host,
            $this->terms,
            $this->numbering,
            $this->join,
            $this->start,
            $select,
        );
    }
}
