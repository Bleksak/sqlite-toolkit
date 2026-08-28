<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/**
 * Receives the join inside a parenthesized from-term.
 *
 * @internal
 */
final readonly class FromParenHost implements FromListHostInterface
{
    /** @param list<FromTermContext> $terms */
    public function __construct(
        /** Where the enclosing list goes. */
        public FromListHostInterface $host,
        /** The terms completed before this parenthesis. */
        public array $terms,
        /** Numbers the bound parameters of the statement. */
        public ParameterNumbering $numbering,
        /** The join that attaches this term; null for the first. */
        public ?JoinContext $join,
        /** Offset of the opening parenthesis. */
        public int $start,
    ) {}

    #[\Override]
    public function completeFromList(array $terms): StateInterface
    {
        return new FromParenClose(
            $this->host,
            $this->terms,
            $this->numbering,
            $this->join,
            $this->start,
            $terms,
        );
    }
}
