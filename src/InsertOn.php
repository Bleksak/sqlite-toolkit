<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The ON of an upsert clause has been consumed; CONFLICT is
 * expected. An ON after a join belongs to the join, so this state is
 * reached only at the top level of the INSERT.
 */
final class InsertOn implements StateInterface
{
    public function __construct(
        /** The clauses of the INSERT read so far. */
        public InsertContext $context,
        /** Offset of the ON keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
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

        return new InsertOnConflict(
            $this->context,
            new UpsertContext($this->start),
            $token->end,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
