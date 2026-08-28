<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\Begin;
use Bleksak\SqliteParser\Ast\Enum\BeginMode;
use Bleksak\SqliteParser\Ast\Name;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The transaction name of a BEGIN has been consumed; the
 * trailing semicolon or the end of input is expected.
 */
final class BeginNamed extends AbstractStatement
{
    public function __construct(
        /** Offset of the BEGIN keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The mode; deferred unless one was given. */
        public BeginMode $mode = BeginMode::Deferred,
        /** The transaction name. */
        public ?Name $name = null,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind !== TokenKind::Semicolon) {
            throw StateMachine::unexpected($token);
        }

        return $this->semicolon();
    }

    #[\Override]
    public function statement(): AbstractAstNode&StatementInterface
    {
        return new Begin(
            mode: $this->mode,
            name: $this->name,
            start: $this->start,
            end: $this->end,
        );
    }
}
