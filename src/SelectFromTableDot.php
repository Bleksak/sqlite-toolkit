<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A FROM table and the dot of a database qualification have been
 * consumed; the table name is expected. What was read before the dot
 * turns out to be the database name.
 */
final class SelectFromTableDot implements StateInterface
{
    public function __construct(
        /** The clauses of the select read so far. */
        public SelectContext $context,
        /** Offset just after the dot. */
        public int $end,
        /** The database-name token. */
        public Token $fromDb,
        /** The comma token that joined this term, if not the first. */
        public ?Token $fromComma,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new SelectFromTableDb(
            $this->context,
            $token->end,
            $token,
            $this->fromDb,
            null,
            $this->fromComma,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
