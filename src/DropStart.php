<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Enum\DropKind;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api DROP has been consumed; the kind of object to drop is
 * expected.
 */
final class DropStart implements StateInterface
{
    public function __construct(
        /** Offset of the first keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $kind = match ($token->kind) {
            TokenKind::Table => DropKind::Table,
            TokenKind::Index => DropKind::Index,
            TokenKind::View => DropKind::View,
            TokenKind::Trigger => DropKind::Trigger,
            default => throw StateMachine::unexpected($token),
        };

        return new DropObject($this->start, $token->end, $kind);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
