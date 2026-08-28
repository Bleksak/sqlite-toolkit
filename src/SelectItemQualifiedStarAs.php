<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, a qualified-star select-list item, and AS have been
 * consumed; the alias name is expected.
 */
final class SelectItemQualifiedStarAs implements StateInterface
{
    public function __construct(
        /** Offset of the SELECT keyword. */
        public int $start,
        /** Offset just after AS. */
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

        AbstractSelectItem::addToLastItem($token, $temporaryAst);

        return new SelectItemQualifiedStarAliased(
            $this->start,
            $token->end,
            null,
            $this->distinct,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
