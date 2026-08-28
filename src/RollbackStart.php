<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Rollback;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api ROLLBACK has been consumed; TRANSACTION, TO, the trailing
 * semicolon, or the end of input is expected.
 */
final class RollbackStart extends AbstractStatement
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
        return match ($token->kind) {
            TokenKind::Transaction => new RollbackTransaction(
                $this->start,
                $token->end,
            ),
            TokenKind::To => new RollbackToKeyword($this->start, $token->end),
            TokenKind::Semicolon => $this->semicolon(),
            default => throw StateMachine::unexpected($token),
        };
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Rollback(name: null, start: $this->start, end: $this->end);
    }
}
