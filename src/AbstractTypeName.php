<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/** @internal */
abstract class AbstractTypeName implements StateInterface
{
    public function __construct(
        public TypeNameHostInterface $host,
        public TypeNameContext $type,
    ) {}

    #[\Override]
    public function build(): AbstractAstNode
    {
        return $this->finished()->build();
    }

    final protected function endOfType(Token $token): StateInterface
    {
        return $this->finished()->next($token);
    }

    private function finished(): StateInterface
    {
        return $this->host->completeTypeName($this->type->toTypeName());
    }
}
