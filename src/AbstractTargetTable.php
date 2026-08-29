<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
abstract class AbstractTargetTable implements StateInterface
{
    public function __construct(
        public TargetTableHostInterface $host,
        public TargetTableContext $target,
    ) {}

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->finished()->build();
    }

    final protected function endOfTarget(Token $token): StateInterface
    {
        return $this->finished()->next($token);
    }

    private function finished(): StateInterface
    {
        return $this->host->completeTargetTable($this->target);
    }
}
