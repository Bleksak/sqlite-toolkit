<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The AS of a target table alias has been consumed; the alias is
 * expected.
 */
final class TargetTableAs implements StateInterface
{
    public function __construct(
        /** Where the finished target goes. */
        public TargetTableHostInterface $host,
        /** The target read so far. */
        public TargetTableContext $target,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new TargetTableAliased(
            $this->host,
            $this->target->withAlias(ExpressionPath::name($token)),
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->target->end);
    }
}
