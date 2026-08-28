<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, select-list items, a database-qualified FROM table,
 * and AS have been consumed; the table alias is expected.
 */
final class SelectFromTableDbAs implements StateInterface
{
    public function __construct(
        /** Offset of the SELECT keyword. */
        public int $start,
        /** Offset just after AS. */
        public int $end,
        /** The table-name token of the FROM clause. */
        public ?Token $fromTable,
        /** The ALL/DISTINCT modifier of the select. */
        public Distinct $distinct,
        /** The database-name token of the FROM clause. */
        public ?Token $fromDb,
        /** @var list<FromTermContext> */
        public array $fromTerms,
        /** The comma token joining the in-progress from-term. */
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

        return new SelectFromTableDbAliased(
            $this->start,
            $token->end,
            $this->fromTable,
            $this->distinct,
            $this->fromDb,
            $token,
            $this->fromTerms,
            $this->fromComma,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
