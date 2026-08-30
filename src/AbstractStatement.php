<?php

declare(strict_types=1);

namespace Bleksak\SqliteToolkit;

use Bleksak\SqliteToolkit\Ast\AbstractAstNode;
use Bleksak\SqliteToolkit\Ast\StatementInterface;

/** @internal */
abstract class AbstractStatement implements StateInterface
{
    #[\Override]
    final public function build(): AbstractAstNode
    {
        return $this->statement();
    }

    abstract public function statement(): AbstractAstNode&StatementInterface;

    final protected function semicolon(): StatementSemicolon
    {
        return new StatementSemicolon($this->statement());
    }
}
