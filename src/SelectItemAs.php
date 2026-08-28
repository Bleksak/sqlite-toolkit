<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A select-list item and AS have been consumed; the alias name
 * is expected.
 */
final class SelectItemAs implements StateInterface
{
    public function __construct(
        /** The clauses of the select, with this item already added. */
        public SelectContext $context,
        /** Offset just after AS. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new SelectItemDone(
            $this->context->withAliasedLastItem(ExpressionPath::name($token)),
            $token->end,
        );
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
