<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The target table of a data statement is expected.
 */
final class TargetTableStart implements StateInterface
{
    public function __construct(
        /** Where the finished target goes. */
        public TargetTableHostInterface $host,
        /** Offset just after the keyword before the table. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new TargetTableNamed(
            $this->host,
            new TargetTableContext(ExpressionPath::name($token), $token->end),
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
