<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\Distinct;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, select-list items, and a comma have been consumed,
 * the last item a qualified star; the next select-list item is
 * expected.
 */
final class SelectItemQualifiedStarComma implements StateInterface
{
    public function __construct(
        /** Offset of the SELECT keyword. */
        public int $start,
        /** Offset just after the comma. */
        public int $end,
        /** The ALL/DISTINCT modifier of the select. */
        public Distinct $distinct,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::Integer,
            TokenKind::True,
            TokenKind::False,
                => $this->integer($token, $temporaryAst),
            TokenKind::Identifier => $this->identifier($token, $temporaryAst),
            TokenKind::Star => $this->star($token, $temporaryAst),
            default => throw StateMachine::unexpected($token),
        };
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }

    private function integer(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): SelectItemInteger {
        AbstractSelectItem::addItem($token, $temporaryAst);

        return new SelectItemInteger(
            $this->start,
            $token->end,
            null,
            $this->distinct,
        );
    }

    private function identifier(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): SelectItemIdentifier {
        AbstractSelectItem::addItem($token, $temporaryAst);

        return new SelectItemIdentifier(
            $this->start,
            $token->end,
            null,
            $this->distinct,
        );
    }

    private function star(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): SelectItemStar {
        AbstractSelectItem::addItem($token, $temporaryAst);

        return new SelectItemStar(
            $this->start,
            $token->end,
            null,
            $this->distinct,
        );
    }
}
