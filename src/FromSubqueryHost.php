<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\Select;

/** @internal */
final readonly class FromSubqueryHost implements SelectHostInterface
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
