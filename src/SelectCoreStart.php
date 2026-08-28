<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT has been consumed; the first select-list item is
 * expected.
 */
final class SelectCoreStart implements StateInterface
{
    public function __construct(
        /** Offset of the SELECT keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::All => new SelectAllStart($this->start, $token->end),
            TokenKind::Distinct => new SelectDistinctStart(
                $this->start,
                $token->end,
            ),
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

        return new SelectItemInteger($this->start, $token->end);
    }

    private function identifier(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): SelectItemIdentifier {
        AbstractSelectItem::addItem($token, $temporaryAst);

        return new SelectItemIdentifier($this->start, $token->end);
    }

    private function star(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): SelectItemStar {
        AbstractSelectItem::addItem($token, $temporaryAst);

        return new SelectItemStar($this->start, $token->end);
    }
}
