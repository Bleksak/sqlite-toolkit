<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Begin;
use Bleksak\SqliteParser\Ast\Enum\BeginMode;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api BEGIN has been consumed; its mode, TRANSACTION, the
 * trailing semicolon, or the end of input is expected. Without a
 * mode the transaction is deferred.
 */
final class BeginStart extends AbstractStatement
{
    public function __construct(
        /** Offset of the BEGIN keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The mode; deferred unless one was given. */
        public BeginMode $mode = BeginMode::Deferred,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        $mode = match ($token->kind) {
            TokenKind::Deferred => BeginMode::Deferred,
            TokenKind::Immediate => BeginMode::Immediate,
            TokenKind::Exclusive => BeginMode::Exclusive,
            default => null,
        };

        if ($mode !== null) {
            return new BeginWithMode($this->start, $token->end, $mode);
        }

        return match ($token->kind) {
            TokenKind::Transaction => new BeginTransaction(
                $this->start,
                $token->end,
                $this->mode,
            ),
            TokenKind::Semicolon => $this->semicolon(),
            default => throw StateMachine::unexpected($token),
        };
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Begin(
            mode: $this->mode,
            name: null,
            start: $this->start,
            end: $this->end,
        );
    }
}
