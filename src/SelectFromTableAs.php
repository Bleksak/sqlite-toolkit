<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A FROM table and AS have been consumed; the table alias is
 * expected.
 */
final class SelectFromTableAs implements StateInterface
{
    public function __construct(
        /** The clauses of the select read so far. */
        public SelectContext $context,
        /** Offset just after AS. */
        public int $end,
        /** The table-name token. */
        public Token $fromTable,
        /** Its database-name token, if the table is qualified. */
        public ?Token $fromDb,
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

        return new SelectFromTableAliased(
            $this->context,
            $token->end,
            $this->fromTable,
            $this->fromDb,
            $token,
            $this->fromComma,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
