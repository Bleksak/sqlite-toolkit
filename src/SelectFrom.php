<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api FROM has been consumed; the from-term (a table name, possibly
 * database-qualified) is expected.
 */
final class SelectFrom implements StateInterface
{
    public function __construct(
        /** The clauses of the select read so far. */
        public SelectContext $context,
        /** Offset just after FROM. */
        public int $end,
        /** The comma token joining this term, if it is not the first. */
        public ?Token $comma = null,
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
            $this->context,
            $token->end,
            $token,
            null,
            null,
            $this->comma,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
