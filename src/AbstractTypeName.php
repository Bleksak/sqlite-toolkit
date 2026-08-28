<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * A state inside a declared type. The type ends at the first token
 * that cannot continue it, which the host's state then consumes —
 * a declared type has no terminator of its own.
 *
 * @internal
 */
abstract class AbstractTypeName implements StateInterface
{
    public function __construct(
        /** Where the finished type goes. */
        public TypeNameHostInterface $host,
        /** The type read so far. */
        public TypeNameContext $type,
    ) {}

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        return $this->finished()->build($temporaryAst);
    }

    /** The state after $token, which is not part of the type. */
    final protected function endOfType(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return $this->finished()->next($token, $temporaryAst);
    }

    private function finished(): StateInterface
    {
        return $this->host->completeTypeName($this->type->toTypeName());
    }
}
