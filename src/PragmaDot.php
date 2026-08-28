<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The dot of a database-qualified PRAGMA has been consumed; the
 * pragma name is expected.
 */
final class PragmaDot implements StateInterface
{
    public function __construct(
        /** Offset of the PRAGMA keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The database name. */
        public Name $db,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new PragmaNamed(
            $this->start,
            $token->end,
            ExpressionPath::name($token),
            $this->db,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
