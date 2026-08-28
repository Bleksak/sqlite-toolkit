<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, select-list items, a bare FROM table, and the dot
 * of a database qualification have been consumed; the database
 * name is expected.
 */
final class SelectFromTableDot implements StateInterface
{
    public function __construct(
        /** Offset of the SELECT keyword. */
        public int $start,
        /** Offset just after the dot. */
        public int $end,
        /** The table-name token of the FROM clause. */
        public ?Token $fromTable,
        /** The ALL/DISTINCT modifier of the select. */
        public Distinct $distinct,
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

        return new SelectFromTableDb(
            $this->start,
            $token->end,
            $token,
            $this->distinct,
            $this->fromTable,
            null,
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
