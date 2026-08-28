<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;

/**
 * A state in which the statement is already complete: the input may
 * end here, and the only token that may follow is the trailing
 * semicolon.
 *
 * @internal
 */
abstract class AbstractStatement implements StateInterface
{
    #[\Override]
    final public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->statement();
    }

    /** The statement as read so far. */
    abstract public function statement(): AbstractAstNode&StatementInterface;

    /** The state after the trailing semicolon. */
    final protected function semicolon(): StatementSemicolon
    {
        return new StatementSemicolon($this->statement());
    }
}
