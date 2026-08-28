<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The ON of an ON CONFLICT clause has been consumed; CONFLICT is
 * expected.
 */
final class ConflictClauseOn implements StateInterface
{
    public function __construct(
        /** Where the finished clause goes. */
        public ConflictClauseHostInterface $host,
        /** Offset just after ON. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Conflict) {
            throw StateMachine::unexpected($token);
        }

        return new ConflictClausePolicy($this->host, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
