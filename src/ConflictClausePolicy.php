<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @api */
final class ConflictClausePolicy implements StateInterface
{
    public function __construct(
        public ConflictClauseHostInterface $host,
        public int $end,
    ) {}

    #[\Override]
    public function next(Token $token): StateInterface
    {
        $policy = ConflictPolicyWord::of($token);

        if ($policy === null) {
            throw ParseError::unexpected($token);
        }

        return $this->host->completeConflictClause($policy, $token->end);
    }

    #[\Override]
    public function build(): AbstractAstNode
    {
        throw ParseError::incomplete($this->end);
    }
}
