<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\StatementInterface;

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
