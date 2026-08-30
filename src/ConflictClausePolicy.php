<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;

final class ConflictClausePolicy implements StateInterface
{
    public function __construct(
        public ConflictClauseHostInterface $host,
        public int $end,
    ) {}

    #[\Override]
    public function next(
        int $kind,
        string $text,
        int $start,
        int $end,
    ): StateInterface {
        $policy = ConflictPolicyWord::of($kind, $text, $start, $end);

        if ($policy === null) {
            throw ParseError::unexpected($text, $start);
        }

        return $this->host->completeConflictClause($policy, $end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
