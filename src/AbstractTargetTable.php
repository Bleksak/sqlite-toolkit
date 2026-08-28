<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * A state in which the target table is complete enough to end: the
 * parts still allowed differ per state — the order is alias, then
 * index hint — but a token belonging to the rest of the statement
 * ends it everywhere.
 *
 * @internal
 */
abstract class AbstractTargetTable implements StateInterface
{
    public function __construct(
        /** Where the finished target goes. */
        public TargetTableHostInterface $host,
        /** The target read so far. */
        public TargetTableContext $target,
    ) {}

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->finished()->build($temporaryAst);
    }

    /** The state after $token, which is not part of the target. */
    final protected function endOfTarget(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return $this->finished()->next($token, $temporaryAst);
    }

    private function finished(): StateInterface
    {
        return $this->host->completeTargetTable($this->target);
    }
}
