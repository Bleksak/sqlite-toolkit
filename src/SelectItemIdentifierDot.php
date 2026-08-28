<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, an identifier select-list item, and the dot of a
 * qualified star have been consumed; the star is expected.
 */
final class SelectItemIdentifierDot implements StateInterface
{
    public function __construct(
        /** Offset of the SELECT keyword. */
        public int $start,
        /** Offset just after the dot. */
        public int $end,
        /** The ALL/DISTINCT modifier of the select. */
        public Distinct $distinct,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Star) {
            throw StateMachine::unexpected($token);
        }

        AbstractSelectItem::addToLastItem($token, $temporaryAst);

        return new SelectItemQualifiedStar(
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
