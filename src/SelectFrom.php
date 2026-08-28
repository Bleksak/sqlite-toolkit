<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, select-list items, and FROM have been consumed; the
 * from-term (table name, possibly database-qualified) is expected.
 */
final class SelectFrom implements StateInterface
{
    public function __construct(
        /** Offset of the SELECT keyword. */
        public int $start,
        /** Offset just after FROM. */
        public int $end,
        /** The ALL/DISTINCT modifier of the select. */
        public Distinct $distinct,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new SelectFromTable(
            $this->start,
            $token->end,
            $token,
            $this->distinct,
            null,
            null,
            [],
            null,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
