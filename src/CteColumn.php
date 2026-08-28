<?php

declare(strict_types=1);

namespace Bleksak\SqliteParser;

use Bleksak\SqliteParser\Ast\AbstractAstNode;
use Bleksak\SqliteParser\Lexer\Enum\TokenKind;
use Bleksak\SqliteParser\Lexer\Token;

/**
 * @api A definition column has been consumed; the comma before the
 * next one or the closing parenthesis is expected. A per-name
 * COLLATE or ASC/DESC is not accepted here.
 */
final class CteColumn implements StateInterface
{
    public function __construct(
        /** The WITH clause read so far. */
        public CteContext $context,
        /** Offset just after the last consumed token. */
        public int $end,
    ) {}

    #[\Override]
    public function next(
        Token $token,
        TemporaryAstNode $temporaryAst,
    ): StateInterface {
        if ($token->kind === TokenKind::Comma) {
            return new CteColumns($this->context, $token->end);
        }

        if ($token->kind !== TokenKind::RightParen) {
            throw StateMachine::unexpected($token);
        }

        return new CteColumnsClosed($this->context, $token->end);
    }

    #[\Override]
    public function build(TemporaryAstNode $temporaryAst): AbstractAstNode
    {
        throw StateMachine::incomplete($this->end);
    }
}
