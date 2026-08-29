<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

/** @internal */
final readonly class FromParenHost implements FromListHostInterface
{
    /** @param list<FromTermContext> $terms */
    public function __construct(
        public FromListHostInterface $host,
        public array $terms,
        public ParameterNumbering $numbering,
        public ?JoinContext $join,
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
