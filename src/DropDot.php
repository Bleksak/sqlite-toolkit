<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\DropKind;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The dot of a database-qualified DROP has been consumed; the
 * object name is expected.
 */
final class DropDot implements StateInterface
{
    public function __construct(
        /** Offset of the first keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
        /** What is being dropped. */
        public DropKind $kind,
        /** Whether IF EXISTS was given. */
        public bool $ifExists,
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

        return new DropNamed(
            $this->start,
            $token->end,
            $this->kind,
            $this->ifExists,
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
