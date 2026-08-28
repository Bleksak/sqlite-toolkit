<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Ast\AbstractExpr;
use Bleksak\SqliteParser\Ast\Detach;
use Bleksak\SqliteParser\Ast\StatementInterface;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api The schema expression of a DETACH has been consumed; the
 * trailing semicolon or the end of input is expected.
 */
final class DetachNamed extends AbstractStatement
{
    public function __construct(
        /** Offset of the first keyword. */
        public int $start,
        /** Offset just after the last consumed token. */
        public int $end,
        /** The schema expression. */
        public AbstractExpr $name,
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
        return new Detach(
            name: $this->name,
            start: $this->start,
            end: $this->end,
        );
    }
}
