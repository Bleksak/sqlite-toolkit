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
 * @api BEGIN … TRANSACTION has been consumed; the transaction
 * name, the trailing semicolon, or the end of input is expected.
 */
final class BeginTransaction extends AbstractStatement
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
        if ($token->kind === TokenKind::Semicolon) {
            return $this->semicolon();
        }

        if (!$token->kind->isName()) {
            throw StateMachine::unexpected($token);
        }

        return new BeginNamed(
            $this->start,
            $token->end,
            $this->mode,
            ExpressionPath::name($token),
        );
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
