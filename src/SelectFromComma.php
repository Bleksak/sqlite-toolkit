<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, select-list items, a from-term, and a comma have
 * been consumed; the next from-term (table name) is expected.
 */
final class SelectFromComma implements StateInterface
{
    public function __construct(
        /** Offset of the SELECT keyword. */
        public int $start,
        /** Offset just after the comma. */
        public int $end,
        /** The ALL/DISTINCT modifier of the select. */
        public Distinct $distinct,
        /** @var list<FromTermContext> */
        public array $fromTerms,
        /** The comma token joining the next term. */
        public Token $comma,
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
            $this->fromTerms,
            $this->comma,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
