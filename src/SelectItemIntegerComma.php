<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api SELECT, integer-literal select-list items, and a comma have
 * been consumed; the next select-list item is expected.
 */
final class SelectItemIntegerComma implements StateInterface
{
    public function __construct(
        /** Offset of the SELECT keyword. */
        public int $start,
        /** Offset just after the comma. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        return match ($token->kind) {
            TokenKind::Integer => $this->integer($token, $temporaryAst),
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
        $temporaryAst->children[] = $token;

        return new SelectItemInteger($this->start, $token->end);
    }
}
